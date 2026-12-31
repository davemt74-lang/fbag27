<?php
// php tests/stats222.php /path/to/installation
declare(strict_types=1);
define('FOURBAG_ACCOUNT_REQUEST', true);
require ($argv[1] ?? '.').'/phone.php';
function expect222($v,string $which): void {
    if(!$v) {fwrite(STDERR,"Failed $which\n");exit(1);}
}
function with222(object $o,array $a): object {
    return (object)array_merge((array)$o, $a);
}
$metrics=(object)['energy'=>68,'joules'=>2.11882,'wristRate'=>385.1,'timing'=>-32,
    'band'=>'drive','arm'=>2.4,'momentum'=>59,'efficiency'=>84];
$preview=with222($metrics,['practice'=>false,'stamp'=>1212,'phase'=>'Drive']);
$turn=(object)['player'=>1,'target'=>2,'ordinal'=>33,'nonce'=>'abc','score'=>0,'bag'=>1,'ready'=>true];
$r=(object)['player'=>1,'id'=>str_repeat('a',24),'phase'=>'accepted','bag'=>1,'zone'=>null,'score'=>null,'feedback'=>null];
expect222(validReceipt22($r,1)&&validTurn($turn,2),'legacy');
$r->launch222=$metrics;$turn->preview222=$preview;
expect222(validReceipt22($r,1)&&validTurn($turn,2),'live and accepted');
expect222(!validReceipt22($r,0),'wrong seat');
expect222(!validTurn(with222($turn,['ready'=>false,'nonce'=>'']),2),'retired');
expect222(!validTurn(with222($turn,['cal'=>1]),2),'calibration');
expect222(!validReceipt22(with222($r,['phase'=>'canceled']),1),'undone throw');
$bad=['wristRate'=>2001,'energy'=>-1,'joules'=>-0.01,'timing'=>221,'arm'=>13,
    'momentum'=>101,'efficiency'=>'42','band'=>'outside','sensor'=>null];
foreach ($bad as $k=>$v) {
    expect222(!validReceipt22(with222($r,['launch222'=>with222($metrics,[$k=>$v])]),1),$k);
    expect222(!validTurn(with222($turn,['preview222'=>with222($preview,[$k=>$v])]),2),$k);
}
foreach (['practice'=>1,'phase'=>'Unknown','stamp'=>-3] as $k=>$v)
    expect222(!validTurn(with222($turn,['preview222'=>with222($preview,[$k=>$v])]),2),$k);
$r->phase='settled';$r->zone=2;$r->score=4;
$r->feedback=(object)['energy'=>68,'speed'=>14.1,'wrist'=>0,'spin'=>20,'loft'=>30,'cue'=>'Good line','drop'=>false];
expect222(validReceipt22($r,1),'settled');
$r->launch222=(object)array_fill_keys(array_keys((array)$metrics),null);
expect222(validReceipt22($r,1),'missing data');
echo "PASS private PHP launch and preview validation, legacy and missing data, malformed metrics, phases, retired turn and wrong seat.\n";
