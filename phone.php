<?php
// Paired phone controllers have their own capability keys and private store.
// Optional FOURBAG_PRIVATE_DIR points to an existing private base outside the web root.
declare(strict_types=1);

@ini_set('display_errors', '0');
umask(0077);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: no-referrer');
header_remove('Access-Control-Allow-Origin');

const PHONE_BYTES = 8192;
const PHONE_ONLINE = 6;
const SWING_TTL = 0.60;
const FOLLOW_WINDOW = 3.0;
const FOLLOW_TTL = 6.0;
const SWING_SEQ_MAX = 9000000000000000;
const ROOM_LIFETIME = 3600;
const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
const MAX_SEQ = 9007199254740991;

function sendJson(array $value, int $status = 200): void {
    $bytes = json_encode($value, JSON_FLAGS);
    http_response_code($status);
    echo $bytes;
    exit;
}

function reject(int $status, string $msg): void {
    sendJson(['error' => $msg], $status);
}


// Private host receipts live beside the relay state. Never embed the
// collection in a player-facing state, even on an idle or completed turn.
function validStats222($m,bool $preview=false): bool {
    $fields=['energy','joules','arm','wristRate','timing','band','momentum','efficiency'];
    if($preview)$fields=array_merge($fields,['stamp','practice','phase']);
    if(!hasFields($m,$fields)||!in_array($m->band,[null,'idle','back','drive','open','late','brake'],true))return false;
    if($preview&&(!integer($m->stamp,0,MAX_SEQ)||!is_bool($m->practice)||
        !in_array($m->phase,['Set','Hold','Backswing','Drive','Brake'],true)))return false;
    foreach (['energy'=>[0,241],'joules'=>[0,40],'arm'=>[0,12],'wristRate'=>[0,2000],
        'timing'=>[-220,220],'momentum'=>[0,100],'efficiency'=>[0,100]] as $key=>$limits)
        if($m->$key!==null&&!validRanges($m,[$key=>$limits]))return false;
    return true;
}
function validReceipt22($r,int $i): bool {
    if ($r===null) return true;
    $fields=['id','phase','player','bag','zone','score','feedback'];
    if(is_object($r)&&property_exists($r,'launch222')){
        if(!in_array($r->phase??null,['accepted','settled'],true)||!validStats222($r->launch222))return false;
        $fields[]='launch222';
    }
    if (!hasFields($r,$fields) ||
        !is_string($r->id) || !preg_match('/^[a-f0-9]{24}$/D',$r->id) || $r->player!==$i ||
        !in_array($r->phase,['accepted','settled','canceled','unresolved'],true) ||
        !integer($r->bag,1,4) || $r->zone!==null&&!integer($r->zone,-1,4) ||
        $r->score!==null&&!integer($r->score,-MAX_SEQ,MAX_SEQ)) return false;
    $f=$r->feedback;
    if ($f===null) return true;
    if ($r->phase!=='settled'||!hasFields($f,['energy','wrist','speed','loft','spin','drop','cue'])||
        !is_bool($f->drop)||!is_string($f->cue)||strlen($f->cue)>960) return false;
    foreach (['energy','wrist','speed','loft','spin'] as $k)
        if ($f->$k!==null&&!validRanges($f,[$k=>[-99999,99999]])) return false;
    return true;
}
function requestData(): object {
    $fetch = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($fetch !== '' && $fetch !== 'same-origin' && $fetch !== 'none') {
        reject(403, 'Use this site to access the match.');
    }
    if ($origin !== '') {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        // A TLS terminator may forward HTTPS to PHP as HTTP. Only accept that
        // discrepancy when the browser also reports a same-origin request.
        $proxyTls = !$secure && $fetch === 'same-origin' && strcasecmp($origin, 'https://' . $host) === 0;
        if (!$proxyTls && strcasecmp($origin, ($secure ? 'https://' : 'http://') . $host) !== 0) {
            reject(403, 'Use this site to access the match.');
        }
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? '';

    if ($method !== 'POST') {
        header('Allow: POST');
        reject(405, 'Use POST.');
    }
    if (($_SERVER['QUERY_STRING'] ?? '') !== '') reject(400, 'Use a JSON body.');
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        reject(415, 'JSON required.');
    }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > PHONE_BYTES) reject(413, 'Request too large.');
    $body = file_get_contents('php://input', false, null, 0, PHONE_BYTES + 1);
    if ($body === false || strlen($body) > PHONE_BYTES) reject(413, 'Request too large.');
    $p = json_decode($body, false, 12);
    $ops = [
        'create' => ['op','players'], 'host' => ['op','room','secret','state'],
        'end' => ['op','room','secret'], 'status' => ['op','room','key'],
        'joinGuest' => ['op','room','key'],
        'align211' => ['op','room','key','nonce','line211'],
        'offer21'=>['op','room','key','id','sdp'],
        'answer21'=>['op','room','secret','player','id','sdp'],
        'commitCalibration' => ['op','room','secret','player','tag','set'],
        'commitResult' => ['op','room','secret','player','tag','result'],
        'bagSeat' => ['op','room','secret','player','tag'],
        'swing' => ['op','room','key','nonce','seq','pose'],
        'throw' => ['op','room','key','nonce','shot'],
        'sample' => ['op','room','key','nonce','shot'],
        'retire22' => ['op','room','key','nonce'],
        'follow' => ['op','room','key','nonce','follow']
    ];
    if (is_object($p) && ($p->op ?? null)==='commitCalibration' && property_exists($p, 'change20')) {
        if (!isToken($p->change20)) reject(400,'Invalid calibration operation.');
        $ops['commitCalibration'][]='change20';
    }
    if(is_object($p)&&($p->op??'')==='status'&&isset($p->cloth21)&&isToken($p->cloth21))$ops['status'][]='cloth21';
    if(is_object($p)&&($p->op??'')==='status'&&isset($p->peer21)&&isToken($p->peer21))$ops['status'][]='peer21';
    if (is_object($p) && property_exists($p, 'hands')) $ops['create'][] = 'hands';
    if (is_object($p) && property_exists($p, 'invite')) $ops['create'][] = 'invite';
    if (is_object($p) && ($p->op??null)==='host' && is_array($p->receipts22??null)) $ops['host'][]='receipts22';
    if (is_object($p) && ($p->op??null)==='throw' && is_string($p->attempt22??null) &&
        preg_match('/^[a-f0-9]{24}$/D',$p->attempt22)) $ops['throw'][]='attempt22';
    if (is_object($p) && ($p->joined ?? null) === true) $ops['host'][] = 'joined';
    if (!is_object($p) || !is_string($p->op ?? null) || !isset($ops[$p->op]) ||
        !hasFields($p, $ops[$p->op])) reject(400, 'Invalid controller request.');
    if ($p->op !== 'create' && !isToken($p->room)) reject(400, 'Invalid phone room.');
    return $p;
}

