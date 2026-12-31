<?php
// GitHub runner test only. Never read a game installation's connection settings.
// Start a disposable local MySQL server. Pass FB_TEST_DB_HOST, FB_TEST_DB_PORT,
// FB_TEST_DB_USER, FB_TEST_DB_PASSWORD and FB_TEST_DB_SCHEMA=fourbag_test_r23.
// Run php tests/native23.php . from the repository root.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!extension_loaded('pdo_mysql')) throw new RuntimeException('The fixture requires pdo_mysql.');
$host=getenv('FB_TEST_DB_HOST');
$port=filter_var(getenv('FB_TEST_DB_PORT'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]]);
$schema=getenv('FB_TEST_DB_SCHEMA');
$user=getenv('FB_TEST_DB_USER');
$password=getenv('FB_TEST_DB_PASSWORD');
if (!in_array($host,['127.0.0.1','localhost'],true) || !$port || $schema!=='fourbag_test_r23'
    || $user===false || $user==='' || $password===false) {
    fwrite(STDERR,"Use a local runner, explicit fixture credentials and the fourbag_test_r23 test schema.\n");
    exit(2);
}
define('FOURBAG_INSTALL',true);
require ($argv[1]??'.').'/accounts.php';
function check23(bool $pass,string $label):void {
    if(!$pass) throw new RuntimeException('Native dashboard fixture failed at '.$label);
}
// Connect without a default database. Unconditionally fail on an existing schema.
// The cleanup scope starts only after CREATE DATABASE succeeds.
$pdo=new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",$user,$password,[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES=>false,
    PDO::ATTR_TIMEOUT=>5,
    PDO::MYSQL_ATTR_MULTI_STATEMENTS=>false
]);
unset($password);
$pdo->exec("SET SESSION sql_mode='STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
$pdo->exec("CREATE DATABASE `fourbag_test_r23` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
try {
    $pdo->exec("USE `fourbag_test_r23`");
    $tables=[
        'accounts'=>'account_id CHAR(32) PRIMARY KEY, username VARCHAR(32) NOT NULL UNIQUE',
        'players'=>'player_id CHAR(32) PRIMARY KEY, owner_id CHAR(32) NOT NULL, display_name VARCHAR(64) NOT NULL,
                    throwing_hand VARCHAR(8) NOT NULL, archived TINYINT NOT NULL, stats TEXT NOT NULL, position_id INT NOT NULL',
        'results'=>'receipt BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, player_id CHAR(32) NOT NULL,
                    detail TEXT, game_mode VARCHAR(12), played_at BIGINT'
    ];
    foreach($tables as $name=>$cols){
        $pdo->exec("CREATE TEMPORARY TABLE fourbag16_$name ($cols) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    $pdo->exec("INSERT INTO fourbag16_accounts VALUES ('a','Reed'),('b','Jones')");
    $stmt=$pdo->prepare('INSERT INTO fourbag16_players VALUES(?,?,?,?,?,?,?)');
    $stmt->execute(['one','a','Anne','left',0,json_encode(['games'=>3]),1]);
    $stmt->execute(['two','b','Zoë','right',1,json_encode(['games'=>1]),2]);
    $stmt=$pdo->prepare('INSERT INTO fourbag16_results VALUES(?,?,?,?,?)');
    $stmt->execute([1,'one',json_encode(['score'=>2]),'ten',900]);
    $stmt->execute([2,'one',json_encode(['score'=>4]),'ten',1100]);
    $stmt->execute([3,'two',json_encode(['score'=>0]),'astro',1100]);
    $stmt->execute([4,'one',null,null,null]);
    $store=new CourtStore($pdo,'test');
    $list=iterator_to_array($store->deskRoster23());
    check23(count($list)===2 && $list[0][0]==='a' && $list[0][1]['stats']['games']===3
            && $list[1][1]['archived'] && $list[1][1]['name']==='Zoë','roster');
    $p=(object)['filter'=>'','query'=>'','account'=>'','player'=>''];
    [$count,$first]=$store->deskResults23($p,2,0);
    [$n,$next]=$store->deskResults23($p,2,2);
    check23($count===3 && $n===3 && count($first)===2 && count($next)===1
            && $first[0][0]==='two' && $first[1][1]['score']===4 && $next[0][1]['score']===2,'paging and tied dates');
    $p->query='rEeD';$p->account='a';$p->player='one';$p->filter='ten';
    check23($store->deskResults23($p,2,0)[0]===2,'name and mode filters');
    $p->query='%';
    check23($store->deskResults23($p,2,0)[0]===0,'literal percent');
    $p->query='Anne';$p->account='b';
    check23($store->deskResults23($p,2,0)[0]===0,'owner isolation');
    $p->query='ZOË';$p->player='two';$p->filter='astro';
    check23($store->deskResults23($p,2,0)[0]===1,'UTF-8 player lookup');
    unset($store,$stmt);
    foreach(array_reverse(array_keys($tables)) as $name)$pdo->exec("DROP TEMPORARY TABLE fourbag16_$name");
} finally {
    $pdo->exec('DROP DATABASE `fourbag_test_r23`');
}
echo "PASS native MySQL dashboard roster, paging, archived flags, receipt ordering, missing details, mode and UTF-8 search, literal filters and owner isolation.\n";
