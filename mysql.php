<?php
declare(strict_types=1);
if (!defined('FOURBAG_INTERNAL')) { http_response_code(404); exit; }

// The private directory still owns session files, rate limits, recovery
// material and the activation marker. Never silently revert a live SQL site.
final class CourtStore {
    public static ?self $active=null;
    public static ?object $request=null;
    public static ?string $seatOwner=null;
    private array $cache=[];
    private array $prepared=[];
    private const PREFIX='fourbag16_';
    private const TABLES=[
      'meta'=>"name VARCHAR(48) PRIMARY KEY, payload TEXT NOT NULL",
      'accounts'=>"account_id CHAR(32) PRIMARY KEY, username VARCHAR(32) NOT NULL UNIQUE,
        is_admin TINYINT NOT NULL, suspended TINYINT NOT NULL, pass_hash VARCHAR(255) NOT NULL,
        position_id INT NOT NULL, attributes TEXT NOT NULL, KEY account_role(is_admin)",
      'players'=>"player_id CHAR(32) PRIMARY KEY, owner_id CHAR(32) NOT NULL, display_name VARCHAR(64) NOT NULL,
        throwing_hand VARCHAR(8) NOT NULL, character_type VARCHAR(12) NOT NULL, archived TINYINT NOT NULL,
        version_no BIGINT NOT NULL, position_id INT NOT NULL, preferences TEXT NOT NULL, stats TEXT NOT NULL,
        KEY roster(owner_id,archived,position_id), FOREIGN KEY(owner_id) REFERENCES fourbag16_accounts(account_id)",
      'calibrations'=>"player_id CHAR(32) NOT NULL, kind VARCHAR(24) NOT NULL, position_id INT NOT NULL, samples TEXT NOT NULL,
        PRIMARY KEY(player_id,kind), FOREIGN KEY(player_id) REFERENCES fourbag16_players(player_id)",
      'results'=>"receipt BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, player_id CHAR(32) NOT NULL, match_id CHAR(32) NOT NULL,
        game_mode VARCHAR(12), outcome VARCHAR(12), points INT, played_at BIGINT, detail TEXT,
        UNIQUE KEY saved_once(player_id,match_id), KEY player_time(player_id,receipt), KEY mode_date(game_mode,played_at),
        FOREIGN KEY(player_id) REFERENCES fourbag16_players(player_id)",
      'venue_books'=>"owner_id CHAR(32) PRIMARY KEY, revision_no BIGINT NOT NULL,
        FOREIGN KEY(owner_id) REFERENCES fourbag16_accounts(account_id)",
      'venues'=>"venue_id CHAR(32) PRIMARY KEY, owner_id CHAR(32) NOT NULL, display_name VARCHAR(64) NOT NULL,
        position_id INT NOT NULL, options_json TEXT NOT NULL, KEY site_order(owner_id,position_id),
        FOREIGN KEY(owner_id) REFERENCES fourbag16_accounts(account_id)",
      'courts'=>"court_id CHAR(32) PRIMARY KEY, venue_id CHAR(32) NOT NULL, display_name VARCHAR(64) NOT NULL,
        throw_ft DECIMAL(5,1) NOT NULL, angle_deg DECIMAL(5,1) NOT NULL, theme VARCHAR(30) NOT NULL,
        position_id INT NOT NULL, options_json TEXT NOT NULL, KEY court_order(venue_id,position_id),
        FOREIGN KEY(venue_id) REFERENCES fourbag16_venues(venue_id) ON DELETE CASCADE",
      'staff'=>"court_id CHAR(32) NOT NULL, account_id CHAR(32) NOT NULL, position_id INT NOT NULL,
        PRIMARY KEY(court_id,account_id), KEY staff_member(account_id),
        FOREIGN KEY(court_id) REFERENCES fourbag16_courts(court_id) ON DELETE CASCADE,
        FOREIGN KEY(account_id) REFERENCES fourbag16_accounts(account_id)",
      'operations'=>"run_key CHAR(64) PRIMARY KEY, host_id CHAR(32) NOT NULL, last_seen BIGINT NOT NULL, expires_at BIGINT NOT NULL, ended TINYINT NOT NULL, state_json MEDIUMTEXT NOT NULL,
        KEY recent(last_seen), KEY expired(expires_at), KEY host_games(host_id,ended)"
    ];
    public function __construct(private PDO $db, private string $site) {}
    public static function supported():bool {
        return class_exists('PDO') && in_array('mysql',PDO::getAvailableDrivers(),true);
    }
    public static function connect(array $c):self {
        if(!self::supported())throw new RuntimeException('driver');
        $host=getenv('FOURBAG_MYSQL_HOST') ?: $c['host'];
        $port=getenv('FOURBAG_MYSQL_PORT') ?: ($c['port'] ?? '3306');
        if(!preg_match('/^[a-zA-Z0-9.-]{1,253}$/D',$host)||!preg_match('~^[0-9]+$~D',(string)$port)||(int)$port<1||(int)$port>65535||
           !preg_match('/^[A-Za-z0-9_$-]{1,64}$/D',$c['database'])) throw new RuntimeException('params');
        $dsn="mysql:host=$host;port=$port;dbname=".$c['database'].";charset=utf8mb4";
        $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,
                  PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_TIMEOUT=>5,
                  PDO::MYSQL_ATTR_MULTI_STATEMENTS=>false];
        if(!in_array($host,['localhost','127.0.0.1'],true)){
            $ca=getenv('FOURBAG_MYSQL_CA');
            if(!$ca||!is_file($ca))throw new RuntimeException('tls');
            $options[PDO::MYSQL_ATTR_SSL_CA]=$ca;$options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]=true;
        }
        $pdo=new PDO($dsn,$c['username'],$c['password'],$options);
        if(isset($ca)&&empty($pdo->query("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->fetch()['Value']))throw new RuntimeException('tls');
        $pdo->exec("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        return new self($pdo,$c['key']);
    }
    public static function open(string $dir):void {
        $cfg=$dir.'/mysql.json';$guard=$dir.'/mysql-required';
        if(is_link($cfg)||is_link($guard))fail(503,STORAGE_ERROR);
        if(!is_file($cfg)&&!file_exists($guard)){self::$active=null;return;}
        if(self::$active){self::$active->cache=[];return;}
        try{
            $c=readDiskJson($cfg,[]);
            if(empty($c['active'])||empty($c['key'])||!is_file($guard)||$c['key']!==trim((string)file_get_contents($guard)))throw new RuntimeException('marker');
            $obj=self::connect($c);
            if($obj->meta('installation')!==$c['key'] || $obj->meta('schema')!=='1')throw new RuntimeException('site');
            self::$active=$obj;
        }catch(Throwable $e){fail(503,'MySQL storage is unavailable. Restore its connection and private configuration. No file fallback was used.');}
    }
    private function query(string $sql,array $args=[]):PDOStatement {
        $st=$this->prepared[$sql]??=$this->db->prepare($sql);
        $st->closeCursor();$st->execute($args);return $st;
    }
    private function rows(string $sql,array $args=[]):array {return $this->query($sql,$args)->fetchAll();}
    private function scalar(string $sql,array $args=[]):mixed {return $this->query($sql,$args)->fetchColumn();}
    private function meta(string $key):mixed {return $this->scalar('SELECT payload FROM fourbag16_meta WHERE name=?',[$key]);}
    private function setMeta(string $key,string $val):void {
        $this->query('INSERT INTO fourbag16_meta(name,payload) VALUES(?,?) ON DUPLICATE KEY UPDATE payload=?',[$key,$val,$val]);
    }
    private static function enc(mixed $v):string {return json_encode($v,JSON_OPTIONS);}
    private static function dec(string $s):array {return json_decode($s,true,24,JSON_THROW_ON_ERROR);}
    private static function without(array $v,string $keys):string {return self::enc(array_diff_key($v,array_flip(explode(' ',$keys))));}
    public function begin():void {if(!$this->db->inTransaction())$this->db->beginTransaction();}
    public function commit():void {if($this->db->inTransaction())$this->db->commit();}
    public function cancel():void {if($this->db->inTransaction())$this->db->rollBack();}
    // The fresh installer may start on an empty database or resume its
    // own uncommitted schema. Never adopt an unrelated installation.
    public function freshState(bool $resume):string {
        $names = $this->query("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE()")->fetchAll(PDO::FETCH_COLUMN);
        if(!$names) return 'new';
        $allowed = array_map(fn($name)=>self::PREFIX.$name, array_keys(self::TABLES));
        if(!$resume || array_diff($names,$allowed))throw new RuntimeException('occupied');
        $state=$this->inspect();
        if($state==='new'){
            foreach(self::TABLES as $t=>$unused) {
                if($t!=='meta' && in_array(self::PREFIX.$t,$names,true)
                    && $this->scalar('SELECT 1 FROM '.self::PREFIX.$t.' LIMIT 1')!==false) throw new RuntimeException('occupied');
            }
        }
        return $state;
    }
    public function inspect():string {
        $tables=$this->query("SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() AND LEFT(table_name,10)='fourbag16_'")->fetchAll(PDO::FETCH_COLUMN);
        if($tables){
            if(!in_array('fourbag16_meta',$tables,true)||$this->meta('installation')!==$this->site)throw new RuntimeException('occupied');
            if($this->meta('schema')==='1')return 'committed';
        }
        return 'new';
    }
    public function prepareSchema():void {
        foreach(self::TABLES as $table=>$columns) {
            $this->db->exec('CREATE TABLE IF NOT EXISTS '.self::PREFIX.$table.' ('.$columns.') ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            if($table==='meta') {
                if($this->meta('installation')===false)$this->query("INSERT INTO fourbag16_meta(name,payload) VALUES('installation',?)",[$this->site]);
                if($this->meta('installation')!==$this->site)throw new RuntimeException('occupied');
            }
        }
    }
    // All identifier names below are internal constants. Values use bound parameters.
    private function upsert(string $table,array $values,array $keys):void {
        $cols=array_keys($values);$change=array_diff($cols,$keys);
        $update=implode(',',array_map(fn($x)=>"$x=?",$change));
        $sql='INSERT INTO '.self::PREFIX.$table.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).') ON DUPLICATE KEY UPDATE '.$update;
        $this->query($sql,[...array_values($values),...array_values(array_intersect_key($values,array_flip($change)))]);
    }
    public function totals():array {
        $counts=[];
        foreach(['accounts','players','calibrations','results','venues','courts','staff'] as $k)
            $counts[$k]=(int)$this->scalar('SELECT COUNT(*) FROM '.self::PREFIX.$k);
        $counts['archived']=(int)$this->scalar('SELECT COUNT(*) FROM fourbag16_players WHERE archived=1');
        return $counts;
    }
    // Deliberately omit calibration samples, body measurements, passwords and
    // the receipt ledger. These reads are used only after the admin gate.
    public function deskRoster23():Generator {
        $query=$this->query("SELECT owner_id,player_id,display_name,throwing_hand,archived,stats
                             FROM fourbag16_players ORDER BY position_id,player_id");
        while($r=$query->fetch()){
            yield [$r['owner_id'],['id'=>$r['player_id'],'name'=>$r['display_name'],
                'hand'=>$r['throwing_hand'],'archived'=>(bool)$r['archived'],'stats'=>self::dec($r['stats'])]];
        }
    }
    public function deskResults23(object $p,int $limit,int $offset):array {
        $where=['r.detail IS NOT NULL'];
        $args=[];
        foreach(['account'=>'p.owner_id','player'=>'r.player_id','filter'=>'r.game_mode'] as $key=>$column){
            if($p->$key!==''){$where[]=$column.'=?';$args[]=$p->$key;}
        }
        if($p->query!==''){
            $where[]="LOCATE(LOWER(?),LOWER(CONCAT(a.username,' ',p.display_name)))>0";
            $args[]=$p->query;
        }
        $from=' FROM fourbag16_results r JOIN fourbag16_players p ON p.player_id=r.player_id
                JOIN fourbag16_accounts a ON a.account_id=p.owner_id WHERE '.implode(' AND ',$where);
        $n=(int)$this->scalar('SELECT COUNT(*)'.$from,$args);
        $rows=[];
        foreach($this->rows('SELECT r.player_id, r.detail'.$from.
            ' ORDER BY r.played_at DESC,r.receipt DESC LIMIT '.$limit.' OFFSET '.$offset,$args) as $r){
            $rows[]=[$r['player_id'],self::dec($r['detail'])];
        }
        return [$n,$rows];
    }

    public function adminCounts():array {
        $counts=[];
        foreach($this->rows("SELECT owner_id,SUM(archived=0) AS n FROM fourbag16_players GROUP BY owner_id") as $r)
            $counts[$r['owner_id']]=['profiles'=>(int)$r['n'],'games'=>0];
        foreach($this->rows("SELECT owner_id,COUNT(DISTINCT match_id) AS n FROM fourbag16_results JOIN fourbag16_players USING(player_id) GROUP BY owner_id") as $r)
            $counts[$r['owner_id']]['games']=(int)$r['n'];
        return $counts;
    }
    private function accounts(bool $all):array {
        $attrs=$this->meta('settings');
        if($attrs===false)return [];
        $data=self::dec($attrs);$data['users']=[];
        $args=[];$suffix='';
        $op=self::$request->op??'';
        if(!$all&&in_array($op,['status','profiles','joinSeat','saveProfile','archiveProfile','saveResult','commitResult','commitCalibration','login','logout','register','password','recover','bagList','bagImage','bagKey','bagSettings','bagEquip','bagMake','bagSeat'],true)){
            $suffix=' WHERE is_admin=1 OR account_id=? OR username=?';
            $args=[self::$seatOwner??$_SESSION['user']??'',is_string(self::$request->username??null)?self::$request->username:''];
        }
        // A frequent game heartbeat needs only the host and selected owner.
        if(!$all&&$op==='courtPulse'){
            $suffix=' WHERE is_admin=1 OR account_id=? OR account_id IN
                (SELECT v.owner_id FROM fourbag16_courts c JOIN fourbag16_venues v USING(venue_id) WHERE c.court_id=?)';
            $args=[$_SESSION['user']??'',is_string(self::$request->court??null)?self::$request->court:''];
        }
        if(!$all&&in_array($op,['courtAction','courtList'],true)){
            $suffix=' WHERE is_admin=1 OR account_id=? OR account_id IN
                (SELECT host_id FROM fourbag16_operations WHERE ended=0)
                OR account_id IN (SELECT DISTINCT v.owner_id FROM fourbag16_venues v JOIN fourbag16_courts c USING(venue_id) JOIN fourbag16_staff f USING(court_id)
                JOIN fourbag16_operations o ON o.host_id=f.account_id WHERE o.ended=0)';
            $args=[$_SESSION['user']??''];
        }
        foreach($this->rows('SELECT * FROM fourbag16_accounts'.$suffix.' ORDER BY position_id',$args) as $r){
            $id=$r['account_id'];
            $data['users'][$id]=['id'=>$id,'username'=>$r['username'],'password'=>$r['pass_hash'],'suspended'=>(bool)$r['suspended'],'admin'=>(bool)$r['is_admin']]+self::dec($r['attributes']);
        }
        return $data;
    }
    private function saveAccounts(array $data,array $old):void {
        $i=(int)$this->scalar('SELECT COALESCE(MAX(position_id),-1) FROM fourbag16_accounts')+1;
        foreach($data['users'] as $id=>$u){
            if(($old['users'][$id]??null)===$u)continue;
            $row=['account_id'=>$id,'username'=>$u['username'],'is_admin'=>(int)$u['admin'],'suspended'=>(int)$u['suspended'],
                  'pass_hash'=>$u['password'],'position_id'=>$i++,'attributes'=>self::without($u,'id username admin suspended password')];
            $this->upsert('accounts',$row,['account_id','position_id']);
        }
        $this->setMeta('settings',self::without($data,'users'));
    }
    private function profiles(string $owner):array {
        $out=[];
        foreach($this->rows('SELECT * FROM fourbag16_players WHERE owner_id=? ORDER BY position_id',[$owner]) as $r){
            $id=$r['player_id'];
            $out[$id]=['id'=>$id,'name'=>$r['display_name'],'hand'=>$r['throwing_hand'],'sex'=>$r['character_type'],
                'archived'=>(bool)$r['archived'],'version'=>(int)$r['version_no'],'stats'=>self::dec($r['stats']),
                'cal'=>[],'history'=>[],'recorded'=>[]]+self::dec($r['preferences']);
        }
        if(!$out)return [];
        foreach($this->rows('SELECT c.* FROM fourbag16_calibrations c JOIN fourbag16_players p USING(player_id) WHERE p.owner_id=? ORDER BY c.position_id',[$owner]) as $v)
            $out[$v['player_id']]['cal'][$v['kind']]=self::dec($v['samples']);
        foreach($this->rows('SELECT r.player_id,r.match_id,r.detail FROM fourbag16_results r JOIN fourbag16_players p USING(player_id) WHERE p.owner_id=? ORDER BY r.receipt DESC',[$owner]) as $r){
            $id=$r['player_id'];$out[$id]['recorded'][$r['match_id']]=true;
            if($r['detail']!==null&&count($out[$id]['history'])<20)$out[$id]['history'][]=self::dec($r['detail']);
        }
        return $out;
    }
    private function saveProfiles(string $owner,array $profiles,array $old):void {
        $pos=0;
        foreach($profiles as $id=>$p){
            ++$pos;if(($old[$id]??null)===$p)continue;
            $this->upsert('players',['player_id'=>$id,'owner_id'=>$owner,'display_name'=>$p['name'],'throwing_hand'=>$p['hand'],'character_type'=>$p['sex'],
                'archived'=>(int)$p['archived'],'version_no'=>$p['version'],'position_id'=>$pos,'preferences'=>self::without($p,'id name hand sex archived version stats cal history recorded'),
                'stats'=>self::enc($p['stats'])],['player_id','owner_id']);
            if(($old[$id]['cal']??[])!==$p['cal']){
                $this->query('DELETE FROM fourbag16_calibrations WHERE player_id=?',[$id]);
                $n=0;
                foreach($p['cal'] as $key=>$a)$this->query('INSERT INTO fourbag16_calibrations VALUES(?,?,?,?)',[$id,$key,++$n,self::enc($a)]);
            }
            $history=array_column($p['history'],null,'match');
            foreach(array_diff_key($p['recorded'],$old[$id]['recorded']??[]) as $mid=>$one) {
                $r=$history[$mid]??null;
                $this->query('INSERT INTO fourbag16_results(player_id,match_id,game_mode,outcome,points,played_at,detail) VALUES(?,?,?,?,?,?,?)',
                     [$id,$mid,$r['mode']??null,$r['outcome']??null,$r['score']??null,$r['at']??null,$r?self::enc($r):null]);
            }
        }
    }
    private function venues(string $owner):array {
        $version=$this->scalar('SELECT revision_no FROM fourbag16_venue_books WHERE owner_id=?',[$owner]);
        if($version===false)return [];
        $staff=[];$courts=[];$sites=[];
        foreach($this->rows('SELECT f.* FROM fourbag16_staff f JOIN fourbag16_courts c USING(court_id) JOIN fourbag16_venues v USING(venue_id) WHERE v.owner_id=? ORDER BY f.position_id',[$owner]) as $r)
            $staff[$r['court_id']][]=$r['account_id'];
        foreach($this->rows('SELECT c.* FROM fourbag16_courts c JOIN fourbag16_venues v USING(venue_id) WHERE v.owner_id=? ORDER BY c.position_id',[$owner]) as $r){
            $id=$r['court_id'];
            $court=['id'=>$id,'name'=>$r['display_name'],'feet'=>$r['throw_ft']+0,'angle'=>$r['angle_deg']+0,'theme'=>$r['theme']]+self::dec($r['options_json']);
            if(isset($staff[$id]))$court['staff']=$staff[$id];
            $courts[$r['venue_id']][]=$court;
        }
        foreach($this->rows('SELECT * FROM fourbag16_venues WHERE owner_id=? ORDER BY position_id',[$owner]) as $r)
            $sites[]=['id'=>$r['venue_id'],'name'=>$r['display_name'],'courts'=>$courts[$r['venue_id']]??[]]+self::dec($r['options_json']);
        return ['version'=>(int)$version,'sites'=>$sites];
    }
    private function saveVenues(string $owner,array $data):void {
        $this->upsert('venue_books',['owner_id'=>$owner,'revision_no'=>$data['version']],['owner_id']);
        $this->query('DELETE FROM fourbag16_venues WHERE owner_id=?',[$owner]);
        foreach($data['sites'] as $i=>$v) {
            $this->query('INSERT INTO fourbag16_venues VALUES(?,?,?,?,?)',[$v['id'],$owner,$v['name'],$i,self::without($v,'id name courts')]);
            foreach($v['courts'] as $j=>$c) {
                $this->query('INSERT INTO fourbag16_courts VALUES(?,?,?,?,?,?,?,?)',
                    [$c['id'],$v['id'],$c['name'],$c['feet'],$c['angle'],$c['theme'],$j,self::without($c,'id name feet angle theme staff')]);
                foreach($c['staff']??[] as $k=>$id)
                    $this->query('INSERT INTO fourbag16_staff VALUES(?,?,?)',[$c['id'],$id,$k]);
            }
        }
    }
    private function operations():array {
        $out=[];
        $sql='SELECT run_key,state_json FROM fourbag16_operations';$args=[];
        if((self::$request->op??'')==='courtPulse' && is_string(self::$request->run??null)){
            $sql.=' WHERE run_key=?';
            $args=[hash('sha256',($_SESSION['user']??'').'/'.self::$request->run)];
        }
        foreach($this->rows($sql.' ORDER BY last_seen DESC,run_key',$args) as $r)
            $out[$r['run_key']]=self::dec($r['state_json']);
        return $out;
    }
    public function atCapacity(string $id,int $now):bool {
        $this->begin();
        $this->query('DELETE FROM fourbag16_operations WHERE expires_at<?',[$now]);
        return (int)$this->scalar('SELECT COUNT(*) FROM fourbag16_operations')>=4096 ||
            (int)$this->scalar('SELECT COUNT(*) FROM fourbag16_operations WHERE host_id=? AND ended=0',[$id])>=64;
    }
    private function saveOperations(array $data,array $old):void {
        foreach(array_diff_key($old,$data) as $key=>$_)$this->query('DELETE FROM fourbag16_operations WHERE run_key=?',[$key]);
        foreach($data as $key=>$v)if($v!==($old[$key]??null))
            $this->upsert('operations',['run_key'=>$key,'host_id'=>$v['host']??'','last_seen'=>$v['seen'],
                'expires_at'=>$v['seen']+($v['state']==='ended'?86400:90),'ended'=>(int)($v['state']==='ended'),'state_json'=>self::enc($v)],['run_key']);
    }
    public static function routes(string $name):bool {
        return (bool)preg_match('/^(accounts|operations|(?:players|venues)-[0-9a-f]{32})\.json$/D',$name);
    }
    public function read(string $name,array $initial=[],bool $full=false):array {
        $v=match(true){
            $name==='accounts.json'=>$this->accounts($full),
            $name==='operations.json'=>$this->operations(),
            str_starts_with($name,'players-')=>$this->profiles(substr($name,8,32)),
            str_starts_with($name,'venues-')=>$this->venues(substr($name,7,32))
        };
        return $this->cache[$name]=$v?:$initial;
    }
    public function write(string $name,array $data):void {
        $old=$this->cache[$name]??[];
        $this->begin();
        if($name==='accounts.json')$this->saveAccounts($data,$old);
        elseif($name==='operations.json')$this->saveOperations($data,$old);
        elseif(str_starts_with($name,'players-'))$this->saveProfiles(substr($name,8,32),$data,$old);
        elseif(str_starts_with($name,'venues-'))$this->saveVenues(substr($name,7,32),$data);
        else throw new RuntimeException('route');
        $this->cache[$name]=$data;
    }
    // Normalize associative key order only. Numeric list order and string types must survive the copy.
    private static function normalized(mixed $v):mixed {
        if(is_array($v)){
            if(!array_is_list($v))ksort($v);
            foreach($v as $k=>$x)$v[$k]=self::normalized($x);
        }
        return $v;
    }
    public function migrate(array $snapshot,array $counts):void {
        $committed=$this->inspect()==='committed';
        if(!$committed)$this->prepareSchema();
        $this->begin();
        try {
            if(!$committed){
                foreach($snapshot as $name=>$v)$this->write($name,$v);
                $this->setMeta('schema','1');
                $this->setMeta('activated',gmdate('c'));
            }
            if($counts!==$this->totals())throw new RuntimeException('counts');
            foreach($snapshot as $name=>$before){
                $after=$this->read($name,[],true);
                if(self::enc(self::normalized($before))!==self::enc(self::normalized($after)))
                    throw new RuntimeException('verify');
            }
            $this->commit();
        }catch(Throwable $e){$this->cancel();throw $e;}
    }
}

function privateSnapshot(string $dir,array $db):array {
    $snapshot=['accounts.json'=>$db];
    $n=['accounts'=>count($db['users']),'players'=>0,'calibrations'=>0,'results'=>0,'venues'=>0,'courts'=>0,'staff'=>0,'archived'=>0];
    foreach($db['users'] as $u) {
        $name=basename(rosterPath($dir,$u));
        $players=readDiskJson($dir.'/'.$name,[]);
        if($players)$snapshot[$name]=$players;
        $n['players']+=count($players);
        foreach($players as $x) {
            if($x['archived'])$n['archived']++;
            $n['calibrations']+=count($x['cal']);
            $n['results']+=count($x['recorded']);
        }
        $name='venues-'.$u['id'].'.json';
        $book=readDiskJson($dir.'/'.$name,[]);
        if(!$book)continue;
        $snapshot[$name]=$book;
        $n['venues']+=count($book['sites']);
        foreach($book['sites'] as $v) {
            $n['courts']+=count($v['courts']);
            foreach($v['courts'] as $c)$n['staff']+=count($c['staff']??[]);
        }
    }
    $snapshot['operations.json']=readDiskJson($dir.'/operations.json',[]);
    return [$snapshot,$n];
}
function databaseOps(object $p,string $dir,array $db,array $user):never {
    if(!$user['admin'])fail(403,'Administrator access required.');
    if(CourtStore::$active){
        if($p->op!=='storageInfo')fail(409,'MySQL is already active. Refresh this view.');
        $c=readDiskJson($dir.'/mysql.json',[]);
        response($db,$user,['engine'=>'mysql','driver'=>true,'counts'=>CourtStore::$active->totals(),'database'=>$c['database']]);
    }
    [$snapshot,$counts]=privateSnapshot($dir,$db);
    $info=['engine'=>'files','driver'=>CourtStore::supported(),'counts'=>$counts];
    if($p->op==='storageInfo')response($db,$user,$info);
    if(!$info['driver'])fail(422,'Enable PDO MySQL in the PHP settings for this domain first.');
    need(is_string($p->database)&&preg_match('/^[A-Za-z0-9_$-]{1,64}$/D',$p->database)
        &&is_string($p->dbUser)&&preg_match('/^[A-Za-z0-9_$.-]{1,64}$/D',$p->dbUser)
        &&is_string($p->dbPass)&&strlen($p->dbPass)>0&&strlen($p->dbPass)<=512
        &&in_array($p->host,['localhost','127.0.0.1'],true),'Check the database name, username and password.');
    throttle($dir,'database',16,600);
    $keyfile=$dir.'/mysql-site-key';
    if(!file_exists($keyfile))writeFileAtomic($keyfile,bin2hex(random_bytes(24)));
    $key=(string)file_get_contents($keyfile);
    if(!preg_match('/^[0-9a-f]{48}$/D',$key))fail(503,STORAGE_ERROR);
    $config=['host'=>$p->host,'database'=>$p->database,'username'=>$p->dbUser,'password'=>$p->dbPass,'key'=>$key,'active'=>true];
    $plan=hash_hmac('sha256',json_encode([$config,$counts,$user['id']],JSON_OPTIONS),$key);
    if($p->op==='storageEnable'){
        $check=$_SESSION['dbTest']??[];
        unset($_SESSION['dbTest']);
        if(!is_string($p->ticket)||($check['until']??0)<time()||!hash_equals($check['ticket'],$p->ticket)||!hash_equals($check['plan'],$plan))
            fail(409,'The preview expired or the records changed. Test the connection again.');
        if(!is_string($p->ownerPassword)||!password_verify($p->ownerPassword,$user['password']))
            fail(403,'Check your Fourbag administrator password and test again.');
    }
    try{$target=CourtStore::connect($config);}
    catch(Throwable $e){fail(422,'Could not connect. Check the database, user privileges, host and password.');}
    try{$target->inspect();}
    catch(Throwable $e){fail(409,'Cannot use this database. Check access or select an empty database without existing Fourbag tables.');}
    if($p->op==='storageTest'){
        $ticket=bin2hex(random_bytes(24));
        $_SESSION['dbTest']=['ticket'=>$ticket,'plan'=>$plan,'until'=>time()+600];
        response($db,$user,$info+['ticket'=>$ticket]);
    }
    if(function_exists('set_time_limit'))@set_time_limit(90);
    try{$target->migrate($snapshot,$counts);}
    catch(Throwable $e){
        error_log('Fourbag MySQL migration failed on line '.$e->getLine().'.');
        fail(422,'No switch was made. Check database privileges, available space and source records, then test again.');
    }
    writeFileAtomic($dir.'/mysql.json',json_encode($config,JSON_OPTIONS));
    writeFileAtomic($dir.'/mysql-required',$key);
    response($db,$user,['engine'=>'mysql','driver'=>true,'counts'=>$counts,'database'=>$p->database]);
}