function privateStore(): string {
    $env = static function (string $name) {
        $value = function_exists('getenv') ? getenv($name) : false;
        return $value === false ? ($_SERVER[$name] ?? $_ENV[$name] ?? false) : $value;
    };
    // A configured base is authoritative. Fail closed if it is unusable.
    $configured = $env('FOURBAG_PRIVATE_DIR');
    if ($configured !== false) {
        $candidates = [$configured];
    } else {
        // Some shared hosts restrict /tmp. Try PHP's file directories or
        // the account home, never a folder relative to the game's URL.
        $session = ini_get('session.save_handler') === 'files' ? (string)ini_get('session.save_path') : '';
        $candidates = [
            function_exists('sys_get_temp_dir') ? sys_get_temp_dir() : ini_get('sys_temp_dir'),
            ini_get('upload_tmp_dir'), preg_replace('/^\d+;(?:[0-7]+;)?/', '', $session), $env('HOME')
        ];
    }
    $web = @realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$web || empty($_SERVER['DOCUMENT_ROOT'])) reject(503, 'A private temporary directory is required.');
    $roots = [$web, __DIR__];
    if (!empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
        $context = @realpath($_SERVER['CONTEXT_DOCUMENT_ROOT']);
        if ($context) $roots[] = $context;
    }
    if($configured===false){
        $base=dirname($web);
        while(preg_match('~/(?:public_html|htdocs|httpdocs|wwwroot|www)(?:/|$)~i',$base)&&dirname($base)!==$base)$base=dirname($base);
        $home=$env('FOURBAG_ACCOUNT_DIR') ?: $base.'/.fourbag-private';
        if(is_string($home) && !is_link($home) && @is_file($home.'/installed') &&
           (($mode=@fileperms($home))!==false && !($mode & 0077)))array_unshift($candidates,$home);
    }
    $leaf = '/fourbag-phones-' . substr(hash('sha256', __FILE__), 0, 24);
    foreach ($candidates as $path) {
        if (!is_string($path) || !preg_match('~^(?:/|[a-zA-Z]:[\\\\/])~', $path)) continue;
        $base = @realpath($path);
        if (!$base || !is_dir($base)) continue;
        $dir = $base . $leaf;
        // Reject both the actual web root and known shared-host public trees.
        $normalized = str_replace('\\', '/', $dir) . '/';
        if (preg_match('~/(?:public_html|htdocs|httpdocs|wwwroot|www)/~i', $normalized)) continue;
        foreach ($roots as $root) {
            $prefix = rtrim(str_replace('\\', '/', $root), '/') . '/';
            if (strncasecmp($normalized, $prefix, strlen($prefix)) === 0) continue 2;
        }
        if (!is_dir($dir)) @mkdir($dir, 0700);
        $mode = @fileperms($dir);
        if (!is_dir($dir) || is_link($dir) || $mode === false || ($mode & 0077) ||
            (function_exists('posix_geteuid') && fileowner($dir) !== posix_geteuid()) ||
            !is_writable($dir) || !is_readable($dir)) continue;
        return $dir;
    }
    reject(503, 'A private temporary directory is required.');
}

// The directory lock is held across each read, revision check and atomic replacement.
function writeState(string $file, array $value): void {
    $bytes = json_encode($value, JSON_FLAGS);
    $tmp = dirname($file) . '/write.tmp';
    if (@file_put_contents($tmp, $bytes) !== strlen($bytes) || !@rename($tmp, $file)) {
        @unlink($tmp);
        reject(503, 'Could not save match.');
    }
}

function pruneRooms(string $dir, int $now): int {
    $active = 0;
    foreach (new DirectoryIterator($dir) as $entry) {
        if (!preg_match('/^room-[a-f0-9]{32}\.json$/D', $entry->getFilename())) continue;
        $file = $entry->getPathname();
        if (filemtime($file) <= $now - ROOM_LIFETIME) @unlink($file);
        else ++$active;
    }
    if (is_file($dir . '/creates.json') && filemtime($dir . '/creates.json') <= $now - 60) {
        @unlink($dir . '/creates.json');
    }
    @touch($dir . '/lock', $now);
    return $active;
}

function throttlePairing(string $dir, int $now): void {
    $file = $dir . '/creates.json';
    $recent = is_file($file) ? json_decode(file_get_contents($file), true, 4, JSON_THROW_ON_ERROR) : [];
    $recent = array_values(array_filter($recent, fn($v) => $v[0] > $now - 60));
    $key = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    if (count($recent) >= 90 || count(array_filter($recent, fn($v) => $v[1] === $key)) >= 12) {
        header('Retry-After: 60');
        reject(429, 'Please wait a minute before starting another link.');
    }
    $recent[] = [$now, $key];
    writeState($file, $recent);
}

