<?php
// Run the two read-only dashboard queries against a small in-memory SQL fixture.
// SQLite compatibility functions cover the two MySQL string expressions.
declare(strict_types=1);
define('FOURBAG_INSTALL',true);
require ($argv[1]??'.').'/accounts.php';
$db=new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE,PDO::FETCH_ASSOC);
$db->sqliteCreateFunction('LOCATE',static function($k,$v){$i=strpos($v,$k);return $i===false?0:$i+1;},2);
$db->sqliteCreateFunction('CONCAT',static fn(...$v)=>implode('',$v),-1);
$db->exec('CREATE TABLE fourbag16_players (owner_id TEXT, player_id TEXT, display_name TEXT, throwing_hand TEXT, archived INT, stats TEXT, position_id INT);
  CREATE TABLE fourbag16_accounts(account_id TEXT,username TEXT);
  CREATE TABLE fourbag16_results(receipt INTEGER PRIMARY KEY, player_id TEXT, detail TEXT, game_mode TEXT, played_at INTEGER);');
$db->exec(<<<'SQL'
INSERT INTO fourbag16_accounts VALUES('a','Reed'),('b','Jones');
 INSERT INTO fourbag16_players VALUES('a','one','Anne','left',0,'{"games":3}',1),('b','two','Lee','right',1,'{"games":1}',2);
 INSERT INTO fourbag16_results VALUES(1,'one','{"score":2}','ten',900),(2,'one','{"score":4}','ten',1100),
 (3,'two','{"score":0}','astro',1400),(4,'one',NULL,NULL,NULL);
SQL);
$store=new CourtStore($db,'test');
$list=iterator_to_array($store->deskRoster23());
if(count($list)!==2||$list[0][1]['stats']['games']!==3||!$list[1][1]['archived'])throw new RuntimeException('Roster');
$p=(object)['filter'=>'','query'=>'','account'=>'','player'=>''];
[$count,$first]=$store->deskResults23($p,2,0);
[$n,$next]=$store->deskResults23($p,2,2);
if($count!==3||$n!==3||count($first)!==2||count($next)!==1||$first[0][0]!=='two'||$first[1][1]['score']!==4)throw new RuntimeException('Paging');
$p->query='rEeD';$p->account='a';$p->player='one';$p->filter='ten';
if($store->deskResults23($p,2,0)[0]!==2)throw new RuntimeException('Filter');
$p->query='%';
if($store->deskResults23($p,2,0)[0]!==0)throw new RuntimeException('Literal search');
echo "PASS dashboard SQL reads via SQLite compatibility fixture, distinct owners, archived flags, literal searches, paging, missing details and mode filters.\n";