function hasFields($v, array $keys): bool {
    return is_object($v) && count((array)$v) === count($keys)
        && !array_diff($keys, array_keys((array)$v));
}

function isToken($v): bool {
    return is_string($v) && preg_match('/^[a-f0-9]{32}$/D', $v);
}

function integer($v, int $lo, int $hi): bool {
    return is_int($v) && $v >= $lo && $v <= $hi;
}

function validLine211($p):bool{
    return is_object($p)&&hasFields($p,['x','turn'])&&integer($p->x,-18,18)&&validRanges($p,['turn'=>[-10.5,10.5]]);
}
function validTurn($s, int $count): bool {
    if (!is_object($s)) return false;
    $fields = ['player','nonce','ready','ordinal','score','bag','target'];
    if(property_exists($s,'line211')){
        if(!validLine211($s->line211))return false;
        $fields[]='line211';
    }
    if(property_exists($s,'gate202')){
        if(!in_array($s->gate202,['ready','hidden','players','pair','setup','calibration','menu','paired','paused','flight','switch','done','input','return'],true)
            || !property_exists($s,'feet') || !property_exists($s,'angle')
            || !validRanges($s,['feet'=>[8,25],'angle'=>[46,72]])
            || !integer($s->ack202??null,0,SWING_SEQ_MAX)
            || ($s->ready??null)!==($s->gate202==='ready')) return false;
        array_push($fields,'gate202','feet','angle','ack202');
        if(property_exists($s,'mark202')){
            $m=$s->mark202;
            if(!hasFields($m,['kind','zone','point','bag']) || !in_array($m->kind,['preview','landed','now'],true) ||
               !integer($m->zone,-1,4)||!integer($m->bag,1,4)||!is_array($m->point)||count($m->point)!==3)return false;
            foreach($m->point as $v)if((!is_int($v)&&!is_float($v))||!is_finite($v)||abs($v)>2000)return false;
            $fields[]='mark202';
        }
    }
    if (property_exists($s,'preview222')) {
        if(!validStats222($s->preview222,true)||($s->ready??false)!==true||isset($s->cal))return false;
        $fields[]='preview222';
    }
    if (property_exists($s,'lab222')) {
        if ($s->lab222!==true)return false;
        $fields[]='lab222';
    }
    if (property_exists($s,'window19')) {
        if (!hasFields($s->window19,['offset','width']) || !validRanges($s->window19,['offset'=>[-220,220],'width'=>[22,48]]) || isset($s->cal))return false;
        $fields[]='window19';
    }
    if (property_exists($s,'style')) {
        if (!in_array($s->style, ['assisted','realistic'], true)) return false;
        $fields[]='style';
    }
    if (property_exists($s, 'input') && !in_array($s->input, ['motion','touch'], true)) return false;
    if (property_exists($s, 'cal')) {
        if(property_exists($s, 'curve21')){
            if($s->curve21!==true || isset($s->calTotal) || isset($s->input)&&$s->input!=='motion')return false;
            $fields[]='curve21';
        }
        $last = 4;
        if (property_exists($s,'calTotal')) {
            if ($s->calTotal!==6) return false;
            $fields[]='calTotal';
            $last=7;
        }
        if (!integer($s->cal, 1, $last) || ($s->cal === $last && ($s->ready ?? null) !== false)) return false;
        $fields[] = 'cal';
        if ($s->cal >= 2 && isset($s->input)) $fields[] = 'input';
    } elseif (property_exists($s, 'bias')) {
        if (!hasFields($s->bias, ['x','y']) || !validRanges($s->bias, ['x'=>[-6,6], 'y'=>[-6,6]])) return false;
        $fields[] = 'bias';
        $fields[] = 'input';
        if (property_exists($s, 'otherBias')) {
            if (!hasFields($s->otherBias, ['x','y']) || !validRanges($s->otherBias, ['x'=>[-6,6], 'y'=>[-6,6]])) return false;
            $fields[] = 'otherBias';
        }
    }
    return hasFields($s, $fields)
        && integer($s->player, 0, $count - 1) && integer($s->target, 0, 4)
        && integer($s->ordinal, 0, MAX_SEQ) && integer($s->bag, 1, 5)
        && integer($s->score, -MAX_SEQ, MAX_SEQ) && is_bool($s->ready)
        && is_string($s->nonce)
        && ($s->ready ? preg_match('/^[A-Za-z0-9_.:-]{1,128}$/D', $s->nonce) : $s->nonce === '');
}

function validRanges($s, array $ranges): bool {
    foreach ($ranges as $key => [$min, $max]) {
        $v = $s->$key;
        if ((!is_int($v) && !is_float($v)) || !is_finite($v) || $v < $min || $v > $max) return false;
    }
    return true;
}

// Only post-release animation can carry an ordered wrist path.
// Each update contains the entire short prefix. Missing an update
// therefore cannot change the throw or make the receiver lose a bend.
function follow18($s): bool {
    if (!is_object($s) || !property_exists($s, 'path18')) return validAim($s, true);
    $copy=clone $s;
    unset($copy->path18,$copy->done18);
    if (!validAim($copy,true) || !is_bool($s->done18??null) || !is_array($s->path18)
        || !$s->path18 || count($s->path18)>30) return false;
    $prev=-15;
    foreach($s->path18 as $row) {
        if (!is_array($row) || count($row)!==4 || !integer($row[0],$prev+16,720))return false;
        foreach(array_slice($row,1) as $v)
            if ((!is_int($v)&&!is_float($v))||!is_finite($v)||abs($v)>1)return false;
        $prev=$row[0];
    }
    return $s->ms===$prev;
}
function validAim($s, bool $after = false): bool {
    $ranges = ['x'=>[-15,15], 'y'=>[-3,27], 'bank'=>[-180,180], 'pitch'=>[-180,180],
               'yaw'=>[-180,180], 'rate'=>[0,3000], 'ms'=>$after ? [1,1500] : [0,9000]];
    if (!$after) $ranges += ['loft'=>[20,60], 'spin'=>[-20,20]];
    $fields = array_keys($ranges);
    if (!$after) $fields[] = 'mode';
    return hasFields($s, $fields)
        && ($after || in_array($s->mode, ['motion','touch'], true))
        && validRanges($s, $ranges);
}

function validValues($s, array $ranges, bool $swing = false): bool {
    if (!is_object($s)) return false;
    $fields = array_merge(['target'], array_keys($ranges));
    // R22. Optional sight coordinates in hundredths of an inch, screen
    // orientation and elapsed intervals. No raw readings or device IDs.
    if (property_exists($s,'observation22')) {
        $bounds=[[-14000,14000],[-300,2700],[-14000,14000],[-300,2700],[0,1],[-360,360],[-360,360],[-1,174],[-1,600],[0,1]];
        $v=$s->observation22;
        if ($swing||!is_array($v)||count($v)!==count($bounds)) return false;
        foreach($bounds as $i=>[$lo,$hi])if(!integer($v[$i],$lo,$hi))return false;
        $fields[]='observation22';
    }
    // Optional summary from a Motion controller. No device ID, clock or sensor trace.
    if (property_exists($s,'diag')) {
        $limits=['motion'=>500,'orientation'=>500,'gap'=>9999,'rtt'=>30000,'failed'=>9999];
        if (($s->aimData->mode??null)!=='motion'||!hasFields($s->diag,array_keys($limits))) return false;
        foreach($limits as $name=>$limit)
            if (!integer($s->diag->$name,$name==='failed'?0:-1,$limit)) return false;
        $fields[]='diag';
    }
    if (property_exists($s,'stroke')) {
        $bands=['speed'=>[0,12],'strokeMs'=>[0,1600],'peakBack'=>[0,1],'timingMs'=>[-220,220],
                'lateral'=>[-2.1,2.1],'pitchAt'=>[-180,180],'wrist'=>[-1200,1200],'drive'=>[-6,6]];
        if (($s->aimData->mode??null)!=='motion'||!hasFields($s->stroke,array_keys($bands))||!validRanges($s->stroke,$bands)) return false;
        $fields[]='stroke';
    }
    // Visual position belongs only to live phone previews, never a throw.
    if (property_exists($s,'view222')) {
        if (!$swing || !isset($s->arc221) || !is_array($s->view222) || count($s->view222)!==6) return false;
        foreach ([[-1500,1600],[-1000,1000],[0,240],[0,2000],[-220,220],[-2000,2000]] as $i=>$bounds) {
            $n=$s->view222[$i]??null;
            if (!is_int($n) || $n<$bounds[0] || $n>$bounds[1]) return false;
        }
        $fields[]='view222';
    }
    if (property_exists($s,'arc221')) {
        if (!$swing || !isset($s->flow19) || !validRanges($s,['arc221'=>[-150,160]]))return false;
        $fields[]='arc221';
    }
    if (property_exists($s,'anchor20')) {
        if (!isset($s->flow19)||!integer($s->anchor20,1,2))return false;
        $fields[]='anchor20';
    }
    if (property_exists($s,'flow19')) {
        $limits=['travel'=>[-1,1],'velocity'=>[-10,10],'confidence'=>[0,1],'brake'=>[0,1],
                 'phase'=>[-220,220],'load'=>[0,1],'wrist'=>[-1,1]];
        if (!isset($s->stroke) || !hasFields($s->flow19,array_keys($limits)) || !validRanges($s->flow19,$limits))return false;
        $fields[]='flow19';
    }
    if (property_exists($s,'probe19')) {
        if (!$swing || !isset($s->flow19) ||
           !is_array($s->probe19)||count($s->probe19)!==7)return false;
        foreach([1100,1100,1100,1,1,45,45] as $i=>$bound) {
            $v=$s->probe19[$i];
            if ((!is_float($v)&&!is_int($v))||!is_finite($v)||abs($v)>$bound||(($i===3||$i===4)&&$v<0))return false;
        }
        $fields[]='probe19';
    }
    if (property_exists($s,'arm18')) {
        $limits=['wrist'=>[0,2000],'momentum'=>[0,1],'confidence'=>[0,1],'heading'=>[-1,1]];
        if (!isset($s->stroke) || !hasFields($s->arm18,array_keys($limits)) || !validRanges($s->arm18,$limits))return false;
        $fields[]='arm18';
    }
    if (property_exists($s,'wrist17')) {
        $bounds=['bend'=>[-1100,1100],'roll'=>[-1100,1100],'twist'=>[-1100,1100],'quality'=>[0,1],'forward'=>[0,1],'lag'=>[0,600]];
        if ($swing || !isset($s->stroke) || !hasFields($s->wrist17,array_keys($bounds)) || !validRanges($s->wrist17,$bounds))return false;
        $fields[]='wrist17';
    }
    if ($swing && property_exists($s,'curve17')) {
        if(!isset($s->stamp) || !is_array($s->curve17) || count($s->curve17)>6)return false;
        $prior=-161;
        foreach($s->curve17 as $sample) {
            if(!is_array($sample)||count($sample)!==4||!integer($sample[0],$prior+1,-1))return false;
            $prior=$sample[0];
            foreach(array_slice($sample,1) as $v)if(!(is_int($v)||is_float($v))||!is_finite($v)||abs($v)>1)return false;
        }
        $fields[]='curve17';
    }
    if ($swing && property_exists($s,'velocity')) {
        if (!isset($s->stamp)||!validRanges($s,['velocity'=>[-12,12]])||!integer($s->stamp,0,MAX_SEQ)) return false;
        $fields[]='velocity'; $fields[]='stamp';
    }
    if (!$swing && property_exists($s,'trace')) {
        if (!is_array($s->trace)||count($s->trace)<1||count($s->trace)>56) return false;
        $last=-1651;
        foreach ($s->trace as $q) {
            if (!is_array($q)||count($q)!==5||!integer($q[0],$last+1,0)) return false;
            $last=$q[0];
            for ($i=1;$i<=4;++$i) {
                $v=$q[$i];
                if ((!is_int($v)&&!is_float($v))||!is_finite($v)||($i===4?($v<0||$v>120):abs($v)>1)) return false;
            }
        }
        if ($last!==0) return false;
        $fields[]='trace';
    }
    if (property_exists($s,'poses19')) {
        if ($swing || !isset($s->flow19,$s->trace) || !is_array($s->poses19) || count($s->poses19)!==count($s->trace))return false;
        foreach ($s->poses19 as $v) {
            if (!is_array($v)||count($v)!==5||!integer($v[0],-100,100)||!integer($v[1],0,100)
               ||!integer($v[2],0,100)||!integer($v[3],-220,220)||!integer($v[4],0,100))return false;
        }
        $fields[]='poses19';
    }
    if ($swing && ($s->practice ?? null) === true) $fields[] = 'practice';
    if (property_exists($s, 'aimData')) {
        if (!validAim($s->aimData)) return false;
        $fields[] = 'aimData';
    }
    return hasFields($s, $fields) && integer($s->target, 0, 4) && validRanges($s, $ranges);
}

function validShot($s): bool {
    return validValues($s, ['power'=>[80,120], 'aim'=>[-15,15], 'loft'=>[20,60],
                            'spin'=>[-20,20], 'tilt'=>[-45,45], 'pitch'=>[-45,45]]);
}

function validSwing(object $p): bool {
    return integer($p->seq, 1, SWING_SEQ_MAX)
        && ($p->pose === null || validValues($p->pose, [
            'reach'=>[-1,1], 'roll'=>[-1,1], 'twist'=>[-1,1], 'power'=>[0,120]
        ], true));
}

function createPairing(object $p, string $dir, int $now): void {
    if (!is_array($p->players) || count($p->players) < 1 || count($p->players) > 4)
        reject(400, 'Invalid players.');
    foreach ($p->players as $name) {
        if (!is_string($name) || !preg_match('/^[^\x00-\x1f\x7f]{1,64}$/uD', $name)
            || !preg_match('/\S/u', $name)) reject(400, 'Invalid players.');
    }
    if (property_exists($p, 'hands')) {
        if (!is_array($p->hands) || count($p->hands) !== count($p->players))
            reject(400, 'Invalid player hands.');
        foreach ($p->hands as $hand)
            if (!in_array($hand, ['left','right'], true)) reject(400, 'Invalid player hands.');
    }
    $extra = [];
    if (property_exists($p, 'invite')) {
        $v = $p->invite;
        $fields = ['match','mode','seats'];
        if (is_object($v) && property_exists($v,'place')) {
            $fields[]='place';
            if (!is_string($v->place) || !preg_match('/\S/u',$v->place) || !preg_match('/^[^\p{Cc}\p{Cf}]{1,68}$/uD',$v->place))
                reject(400,'Invalid court name.');
        }
        if (is_object($v) && property_exists($v, 'reserved')) {
            $fields[] = 'reserved';
            if (!is_array($v->reserved) || count($v->reserved) > count($p->players)
                || array_filter($v->reserved, fn($id)=>!isToken($id)))
                reject(400, 'Invalid court roster.');
        }
        if (!hasFields($v, $fields) || !isToken($v->match)
            || !in_array($v->mode, ['ten','high','astro','practice'], true)
            || !is_array($v->seats) || count($v->seats) !== count($p->players)
            || !in_array(true, $v->seats, true) || array_filter($v->seats, fn($s)=>!is_bool($s)))
            reject(400, 'Invalid court invitation.');
        $extra = ['invite'=>$v, 'bindings'=>array_fill(0, count($p->players), null)];
    }
    throttlePairing($dir, $now);
    if (pruneRooms($dir, $now) >= 256) reject(429, 'Too many phone games.');
    do {
        $room = bin2hex(random_bytes(16));
        $file = $dir . '/room-' . $room . '.json';
    } while (file_exists($file));
    $secret = bin2hex(random_bytes(32));
    $keys = $hashes = [];
    foreach ($p->players as $name) {
        $key = bin2hex(random_bytes(16));
        $keys[] = $key;
        $hashes[] = hash('sha256', $key);
    }
    writeState($file, ['auth'=>hash('sha256',$secret), 'keys'=>$hashes, 'players'=>$p->players,
                       'seen'=>array_fill(0,count($keys),0), 'updated'=>microtime(true),
                       'state'=>null, 'pending'=>null, 'hands'=>$p->hands ?? null] + $extra);
    sendJson(['room'=>$room, 'secret'=>$secret, 'keys'=>$keys]);
}

function lockRelay(string $dir) {
    $lock = @fopen($dir . '/lock', 'c+');
    if (!$lock || !flock($lock, LOCK_EX)) reject(503, 'Private match storage unavailable.');
    clearstatcache();
    return $lock;
}

function readRoom(string $dir, string $room, float $now, bool $commit = false): array {
    if (filemtime($dir . '/lock') < $now - 60) pruneRooms($dir,(int)$now);
    $file = $dir . '/room-' . $room . '.json';
    if (!is_file($file)) reject(404,'Pairing ended or expired.');
    $game = json_decode(file_get_contents($file),false,16,JSON_THROW_ON_ERROR);
    // A disconnected host must expire even when a phone keeps polling.
    if ($now - $game->updated >= ROOM_LIFETIME) {
        @unlink($file);
        reject(404, 'Pairing ended or expired.');
    }
    if (!$commit && isset($game->ended)) reject(404, 'Pairing ended or expired.');
    return [$file,$game];
}

function inviteIndex(object $game, mixed $key): int {
    if (isToken($key)) {
        $digest = hash('sha256', $key);
        foreach ($game->keys as $i=>$hash)
            if (($game->invite->seats[$i] ?? false) && hash_equals($hash, $digest)) return $i;
    }
    reject(403, 'Invalid invitation.');
}

// Every successful join rotates control. Keep an already accepted throw in
// the queue but retire any pose from the old controller.
function connectPlayer(string $file, object $game, int $i): array {
    $controller = bin2hex(random_bytes(16));
    // Rotating credentials also retires the last browser's negotiated path.
    if(isset($game->links21))$game->links21[$i]=null;
    if(($game->move211->player??-1)===$i)unset($game->move211);
    $game->bindings[$i]->controller = hash('sha256', $controller);
    $game->seen[$i] = microtime(true);
    if (($game->state->player ?? null) === $i) unset($game->swing, $game->swingSeq);
    writeState($file, (array)$game);
    return ['controller'=>$controller,'player'=>$i];
}

// Only a joined controller can offer a data channel for its own seat.
// SDP is short-lived, never published to spectators or included in the score.
function validateLink21(object $p):void {
    if(!isToken($p->id)||!is_string($p->sdp)||strlen($p->sdp)>6900||
       !str_starts_with($p->sdp,'v=0')||str_contains($p->sdp,"\0")||
       !str_contains($p->sdp,'a=fingerprint:')||!str_contains($p->sdp,'a=ice-ufrag:')||
       !preg_match('/^m=application [^\r\n]+ [^\r\n]*webrtc-datachannel/m',$p->sdp)||
       preg_match_all('/^m=/m',$p->sdp)!==1)reject(400,'Invalid data channel description.');
}
function checkHost(object $game, object $p): void {
    if (!is_string($p->secret) || !hash_equals($game->auth, hash('sha256', $p->secret)))
        reject(403, 'Invalid host key.');
}

// All transitions are atomic. A host may poll repeatedly for the same shot
// until a new nonce or a locked turn explicitly retires it.
function relay(): void {
    $p = requestData();
    $dir = privateStore();
    if (in_array($p->op, ['commitResult','commitCalibration','bagSeat'], true)) {
        // No account session is opened for the host. The owner is looked
        // up in the signed-in player's seat, never supplied by the court.
        define('FOURBAG_RELAY_COMMIT', true);
        require_once __DIR__.'/accounts.php';
        commitSeat($dir, $p);
    }
    $lock = lockRelay($dir);
    $now = microtime(true);
    if ($p->op === 'create') createPairing($p,$dir,(int)$now);
    [$file,$game] = readRoom($dir, $p->room, $now);
    $old = $game->state;
    if($p->op==='answer21'){
        checkHost($game,$p);validateLink21($p);
        if(!integer($p->player,0,count($game->players)-1))reject(400,'Invalid seat.');
        $link=$game->links21[$p->player]??null;
        if(!$link||$link->id!==$p->id||$now-$link->time>22)reject(409,'Pairing attempt expired.');
        if(isset($link->answer)&&$link->answer!==$p->sdp)reject(409,'Answer already set.');
        $link->answer=$p->sdp;unset($link->offer);
        writeState($file,(array)$game);sendJson(['ok'=>true]);
    }
    if ($p->op === 'host' || $p->op === 'end') {
        checkHost($game, $p);
        if ($p->op === 'end') {
            if (array_filter($game->bindings ?? [], fn($b)=>isset($b->owner))) {
                // End controller access immediately. Keep only what's needed
                // for retries of outstanding saves for one room lifetime.
                $game->ended = true;
                $game->updated = $now;
                unset($game->receipts22,$game->links21,$game->keys, $game->state, $game->pending, $game->swing, $game->release);
                foreach ($game->bindings as $binding) if ($binding) unset($binding->controller);
                writeState($file, (array)$game);
            } elseif (!@unlink($file)) reject(503,'Could not close pairing.');
            sendJson(['ended'=>true]);
        }
        $s = $p->state;
        if (!validTurn($s,count($game->players))) reject(400, 'Invalid turn state.');
        if ($old && $s->ordinal <= $old->ordinal) reject(409,'Stale host update.');
        if (($game->invite->seats[$s->player] ?? false) && !$game->bindings[$s->player]) {
            $s->ready = false;
            $s->nonce = '';
            if(isset($s->gate202))$s->gate202='players';
        }
        if ($now-$game->updated>6 || !$s->ready || !$old || $s->nonce !== $old->nonce || $s->player !== $old->player
            || ($s->cal ?? null) !== ($old->cal ?? null)
            || ($s->calTotal ?? null) !== ($old->calTotal ?? null)
            || ($s->curve21 ?? null) !== ($old->curve21 ?? null)
            || (isset($s->cal) && ($s->input ?? null) !== ($old->input ?? null))) {
            $game->pending = null;
            unset($game->retire22);
            unset($game->swing, $game->swingSeq);
        }
        if(isset($game->move211)&&(!$s->ready||$s->nonce!==$game->move211->nonce||
            $s->player!==$game->move211->player||$now-$game->move211->time>5))unset($game->move211);
        if (isset($p->receipts22)) {
            if (count($p->receipts22)!==count($game->players)) reject(400,'Invalid seat count.');
            foreach($p->receipts22 as $seat=>$receipt)
                if(!validReceipt22($receipt,$seat)) reject(400,'Invalid throw receipt.');
            $game->receipts22=$p->receipts22;
        }
        $game->state = $s;
        $game->updated = $now;
        $online = array_map(fn($v) => $now - $v <= PHONE_ONLINE, $game->seen);
        $response = ['online'=>$online, 'pending'=>$game->pending];
        if(isset($game->move211))$response['move211']=$game->move211;
        if(isset($game->retire22))$response['retire22']=$game->retire22;
        if(isset($s->gate202)){
            $response['version202']=true;
            if(isset($game->bindings))$response['cloth21']=array_map(fn($b)=>$b->cloth21??null,$game->bindings);
            if(isset($game->links21)){
                $response['links21']=[];
                foreach($game->links21 as $link){
                    if($link&&$now-$link->time>22)unset($link->offer,$link->answer);
                    $response['links21'][]= !$link?null:
                       (isset($link->offer)?['id'=>$link->id,'offer'=>$link->offer]:['id'=>$link->id]);
                }
            }
            $response['phones202']=array_map(fn($t)=>$now-$t<=PHONE_ONLINE,$game->phones202??array_fill(0,count($online),0));
        }
        if (isset($game->invite) && !isset($p->joined)) {
            // Do not serialize a binding. Only the court-facing projection
            // can leave the relay, never an owner id, profile id or key hash.
            $response['joins'] = array_map(fn($b) => $b->public ?? null, $game->bindings);
        }
        if (isset($s->cal)) unset($game->release);
        if (isset($game->release)) {
            $age = $now - $game->release->time;
            if ($game->pending && $age >= 0) $response['releaseAge18']=(int)round($age*1000);
            if ($age < 0 || $age >= FOLLOW_TTL) unset($game->release);
            elseif (isset($game->release->packet)) $response['follow'] = $game->release->packet;
        }
        if (isset($game->swing)) {
            $age = $now - $game->swing->time;
            if ($age >= 0 && $age < SWING_TTL) {
                $response['swing'] = ['nonce'=>$s->nonce, 'seq'=>$game->swingSeq,
                                      'pose'=>$game->swing->pose, 'age'=>$age];
            } else {
                unset($game->swing);
            }
        }
        writeState($file,(array)$game);
        sendJson($response);
    }
    if ($p->op === 'joinGuest') {
        $i = inviteIndex($game, $p->key);
        $binding = $game->bindings[$i];
        if ($binding && !$binding->public->guest) reject(409, 'Sign in with the profile that joined this seat.');
        $game->bindings[$i] ??= (object)['public'=>(object)['guest'=>true]];
        sendJson(connectPlayer($file, $game, $i));
    }
    $i = null;
    if (isToken($p->key)) {
        $digest = hash('sha256', $p->key);
        foreach ($game->keys as $j=>$v) {
            if (!($game->invite->seats[$j] ?? false)) {
                if (hash_equals($v, $digest)) $i = $j;
                continue;
            }
            $binding = $game->bindings[$j];
            if (hash_equals($v, $digest)) {
                if ($p->op !== 'status') reject(403, 'Join the court before playing.');
                sendJson(['player'=>$j, 'name'=>$game->players[$j], 'hand'=>$game->hands[$j] ?? 'right',
                    'state'=>null, 'submitted'=>false,
                    'invite'=>[...(isset($game->invite->place)?['place'=>$game->invite->place]:[]),
                               'mode'=>$game->invite->mode, 'match'=>$game->invite->match,
                               'claimed'=>!$binding ? 'open' : ($binding->public->guest ? 'guest' : 'profile')]]);
            }
            if ($binding && hash_equals($binding->controller, $digest)) $i = $j;
        }
    }
    if ($i === null) reject(403,'Invalid player key.');
    if($p->op==='offer21'){
        validateLink21($p);
        $game->links21??=array_fill(0,count($game->players),null);
        $prior=$game->links21[$i];
        if($prior&&$prior->id===$p->id)sendJson(['ok'=>true]);
        if($prior&&$now-$prior->time<0.4)reject(429,'Wait for pairing.');
        $game->links21[$i]=(object)['id'=>$p->id,'offer'=>$p->sdp,'time'=>$now];
        writeState($file,(array)$game);sendJson(['ok'=>true]);
    }
    if ($p->op === 'status') {
        $dirty21=false;
        if(isset($p->cloth21,$game->bindings[$i]->public->tag)&&($game->bindings[$i]->cloth21??'')!==$p->cloth21){
            $game->bindings[$i]->cloth21=$p->cloth21;
            $dirty21=true;
        }
        $game->phones202 ??=array_fill(0,count($game->players),0);
        if ($dirty21 || $now - $game->phones202[$i] >= 0.65) {
            $game->phones202[$i]=$now;
            $game->seen[$i] = $now;
            writeState($file,(array)$game);
        }
        $status = ['player'=>$i,'name'=>$game->players[$i],'state'=>$old,
                   'submitted'=>$game->pending !== null && $game->pending->player === $i];
        if (isset($game->receipts22[$i])) $status['receipt22']=$game->receipts22[$i];
        $status['direct21']=true;
        $link=$game->links21[$i]??null;
        if($link&&($p->peer21??null)===$link->id&&isset($link->answer)&&$now-$link->time<22)
           $status['answer21']=['id'=>$link->id,'sdp'=>$link->answer];
        $status['hostAgeMs']=max(0,(int)round(($now-$game->updated)*1000));
        if ($old && $i!==$old->player) {
            $status['state']=clone $old;
            unset($status['state']->preview222,$status['state']->window19,$status['state']->mark202,$status['state']->ack202);
        }
        if (isset($game->hands[$i])) $status['hand'] = $game->hands[$i];
        if (isset($game->bindings[$i])) {
            $binding = $game->bindings[$i];
            $status['linked'] = !$binding->public->guest;
            if ($status['linked']) {
                $status['name'] = $binding->public->name;
                $status['hand'] = $binding->public->hand;
            }
            if (isset($binding->result)) $status['result'] = $binding->result;
        }
        sendJson($status);
    }
    // A release may already have been consumed by the host. A follow
    // measurement cannot reopen the turn or modify its queued throw.
    if ($p->op === 'follow') {
        if (!follow18($p->follow)) reject(400, 'Invalid follow-through.');
        $release = $game->release ?? null;
        $oldFollow = $release->packet->follow ?? null;
        // json_decode loads the stored packet as an object.
        if ($oldFollow) {
            $fresh=$p->follow->path18??[];
            $prior=$oldFollow->path18??[];
            if (!$prior || !$fresh || ($oldFollow->done18??true)
                || array_slice($fresh,0,count($prior))!==$prior
                || (count($fresh)===count($prior)&&!$p->follow->done18))
                reject(409,'Follow-through update retired.');
        }
        if (!$release || $release->player !== $i || $release->nonce !== $p->nonce ||
            ($oldFollow->done18 ?? isset($release->packet)) || $now < $release->time || $now - $release->time > FOLLOW_WINDOW)
            reject(409, 'Follow-through unavailable.');
        $release->packet = ['player'=>$i, 'nonce'=>$release->nonce, 'follow'=>$p->follow];
        $game->seen[$i] = $now;
        writeState($file,(array)$game);
        sendJson(['ok'=>true]);
    }
    if(isset($game->retire22))reject(409,'Turn is closing.');
    if($p->op==='retire22'){
        if(!$old||!$old->ready||$old->player!==$i||$game->pending!==null||$now-$game->updated>6||
           !is_string($p->nonce)||$old->nonce!==$p->nonce)reject(409,'Check the current throw.');
        $game->retire22=$p->nonce;
        unset($game->swing,$game->move211);
        writeState($file,(array)$game);
        sendJson(['ok'=>true]);
    }
    if($p->op==='align211'){
        if(!validLine211($p->line211))reject(400,'Invalid player alignment.');
        if(!$old||!isset($old->line211)||isset($old->cal)||!$old->ready||$old->player!==$i||
           $now-$game->updated>6||$game->pending!==null||$old->nonce!==$p->nonce)
           reject(409,'Wait for your turn.');
        $game->move211=(object)['line211'=>$p->line211,'nonce'=>$p->nonce,'player'=>$i,'time'=>$now];
        unset($game->swing);
        $game->seen[$i]=$now;
        writeState($file,(array)$game);
        sendJson(['ok'=>true]);
    }
    if(isset($game->move211)&&$now-$game->move211->time<=5)reject(409,'Wait for alignment to finish.');
    if ($p->op === 'swing') {
        if (!validSwing($p)) reject(400, 'Invalid swing.');
    } elseif (!validShot($p->shot) || ($p->op === 'sample' && !isset($p->shot->aimData)))
        reject(400, 'Invalid throw.');
    if (!$old || $now-$game->updated>6 || !$old->ready || $old->player !== $i || $game->pending !== null ||
        $old->nonce !== $p->nonce) {
        if ($p->op==='swing' && ($p->pose===null || isset($p->pose->stamp)))
            sendJson(['ok'=>false,'discarded'=>true]);
        reject(409,'Throw unavailable. Check the active turn.');
    }
    if ($p->op !== 'swing' && ($p->op === 'sample') !== isset($old->cal))
        reject(409, 'Check the active calibration step.');
    if ($p->op==='sample' && isset($old->curve21) && (($p->shot->aimData->mode??null)!=='motion'||!isset($p->shot->stroke)))
        reject(409,'Enable phone motion to train a power curve.');
    if ($p->op === 'sample' && isset($old->input) && $p->shot->aimData->mode !== $old->input)
        reject(409, 'Use the same input as your first practice swing.');
    // Retain the sequence after cancel/expiry so delayed packets cannot
    // revive a pose. A swing never queues a shot or prolongs a host session.
    if ($p->op === 'swing') {
        if ($p->seq <= ($game->swingSeq ?? 0)) sendJson(['ok'=>true]);
        $game->swingSeq = $p->seq;
        if ($p->pose === null) unset($game->swing);
        else $game->swing = ['time'=>$now, 'pose'=>$p->pose];
    } else {
        unset($game->swing, $game->swingSeq);
        $game->pending = ['player'=>$i, 'nonce'=>$old->nonce, 'shot'=>$p->shot];
        if (isset($p->attempt22)) $game->pending['attempt22']=$p->attempt22;
        if ($p->op === 'sample') $game->pending['cal'] = $old->cal;
        else $game->release = ['player'=>$i, 'nonce'=>$old->nonce, 'time'=>$now];
    }
    $game->seen[$i] = $now;
    writeState($file,(array)$game);
    // The active seat was checked above. Reuse the existing swing reply.
    if($p->op==='swing'&&$p->pose!==null&&isset($old->preview222))
        sendJson(['ok'=>true,'preview222'=>$old->preview222]);
    sendJson(['ok'=>true]);
}

if (!defined('FOURBAG_ACCOUNT_REQUEST')) {
    try {
        relay();
    } catch (Throwable $error) {
        reject(503, 'Controller service unavailable.');
    }
}
