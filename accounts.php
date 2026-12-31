<?php
// Fourbag account storage is separate from the transient spectator and phone rooms.
// One site per private directory. Back it up with the site, outside the web root.
declare(strict_types=1);
define('FOURBAG_INTERNAL',true);
require_once __DIR__.'/mysql.php';
@ini_set('display_errors', '0');
umask(0077);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: no-referrer');
header_remove('Access-Control-Allow-Origin');

const MAX_BYTES = 32768;
const IDLE = 43200;
const RESET_TTL = 900;
const STORAGE_ERROR = 'Account storage unavailable. Set FOURBAG_ACCOUNT_DIR to a writable private folder outside the website with permissions 0700.';
const JSON_OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

function send(array $data, int $status = 200): never {
    $json = json_encode($data, JSON_OPTIONS);
    http_response_code($status);
    echo $json;
    exit;
}
function fail(int $status, string $error): never { send(['error'=>$error], $status); }
function need(bool $test, string $msg='Check the supplied fields.'): void {
    if (!$test) fail(400, $msg);
}
function shape(object $v, array $keys): bool {
    $fields = get_object_vars($v);
    return count($fields) === count($keys) && !array_diff($keys, array_keys($fields));
}
function requireAccountTransport(): bool {
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $origin = strtolower((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    if (!in_array($site, ['', 'none', 'same-origin'], true)) fail(403, 'Use the Fourbag site to access your account.');
    $tls = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    // Keep cookies Secure when a browser reports same-origin HTTPS behind a TLS terminator.
    if ($site === 'same-origin' && $origin === 'https://' . $host) $tls = true;
    $local = preg_match('/^(?:127\.0\.0\.1|localhost|\[::1\])(?::\d{1,5})?$/D', $host)
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true);
    if (!$tls && !$local) fail(403, 'Open this site over HTTPS to use accounts.');
    if ($origin !== '' && $origin !== ($tls ? 'https://' : 'http://') . $host)
        fail(403, 'Use the Fourbag site to access your account.');
    return $tls;
}
function request(): array {
    $tls = requireAccountTransport();
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        fail(405, 'Use POST.');
    }
    need(($_SERVER['QUERY_STRING'] ?? '') === '', 'Use the request body only.');
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json')
        fail(415, 'Send JSON.');
    $maxArt21=1280000;
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $maxArt21) fail(413, 'Request is too large.');
    $raw = file_get_contents('php://input', false, null, 0, $maxArt21 + 1);
    if ($raw === false || strlen($raw) > $maxArt21) fail(413, 'Request is too large.');
    $p = json_decode($raw, false, 12);
    if(strlen($raw)>MAX_BYTES&&($p->op??null)!=='bagMake')fail(413,'Request is too large.');
    $ops = [
        'status'=>[],
        'bagList'=>[], 'bagImage'=>['id'], 'bagMake'=>['requestId','name','prompt','reference'],
        'bagEquip'=>['player','id'], 'bagSettings'=>[], 'bagKey'=>['apiKey'],
        'bagGrant'=>['id','count','requestId'],
        'register'=>['username','password'], 'login'=>['username','password'], 'logout'=>[],
        'password'=>['current','password'], 'recover'=>['username','code','password'],
        'adminDesk23'=>['section','query','filter','account','player','page'],
        'adminList'=>[], 'registration'=>['enabled'], 'suspend'=>['id','suspended'],
        'resetPassword'=>['id'], 'profiles'=>[],
        'storageInfo'=>[], 'storageTest'=>['host','database','dbUser','dbPass'],
        'storageEnable'=>['host','database','dbUser','dbPass','ticket','ownerPassword'],
        'joinSeat'=>['room','key','id'], 'venues'=>[],
        'saveCourt'=>['version','venueId','id','venueName','name','feet','angle','theme'],
        'removeCourt'=>['version','venueId','id'],
        'setStaff'=>['version','venueId','id','username','enabled'],
        'saveProfile'=>['id','version','name','sex','hand','cal'], 'archiveProfile'=>['id','version'],
        'courtPulse'=>['run','court','summary','done'], 'courtList'=>[], 'courtAction'=>['id','version','action'],
        'saveResult'=>['id','match','mode','outcome','score','bags','hits','bonus','spares','strikes']
    ];
    if (($p->op??null)==='adminBuild23') {
        $ops['adminBuild23']=match($p->action??null){
            'list'=>['action'],
            'read'=>property_exists($p,'version')?['action','id','version']:['action','id'],
            'save'=>['action','id','version','name','config',...(property_exists($p,'total')?['total']:[])],
            default=>['action']
        };
    }
    if (is_object($p) && property_exists($p,'technique')) $ops['saveProfile'][]='technique';
    if (is_object($p) && property_exists($p,'kit')) $ops['saveProfile'][]='kit';
    if (is_object($p) && property_exists($p,'brand')) $ops['saveCourt'][]='brand';
    if (is_object($p) && property_exists($p,'body')) $ops['saveProfile'][]='body';
    if (is_object($p) && property_exists($p,'place')) $ops['saveResult'][]='place';
    need(is_object($p) && is_string($p->op ?? null) && isset($ops[$p->op])
        && shape($p, ['op', ...$ops[$p->op]]), 'Unexpected account request.');
    return [$p,$tls];
}
function privateFolder(): string {
    $doc = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $web = $doc !== '' ? @realpath($doc) : false;
    if (!$web) fail(503, STORAGE_ERROR);
    $public = [$web, __DIR__];
    if (!empty($_SERVER['CONTEXT_DOCUMENT_ROOT'])) {
        $root = @realpath($_SERVER['CONTEXT_DOCUMENT_ROOT']);
        if ($root) $public[] = $root;
    }
    $config = function_exists('getenv') ? getenv('FOURBAG_ACCOUNT_DIR') : false;
    if ($config === false) $config = $_SERVER['FOURBAG_ACCOUNT_DIR'] ?? $_ENV['FOURBAG_ACCOUNT_DIR'] ?? null;
    $publicTree = '~/(?:public_html|htdocs|httpdocs|wwwroot|www)(?:/|$)~i';
    if ($config === null) {
        $base = dirname($web);
        while (preg_match($publicTree, $base) && $base !== dirname($base)) $base = dirname($base);
        $config = $base . '/.fourbag-private';
    }
    if (!is_string($config) || !str_starts_with($config,'/')) fail(503, STORAGE_ERROR);
    $config = rtrim($config, '/');
    if (in_array(basename($config), ['', '.', '..'], true) || is_link($config)) fail(503, STORAGE_ERROR);
    $parent = @realpath(dirname($config));
    if (!$parent) fail(503, STORAGE_ERROR);
    $dir = rtrim($parent, '/') . '/' . basename($config);
    if (preg_match($publicTree, $dir)) fail(503, STORAGE_ERROR);
    foreach ($public as $root) {
        $root = rtrim($root,'/') . '/';
        if (str_starts_with($dir . '/', $root) || str_starts_with($root, $dir . '/')) fail(503, STORAGE_ERROR);
    }
    checkDir($dir);
    checkDir($dir . '/sessions');
    return $dir;
}
function checkDir(string $dir): void {
    if (!is_dir($dir)) @mkdir($dir, 0700);
    clearstatcache(true, $dir);
    $mode = @fileperms($dir);
    if (!is_dir($dir) || is_link($dir) || $mode === false || ($mode & 0077) ||
        (function_exists('posix_geteuid') && @fileowner($dir) !== posix_geteuid()) ||
        !is_readable($dir) || !is_writable($dir)) fail(503, STORAGE_ERROR);
}
function writeFileAtomic(string $file, string $bytes): void {
    if (is_link($file)) fail(503, STORAGE_ERROR);
    $tmp = dirname($file) . '/.new-' . bin2hex(random_bytes(12));
    $stream = @fopen($tmp, 'xb');
    if (!$stream) fail(503, STORAGE_ERROR);
    $ok = @fwrite($stream, $bytes) === strlen($bytes) && @fflush($stream)
        && (!function_exists('fsync') || @fsync($stream));
    fclose($stream);
    if (!$ok || !@rename($tmp, $file)) {
        @unlink($tmp);
        fail(503, 'Could not save account data. Retry when storage is available.');
    }
}
function readJson(string $file, array $initial): array {
    if (CourtStore::$active && CourtStore::routes(basename($file)))return CourtStore::$active->read(basename($file),$initial);
    return readDiskJson($file,$initial);
}
function readDiskJson(string $file, array $initial): array {
    if (is_link($file)) fail(503, STORAGE_ERROR);
    if (!file_exists($file)) return $initial;
    $data = @file_get_contents($file);
    if ($data === false) fail(503, STORAGE_ERROR);
    $v = json_decode($data, true, 20, JSON_THROW_ON_ERROR);
    if (!is_array($v)) fail(503, STORAGE_ERROR);
    return $v;
}
function writeJson(string $file, array $v): void {
    if (CourtStore::$active && CourtStore::routes(basename($file)))CourtStore::$active->write(basename($file),$v);
    else writeFileAtomic($file, json_encode($v, JSON_OPTIONS));
}
function lockStore($lock): void {
    if (!$lock || !flock($lock, LOCK_EX)) fail(503, STORAGE_ERROR);
    clearstatcache();
}
function indexData(string $dir): array {
    CourtStore::open($dir);
    $file = $dir . '/accounts.json';
    $db = readJson($file, []);
    // A missing index on an initialized site is a restore issue, never fresh setup.
    if (!$db) {
        if (file_exists($file) || file_exists($dir . '/installed')) fail(503, STORAGE_ERROR);
        return ['users'=>[], 'registration'=>false];
    }
    if (empty($db['users']) || !is_array($db['users']) || !is_bool($db['registration'] ?? null))
        fail(503, STORAGE_ERROR);
    if (($db['site'] ?? '') !== hash('sha256', __DIR__))
        fail(503, 'Account storage belongs to a different installation. Set a separate FOURBAG_ACCOUNT_DIR.');
    return $db;
}
function startAccountSession(string $dir, bool $tls): void {
    if (session_status() !== PHP_SESSION_NONE) fail(503, 'Disable PHP session auto-start for the account endpoint.');
    $suffix = substr(hash('sha256', __DIR__), 0, 12);
    session_name(($tls ? '__Host-' : '') . 'Fourbag' . $suffix);
    if (!session_start([
        'save_handler'=>'files','save_path'=>$dir . '/sessions','use_strict_mode'=>1,
        'use_cookies'=>1,'use_only_cookies'=>1,'use_trans_sid'=>0,'cookie_secure'=>(int)$tls,
        'cookie_httponly'=>1,'cookie_samesite'=>'Strict','cookie_lifetime'=>0,'cookie_path'=>'/',
        'cookie_domain'=>'','gc_maxlifetime'=>IDLE,'gc_probability'=>1,'gc_divisor'=>200,'cache_limiter'=>''
    ])) fail(503, 'Could not open the account session. Check private storage.');
    $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
}
function rotateSession(?array $account = null): void {
    $_SESSION = [];
    if (!session_regenerate_id(true)) fail(503, 'Please reload to restart your session.');
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
    if ($account) {
        $_SESSION['user'] = $account['id'];
        $_SESSION['epoch'] = $account['epoch'];
        $_SESSION['seen'] = time();
    }
}
function publicUser(?array $account): ?array {
    if (!$account) return null;
    return ['id'=>$account['id'],'username'=>$account['username'],'admin'=>$account['admin']];
}
function response(array $db, ?array $user, array $extra=[]): never {
    CourtStore::$active?->commit();
    $csrf = $_SESSION['csrf'];
    if (!session_write_close()) fail(503,'Could not save the account session.');
    send(['ok'=>true,'csrf'=>$csrf,'setup'=>!$db['users'],'registration'=>$db['registration'],'user'=>publicUser($user)] + $extra);
}
// Fixed windows use a private index, not request-derived filenames. Reserve
// attempts before the expensive password operation, outside the main write.
function throttle(string $dir, string $kind, int $limit, int $window, ?string $key=null): void {
    $file = $dir . '/limits.json';
    $now = time();
    $entries = readJson($file, []);
    $id = hash('sha256', $kind . '|' . ($key ?? ($_SERVER['REMOTE_ADDR'] ?? 'local')));
    foreach ($entries as $k=>$rate) if ($rate[0] <= $now) unset($entries[$k]);
    $entries[$id] ??= [$now + $window,0];
    if ($entries[$id][1] >= $limit || count($entries) > 10000) {
        header('Retry-After: '.max(1, $entries[$id][0]-$now));
        fail(429, 'Too many attempts. Wait a few minutes before trying again.');
    }
    ++$entries[$id][1];
    writeJson($file,$entries);
}
function username(mixed $value): string {
    need(is_string($value) && preg_match('/^[A-Za-z0-9_.-]{3,32}$/D',$value) === 1,
        'Use 3–32 letters, numbers, dots, underscores or hyphens.');
    return $value;
}
function validPassword(mixed $v): void {
    need(is_string($v) && strlen($v) <= 72 && preg_match('/^.{12,}$/usD',$v) === 1
        && !str_contains($v,chr(0)) && trim($v) !== '',
        'Use a password with at least 12 characters and at most 72 bytes.');
}
function hashPassword(string $value): string {
    if (defined('PASSWORD_ARGON2ID')) return password_hash($value, PASSWORD_ARGON2ID, ['memory_cost'=>32768,'time_cost'=>3,'threads'=>1]);
    return password_hash($value, PASSWORD_BCRYPT, ['cost'=>12]);
}
function findUser(array $db,string $name): ?array {
    foreach ($db['users'] as $account) if (strcasecmp($account['username'],$name) === 0) return $account;
    return null;
}
function requireRevision(array $db, array $original): array {
    $current = $db['users'][$original['id']] ?? null;
    if (!$current || $current['epoch'] !== $original['epoch'] || $current['suspended'])
        fail(401, 'Account changed. Please sign in again.');
    return $current;
}
function checkCalibration(mixed $cal): array {
    need(is_object($cal), 'Invalid calibration set.');
    $sets = get_object_vars($cal);
    foreach ($sets as $key=>$samples) {
        need(is_string($key) && preg_match('/^(left|right):(motion|touch|camera)$/D',$key,$parts) === 1
            && is_array($samples) && in_array(count($samples),[3,6],true), 'Finish the three or six swings before saving.');
        $bounds = [
            'mph'=>[0.01,100], 'joules'=>[0,250], 'power'=>[80,120], 'loft'=>[20,60],
            'x'=>[-15,15], 'y'=>[-21,9], 'speed'=>[0.0001,1000], 'lateral'=>[-100,100]
        ];
        foreach ($samples as $i=>$s) {
            $ranges=$bounds;
            if (is_object($s) && $parts[2]!=='touch') {
                foreach (['stance','stride','bend','turn','plant18','elbow18','shoulder18','balance18','rest19','arc19','reach19','foot19','side19'] as $metric)
                    if (property_exists($s,$metric)) $ranges[$metric]=[0,1];
            }
            if (is_object($s) && property_exists($s,'strokeMs') && $parts[2]==='motion') {
                foreach (['accel19','flex19','sweep19'] as $metric)
                    if (property_exists($s,$metric)) $ranges[$metric]=[0,1];
                if($i===0&&(property_exists($s,'gentle21')||property_exists($s,'normal21')||property_exists($s,'firm21'))){
                    $ranges+=['gentle21'=>[0.12,12],'normal21'=>[0.55,12],'firm21'=>[0.12,12]];
                }
                $ranges+=['strokeMs'=>[0,1600], 'peakBack'=>[0,1], 'timingMs'=>[-220,220],
                     'wrist'=>[-1200,1200], 'pitchAt'=>[-180,180], 'drive'=>[-6,6]];
            }
            need(is_object($s) && shape($s,['hand','kind',...array_keys($ranges)])
                && $s->hand === $parts[1] && $s->kind === $parts[2], 'Check the hand and input for each swing.');
            foreach ($ranges as $k=>[$lo,$hi]) {
                $v = $s->$k;
                need((is_int($v) || is_float($v)) && is_finite($v) && $v >= $lo && $v <= $hi, 'Invalid swing measurement.');
            }
            if(isset($ranges['normal21']))need($s->gentle21 <= 0.88*$s->normal21 && $s->firm21 >= 1.12*$s->normal21,'Repeat gentle, normal and firm throws with distinct speeds.');
        }
    }
    return $sets;
}
function freshStats(): array {
    return array_fill_keys(['games','wins','ties','points','bags','hits','bonus','spares','strikes','bestTen','bestHigh','solo'], 0);
}
function publicProfile(array $profile): array {
    unset($profile['recorded'], $profile['archived']);
    $profile['cal'] = (object)$profile['cal'];
    return $profile;
}
function visibleProfiles(array $profiles): array {
    return array_values(array_filter($profiles, fn($p)=>!$p['archived']));
}
function savePlayer(array &$profiles, object $p): array {
    need(is_string($p->id) && is_int($p->version));
    $new = $p->id === '';
    if ($new) {
        need($p->version === 0);
        if (count(visibleProfiles($profiles)) >= 32) fail(409, 'Archive a profile before creating another.');
        $id = bin2hex(random_bytes(16));
        $player = ['id'=>$id,'version'=>0,'archived'=>false,'stats'=>freshStats(),'recorded'=>[],'history'=>[]];
    } else {
        $id = $p->id;
        $player = ownedProfile($profiles, $id);
        if ($p->version !== $player['version']) fail(409, 'This profile changed. Refresh your profiles before saving.');
    }
    need(is_string($p->name) && trim($p->name) !== '' && preg_match('/^[^\p{Cc}\p{Cf}]{1,16}$/uD',trim($p->name)) === 1, 'Use a player name of 1–16 characters.');
    need(in_array($p->sex,['male','female'],true) && in_array($p->hand,['left','right'],true));
    $player['name'] = trim($p->name);
    if (property_exists($p,'body')) {
        need(is_object($p->body)&&shape($p->body,['height','span']),'Check player dimensions.');
        foreach (['height'=>[42,90],'span'=>[38,100]] as $k=>[$lo,$hi]) {
            $v=$p->body->$k;
            need($v===null||((is_int($v)||is_float($v))&&is_finite($v)&&$v>=$lo&&$v<=$hi),'Check height and arm span in inches.');
        }
        $player['body']=(array)$p->body;
    }
    $player['sex'] = $p->sex;
    $player['hand'] = $p->hand;
    if (property_exists($p,'technique')) {
        need(in_array($p->technique,['auto','standing','stepping','pendulum','compact'],true),'Choose a throwing style.');
        $player['technique']=$p->technique;
    }
    if (property_exists($p,'kit')) {
        $kit = $p->kit;
        need(is_object($kit) && shape($kit,['build','wear','color'])
            && in_array($kit->wear,['mesh','jersey','track'],true)
            && in_array($kit->build,['regular','lean','broad'],true)
            && in_array($kit->color,['auto','aqua','sky','lime','gold','coral','orchid'],true),'Choose a valid character style.');
        $player['kit'] = (array)$kit;
    }
    $player['cal'] = checkCalibration($p->cal);
    $player['version']++;
    $profiles[$id] = $player;
    return publicProfile($player);
}
function ownedProfile(array $profiles, mixed $id): array {
    if (!is_string($id) || !isset($profiles[$id]) || $profiles[$id]['archived'])
        fail(404, 'This player profile is unavailable.');
    return $profiles[$id];
}
function addResult(array &$profiles, object $p): bool {
    $player = ownedProfile($profiles, $p->id);
    need(is_string($p->match) && preg_match('/^[0-9a-f]{32}$/D',$p->match) === 1);
    need(in_array($p->mode,['ten','high','astro'],true) && in_array($p->outcome,['win','loss','tie','solo'],true));
    foreach (['score','bags','hits','bonus','spares','strikes'] as $k)
        need(is_int($p->$k) && $p->$k >= 0 && $p->$k <= 1000000);
    need($p->hits <= $p->bags && $p->bonus <= $p->hits && $p->strikes + $p->spares <= 10);
    if (property_exists($p,'place')) $p->place=venueName($p->place,68);
    if (isset($player['recorded'][$p->match])) return false;
    $stats = &$player['stats'];
    ++$stats['games'];
    if ($p->outcome === 'win') ++$stats['wins'];
    if ($p->outcome === 'tie') ++$stats['ties'];
    if ($p->outcome === 'solo') ++$stats['solo'];
    $stats['points'] += $p->score;
    foreach (['bags','hits','bonus','spares','strikes'] as $k) $stats[$k] += $p->$k;
    if ($p->mode === 'ten') $stats['bestTen'] = max($stats['bestTen'], $p->score);
    if ($p->mode === 'high') $stats['bestHigh'] = max($stats['bestHigh'], $p->score);
    $row = get_object_vars($p);
    unset($row['op']);
    $row['at'] = time();
    array_unshift($player['history'], $row);
    $player['history'] = array_slice($player['history'], 0, 20);
    // The request ledger survives history trimming, undo, reload and retry.
    $player['recorded'][$p->match] = true;
    $profiles[$p->id] = $player;
    return true;
}
function recoveryProof(array $user, string $dir, string $code): ?string {
    $hash = hash('sha256', trim($code));
    if ($user['admin']) {
        $path = $dir . '/owner-recovery.txt';
        if (!is_file($path) || is_link($path) || @filesize($path) > 256) return null;
        $stamp = @filemtime($path);
        if (!$stamp || $stamp > time() || $stamp + RESET_TTL <= time()) return null;
        $entry = trim((string)@file_get_contents($path));
        if (!preg_match('/^[!-~]{32,128}$/D',$entry) || !hash_equals($entry,trim($code))
            || hash_equals($user['usedRecovery'] ?? '',$hash)) return null;
    } elseif (($user['recoveryUntil'] ?? 0) <= time() || !hash_equals($user['recovery'] ?? '',$hash)) {
        return null;
    }
    return $hash;
}
function newAccount(object $p, string $dir, $lock, array $db): never {
    // Only install.php can create an administrator. A registration is
    // always a regular account, even during an incomplete installation.
    if (!$db['users'] || !$db['registration']) fail(403,'Registration is currently closed.');
    $name = username($p->username);
    validPassword($p->password);
    throttle($dir,'register',12,600);
    if (findUser($db,$name)) fail(409,'Choose a different username.');
    flock($lock,LOCK_UN);
    $hash = hashPassword($p->password);
    lockStore($lock);
    $db = indexData($dir);
    if (!$db['users'] || !$db['registration']) fail(403,'Registration is currently closed.');
    if (findUser($db,$name)) fail(409,'Choose a different username.');
    $id = bin2hex(random_bytes(16));
    $user = ['id'=>$id, 'username'=>$name, 'admin'=>false, 'suspended'=>false,
        'created'=>time(), 'lastLogin'=>time(), 'epoch'=>1, 'password'=>$hash];
    $db['users'][$id] = $user;
    writeJson($dir.'/accounts.json',$db);
    rotateSession($user);
    response($db,$user);
}
function loginAccount(object $p, string $dir, $lock, array $db): never {
    $name = username($p->username);
    need(is_string($p->password) && strlen($p->password) <= 72 && !str_contains($p->password,chr(0)));
    throttle($dir, 'login', 24, 300);
    throttle($dir, 'account-login', 16, 300, strtolower($name));
    $old = findUser($db, $name);
    flock($lock,LOCK_UN);
    if ($old) $ok = password_verify($p->password, $old['password']);
    else { hashPassword('unavailable-account'); $ok = false; }
    if (!$ok || $old['suspended']) fail(401,'Check your username and password or contact the administrator.');
    lockStore($lock);
    $db = indexData($dir);
    $user = requireRevision($db,$old);
    $user['lastLogin'] = time();
    $db['users'][$user['id']] = $user;
    writeJson($dir.'/accounts.json', $db);
    rotateSession($user);
    response($db,$user);
}
function changePassword(object $p, string $dir, $lock, array $db, ?array $sessionUser): never {
    $recover = $p->op === 'recover';
    if (!$recover && !$sessionUser) fail(401, 'Please sign in again.');
    validPassword($p->password);
    throttle($dir, $recover?'recover':'password', 10, 600);
    if ($recover) {
        need(is_string($p->code));
        $old = findUser($db,username($p->username));
        if (!$old || $old['suspended'] || !recoveryProof($old,$dir,$p->code))
            fail(400, 'Check the username and recovery code. Codes expire after 15 minutes.');
    } else {
        $old = $sessionUser;
        need(is_string($p->current) && strlen($p->current) <= 72 && !str_contains($p->current,chr(0)));
    }
    flock($lock,LOCK_UN);
    if (!$recover && !password_verify($p->current, $old['password'])) fail(403,'Check your current password.');
    $hash = hashPassword($p->password);
    lockStore($lock);
    $db = indexData($dir);
    $user = requireRevision($db,$old);
    if ($recover) {
        $proof = recoveryProof($user,$dir,$p->code);
        if (!$proof) fail(400,'The recovery code expired. Request a new code.');
        if ($user['admin']) $user['usedRecovery'] = $proof;
    }
    unset($user['recovery'],$user['recoveryUntil']);
    $user['password'] = $hash;
    $user['epoch']++;
    $db['users'][$user['id']] = $user;
    writeJson($dir.'/accounts.json',$db);
    if ($recover && $user['admin']) @unlink($dir.'/owner-recovery.txt');
    $next = $recover ? null : $user;
    rotateSession($next);
    response($db,$next);
}
function rosterPath(string $dir, array $user): string {
    $id = $user['id'];
    if (!is_string($id) || !preg_match('/^[0-9a-f]{32}$/D',$id)) fail(503, STORAGE_ERROR);
    return $dir . '/players-' . $id . '.json';
}
// Fourbag admin. The normal session, request shape and CSRF rules also apply.
function deskFiles23(string $dir,array $users):Generator {
    foreach($users as $u)foreach(readDiskJson(rosterPath($dir,$u),[]) as $profile)yield [$u['id'],$profile];
}
function adminDesk23(object $p,string $dir,array $db,array $user):never {
    if(!$user['admin'])fail(403,'Administrator access required.');
    $allowed=['home'=>[''],'accounts'=>['','active','suspended','admin'],
        'players'=>['','left','right','archived'],'results'=>['','ten','astro','high']];
    need(is_string($p->section)&&isset($allowed[$p->section])&&in_array($p->filter,$allowed[$p->section],true));
    need(is_int($p->page)&&$p->page>=0&&$p->page<=1000000);
    need(is_string($p->query)&&preg_match('/^[^\p{C}]{0,64}$/uD',$p->query)===1);
    foreach([$p->account,$p->player] as $id)need(is_string($id)&&($id===''||preg_match('/^[a-f0-9]{32}$/D',$id)===1));
    if($p->account!==''&&!isset($db['users'][$p->account]))fail(404,'Account unavailable.');
    $p->query=trim($p->query);
    $match=static fn(string $v)=>$p->query===''||stripos($v,$p->query)!==false;
    $limit=$p->section==='home'?7:12;
    $offset=$p->page*$limit;
    $users=[];$players=[];$games=[];$matched=[];$suspended=0;$archived=0;$bags=0;$hits=0;$results=0;
    foreach($db['users'] as $u){
        $users[$u['id']]=publicUser($u)+['created'=>$u['created']??null,'lastLogin'=>$u['lastLogin']??null,
            'suspended'=>(bool)$u['suspended'],'profiles'=>0,'results'=>0];
        if($u['suspended'])++$suspended;
    }
    $reading=in_array($p->section,['home','results'],true);
    $mysql=CourtStore::$active;
    $roster=$mysql?$mysql->deskRoster23():deskFiles23($dir,$users);
    foreach($roster as [$uid,$r]){
        if(!isset($users[$uid]))continue;
        $t=array_map('intval',array_intersect_key($r['stats']??[],freshStats()))+freshStats();
        $pid=$r['id'];
        $players[$pid]=['id'=>$pid,'account'=>$uid,'username'=>$users[$uid]['username'],
            'name'=>$r['name'],'hand'=>$r['hand'],'archived'=>(bool)$r['archived'],'stats'=>$t];
        if($r['archived'])++$archived;
        else ++$users[$uid]['profiles'];
        $results+=$t['games'];$users[$uid]['results']+=$t['games'];
        $bags+=$t['bags'];$hits+=$t['hits'];
        if(($p->account!==''&&$uid!==$p->account)||($p->player!==''&&$pid!==$p->player)
            ||!$match($users[$uid]['username'].' '.$r['name']))continue;
        if($p->section==='players'&&($p->filter===''||$p->filter===$r['hand']||($p->filter==='archived'&&$r['archived'])))
            $matched[]=$players[$pid];
        if(!$mysql&&$reading){
            foreach($r['history']??[] as $row)if($p->filter===''||$p->filter===$row['mode'])$games[]=[$pid,$row];
        }
    }
    if($p->player!==''&&(!isset($players[$p->player])||($p->account!==''&&$players[$p->player]['account']!==$p->account)))
        fail(404,'Player unavailable.');
    $totals=['accounts'=>count($users),'suspended'=>$suspended,'players'=>count($players)-$archived,
             'archived'=>$archived,'results'=>$results,'bags'=>$bags,'hits'=>$hits];
    if($reading){
        if($mysql)[$count,$games]=$mysql->deskResults23($p,$limit,$offset);
        else {
            $count=count($games);
            usort($games,static fn($a,$b)=>$b[1]['at']<=>$a[1]['at'] ?: strcmp($a[0],$b[0]) ?: strcmp($a[1]['match'],$b[1]['match']));
            $games=array_slice($games,$offset,$limit);
        }
        foreach($games as [$pid,$row]){
            if(!isset($players[$pid]))continue;
            $matched[]=array_intersect_key($players[$pid],array_flip(['name','id','account','username','archived']))+
                array_intersect_key($row,array_flip(['at','mode','outcome','score','bags','hits','bonus','spares','strikes']));
        }
    }else{
        if($p->section==='accounts'){
            foreach($users as $u)if($match($u['username'])&&match($p->filter){
                'active'=>!$u['suspended'],'suspended'=>$u['suspended'],'admin'=>$u['admin'],default=>true})$matched[]=$u;
            usort($matched,static fn($a,$b)=>$b['lastLogin']<=>$a['lastLogin'] ?: strcasecmp($a['username'],$b['username']));
        }else usort($matched,static fn($a,$b)=>$b['stats']['games']<=>$a['stats']['games'] ?: strcasecmp($a['name'],$b['name']) ?: strcmp($a['id'],$b['id']));
        $count=count($matched);$matched=array_slice($matched,$offset,$limit);
    }
    response($db,$user,['totals'=>$totals,'items'=>$matched,'count'=>$count,'pageSize'=>$limit,'page'=>$p->page,
      'engine'=>$mysql?'MySQL':'Files','account'=>$users[$p->account]??null,'player'=>$players[$p->player]??null]);
}

// Single-unit estimates are private admin documents, independent of the player
// database. Keep the builds subdirectory in every private-storage backup.
function buildValue23(mixed $v,int $limit):bool {
    return (is_int($v)||is_float($v))&&is_finite($v)&&$v>=0&&$v<=$limit;
}
function buildConfig23(mixed $c):void {
    $fields=['host','display','shelf','prices','qty','laborHours','rate','tax','freight','reserve','notes','catalog'];
    if(is_object($c)&&property_exists($c,'extras'))$fields[]='extras';
    need(is_object($c)&&shape($c,$fields),'Check the build configuration fields.');
    need(in_array($c->host,['pi','pc'],true)&&in_array($c->display,['ir','touch'],true)
        &&in_array($c->shelf,['square','level'],true),'Check the computer, display and shelf selection.');
    foreach(['laborHours'=>10000,'rate'=>100000,'tax'=>100,'freight'=>1000000,'reserve'=>100] as $k=>$limit){
        need(buildValue23($c->$k,$limit),'Check labor, shipping, tax and contingency amounts.');
    }
    need(is_string($c->notes)&&preg_match('/^[^\x00-\x08\x0b\x0c\x0e-\x1f\x7f]{0,2000}$/uD',$c->notes)===1,
        'Use up to 2,000 characters in build notes.');
    need(is_string($c->catalog)&&preg_match('/^[^\p{C}]{1,64}$/uD',$c->catalog)===1,'A parts catalog version is required.');
    foreach(['prices'=>1000000,'qty'=>10000] as $key=>$limit){
        $map=$c->$key;
        need(is_object($map)&&count(get_object_vars($map))<=200,'Use up to 200 catalog lines.');
        foreach($map as $part=>$amount){
            need(preg_match('/^[A-Za-z0-9_-]{1,32}$/D',(string)$part)===1&&
                !in_array($part,['__proto__','constructor','prototype'],true)&&buildValue23($amount,$limit),
                'Check each part ID, price and quantity.');
        }
    }
    if(property_exists($c,'extras')){
        need(is_array($c->extras)&&count($c->extras)<=20,'Use up to 20 custom lines.');
        foreach($c->extras as $line){
            need(is_object($line)&&shape($line,['name','qty','price'])&&is_string($line->name)
                &&preg_match('/^[^\p{C}]{1,120}$/uD',trim($line->name))===1
                &&buildValue23($line->qty,10000)&&buildValue23($line->price,1000000),
                'Check each custom part name, quantity and price.');
            $line->name=trim($line->name);
        }
    }
}
function adminBuild23(object $p,string $dir,array $db,array $user):never {
    // Called by administration() after login, CSRF, admin check and the
    // exclusive accounts.lock. Only the small index is needed when listing.
    if(!$user['admin'])fail(403,'Administrator access required.');
    $root=$dir.'/builds';
    checkDir($root);
    $index=$root.'/index.json';
    $rows=readDiskJson($index,[]);
    // Refuse malformed or misplaced files instead of returning unrelated private data.
    $columns=array_flip(['id','version','name','updated','total','host','display','shelf','catalog']);
    foreach($rows as $key=>$row){
        if(!is_array($row)||array_diff_key($row,$columns)||array_diff_key($columns,$row)
           ||$row['id']!==$key||!is_string($key)||preg_match('/^[a-f0-9]{32}$/D',$key)!==1
           ||!is_int($row['version'])||$row['version']<1||!is_int($row['updated'])
           ||!is_string($row['name'])||!is_string($row['catalog'])
           ||!in_array($row['host'],['pi','pc'],true)||!in_array($row['display'],['ir','touch'],true)
           ||!in_array($row['shelf'],['square','level'],true)
           ||($row['total']!==null&&!buildValue23($row['total'],10000000000000)))
            fail(503,'Check the private build index backup.');
    }
    if($p->action==='list'){
        $items=array_values($rows);
        // New writes go first, including edits within the same second.
        response($db,$user,['items'=>$items]);
    }
    need(in_array($p->action,['read','save'],true),'Choose a builder action.');
    $id=$p->id;
    $new=$p->action==='save'&&$id==='';
    need($new||(is_string($id)&&preg_match('/^[a-f0-9]{32}$/D',$id)===1),'Check the build ID.');
    if(!$new&&!isset($rows[$id]))fail(404,'Build unavailable.');
    $current=$new?0:$rows[$id]['version'];
    if($p->action==='read'){
        $version=property_exists($p,'version')?$p->version:$current;
        need(is_int($version)&&$version>=1,'Choose a saved revision.');
        if($version>$current)fail(404,'Build revision unavailable.');
        $path=$root.'/'.$id.'-'.$version.'.json';
        if(is_link($path)||!is_file($path))fail(503,'Build revision missing. Check the private backup.');
        // Preserve empty price/quantity objects without converting them to [].
        $saved=json_decode((string)@file_get_contents($path),false,12,JSON_THROW_ON_ERROR);
        if(!is_object($saved)||!shape($saved,['id','version','name','updated','total','config'])
            ||$saved->id!==$id||$saved->version!==$version||!is_string($saved->name)||!is_int($saved->updated)
            ||($saved->total!==null&&!buildValue23($saved->total,10000000000000)))
            fail(503,'Check the private build backup.');
        buildConfig23($saved->config);
        response($db,$user,['build'=>$saved]);
    }
    need(is_int($p->version)&&$p->version>=0,'Check the build revision.');
    if($p->version!==$current)fail(409,'A newer build revision exists. Reopen the latest version or save a separate copy.');
    need(is_string($p->name)&&preg_match('/^[^\p{C}]{1,80}$/uD',trim($p->name))===1,'Use a build name of 1 to 80 characters.');
    buildConfig23($p->config);
    // The displayed total is an estimate from the browser. It never grants a
    // license, approves a purchase or enters a payment or accounting record.
    $total=$p->total??null;
    need($total===null||buildValue23($total,10000000000000),'Check the estimated total.');
    if($new){
        do{$id=bin2hex(random_bytes(16));}while(isset($rows[$id])||file_exists($root.'/'.$id.'-1.json'));
    }
    $version=$current+1;
    $meta=['id'=>$id,'version'=>$version,'name'=>trim($p->name),'updated'=>time(),'total'=>$total];
    $saved=$meta+['config'=>$p->config];
    $rows=[$id=>$meta+array_intersect_key((array)$p->config,array_flip(['host','display','shelf','catalog']))]+$rows;
    // Publish the index last. A failed write leaves all previously published
    // revisions readable, and an uncommitted file cannot be read by version.
    writeFileAtomic($root.'/'.$id.'-'.$version.'.json',json_encode($saved,JSON_OPTIONS));
    writeFileAtomic($index,json_encode($rows,JSON_OPTIONS));
    response($db,$user,['build'=>$saved]);
}

function administration(object $p,string $dir,array $db,array $user): never {
    if (!$user['admin']) fail(403, 'Administrator access required.');
    $extra = [];
    if ($p->op === 'adminBuild23') adminBuild23($p,$dir,$db,$user);
    if ($p->op === 'adminDesk23') adminDesk23($p,$dir,$db,$user);
    if ($p->op === 'adminList') {
        $list = [];
        $aggregate=CourtStore::$active?->adminCounts();
        foreach ($db['users'] as $account) {
            $profiles = $aggregate===null ? readJson(rosterPath($dir, $account), []) : [];
            $matches = [];
            foreach ($profiles as $profile) $matches += $profile['recorded'];
            $list[] = publicUser($account) + ['suspended'=>$account['suspended'],
                'profiles'=>$aggregate[$account['id']]['profiles']??count(visibleProfiles($profiles)), 'games'=>$aggregate[$account['id']]['games']??count($matches),
                'created'=>$account['created'], 'lastLogin'=>$account['lastLogin']];
        }
        response($db,$user,['users'=>$list]);
    }
    if ($p->op === 'registration') {
        need(is_bool($p->enabled));
        $db['registration'] = $p->enabled;
    } else {
        need(is_string($p->id));
        $target = $db['users'][$p->id] ?? null;
        if (!$target) fail(404, 'Account unavailable.');
        if ($target['admin']) fail(403,'Use your account settings for the administrator account.');
        if ($p->op === 'suspend') {
            need(is_bool($p->suspended));
            if ($target['suspended'] !== $p->suspended) {
                $target['suspended'] = $p->suspended;
                ++$target['epoch'];
                unset($target['recovery'],$target['recoveryUntil']);
            }
        } elseif ($p->op === 'resetPassword') {
            if ($target['suspended']) fail(409, 'Reactivate the account before issuing a recovery code.');
            $extra['code'] = bin2hex(random_bytes(12));
            $target['recovery'] = hash('sha256',$extra['code']);
            $target['recoveryUntil'] = time() + RESET_TTL;
        } else fail(400, 'Unknown account request.');
        $db['users'][$p->id] = $target;
    }
    writeJson($dir.'/accounts.json',$db);
    response($db,$user,$extra);
}
// Acquiring the account store before the phone room is the only allowed
// nesting order. Keep the profile identity inside the server-side binding.
function joinSeat(string $roomDir, object $p, array $user, array $profile): array {
    need(isToken($p->room) && isToken($p->key), 'Invalid court invitation.');
    $lock = lockRelay($roomDir);
    [$file,$game] = readRoom($roomDir, $p->room, microtime(true));
    $i = inviteIndex($game, $p->key);
    if (in_array($profile['id'], $game->invite->reserved ?? [], true))
        fail(409, 'This profile is already playing on this court.');
    $binding = $game->bindings[$i];
    foreach ($game->bindings as $j=>$other) {
        if ($i !== $j && ($other->owner ?? null) === $user['id'] && $other->id === $profile['id'])
            fail(409, 'This profile has already joined another seat on this court.');
    }
    if ($binding) {
        if (($binding->owner ?? null) !== $user['id'] || $binding->id !== $profile['id'])
            fail(409, 'This seat is taken. Scan your own player code.');
        // Resume the same match and character even if settings were edited
        // on another court. Profile edits take effect in a new game.
        $binding->epoch = $user['epoch'];
    } else {
        $cal = array_filter($profile['cal'], fn($key)=>str_starts_with($key, $profile['hand'].':'), ARRAY_FILTER_USE_KEY);
        $display = (object)['guest'=>false, 'name'=>$profile['name'], 'sex'=>$profile['sex'],
            'hand'=>$profile['hand'], 'technique'=>$profile['technique']??'auto', 'kit'=>$profile['kit']??null, 'body'=>$profile['body']??null, 'tag'=>bin2hex(random_bytes(16)), 'cal'=>(object)$cal];
        $game->bindings[$i] = (object)['owner'=>$user['id'], 'epoch'=>$user['epoch'],
            'id'=>$profile['id'], 'public'=>$display];
    }
    return connectPlayer($file, $game, $i);
}

// Only this exact hand/input may change. Compare the calibration in use at
// join (or at the last successful save) with the current account copy, so
// another court cannot overwrite this set with a stale update. Preserve
// unrelated profile changes and keep the most recently used set last.
function commitSet(object $binding, array &$player, mixed $set, ?string $change20=null): bool {
    $hand = $binding->public->hand;
    need(is_array($set), 'Invalid calibration set.');
    $kind = $set[0]->kind ?? null;
    need(in_array($kind, ['motion','touch','camera'], true), 'Invalid calibration set.');
    $key = $hand.':'.$kind;
    checkCalibration((object)[$key=>$set]);
    $cal = $binding->public->cal;
    $current = $player['cal'][$key] ?? null;
    // Room JSON decodes objects, account JSON decodes associative arrays.
    $asArray = fn($samples) => $samples === null ? null : array_map(fn($s)=>(array)$s, $samples);
    $new = $asArray($set);
    $prior = $asArray($cal->$key ?? null);
    if ($current != $new && $current != $prior)
        fail(409, 'This calibration changed on another device. Rejoin a new court to try again.');
    // A delayed retry may follow a later successful set in the same room.
    // Keep bounded receipts without retaining an extra copy of every swing.
    $canonical = $new;
    foreach ($canonical as $i=>$sample) ksort($canonical[$i]);
    $hash = hash('sha256', json_encode($canonical, JSON_OPTIONS));
    // A previous calibration can legitimately be selected again after an
    // update. The same save retry still receives its original receipt.
    if ($change20!==null) $hash = 'set:'.$change20;
    $receipts = $binding->receipts ?? [];
    if (in_array($hash, $receipts, true)) return false;
    $binding->receipts = array_slice([...$receipts, $hash], -32);
    unset($cal->$key);
    $cal->$key = $set;
    if ($current == $new) return false;
    unset($player['cal'][$key]);
    $player['cal'][$key] = $new;
    ++$player['version'];
    return true;
}

function commitScore(object $binding, object $invite, array &$profiles, mixed $result): bool {
    if ($invite->mode === 'practice') fail(409, 'Practice does not count toward game stats.');
    need(hasFields($result, ['outcome','score','bags','hits','bonus','spares','strikes']), 'Invalid final score.');
    $row = (object)(['id'=>$binding->id, 'match'=>$invite->match, 'mode'=>$invite->mode] + (array)$result);
    if (isset($invite->place)) $row->place=$invite->place;
    $changed = addResult($profiles, $row);
    if (!$changed) {
        // A retry can arrive after the account file was saved and before
        // the room receipt was written. Only acknowledge the same result.
        $record = $binding->record ?? null;
        if (!$record) foreach ($profiles[$binding->id]['history'] as $saved) {
            if ($saved['match'] !== $invite->match) continue;
            unset($saved['at']);
            $record = (object)$saved;
            break;
        }
        if ($record != $row) fail(409, 'A different result has already been recorded.');
    }
    $binding->record = $row;
    $binding->result = ['outcome'=>$result->outcome, 'score'=>$result->score, 'bags'=>$result->bags, 'hits'=>$result->hits];
    return $changed;
}

// Host writes are narrowly scoped to a previously authorized seat. Never
// start an account session here, or read any browser's account cookies.
function commitSeat(string $roomDir, object $p): never {
    requireAccountTransport();
    $dir = privateFolder();
    $lock = @fopen($dir . '/accounts.lock','c+');
    lockStore($lock);
    $relayLock = lockRelay($roomDir);
    [$roomFile,$game] = readRoom($roomDir, $p->room, microtime(true), true);
    checkHost($game, $p);
    need(integer($p->player, 0, count($game->players)-1) && isToken($p->tag), 'Invalid court seat.');
    $binding = $game->bindings[$p->player] ?? null;
    if (!isset($binding->owner) || !hash_equals($binding->public->tag, $p->tag))
        fail(403, 'This seat is not linked.');
    CourtStore::$request=$p;CourtStore::$seatOwner=$binding->owner;
    $db = indexData($dir);
    $owner = $db['users'][$binding->owner] ?? null;
    if (!$owner || $owner['suspended'] || $owner['epoch'] !== $binding->epoch)
        fail(409, 'This player must sign in again before saving.');
    $file = rosterPath($dir, $owner);
    $profiles = readJson($file, []);
    ownedProfile($profiles, $binding->id);
    if($p->op==='bagSeat'){
        if(isset($game->ended))fail(404,'This court has ended.');
        require_once __DIR__.'/bag-art.php';
        BagArt21::seat($dir,$owner,$binding->id);
    }
    $changed = $p->op === 'commitResult'
        ? commitScore($binding, $game->invite, $profiles, $p->result)
        : commitSet($binding, $profiles[$binding->id], $p->set, $p->change20 ?? null);
    if ($changed) writeJson($file, $profiles);
    CourtStore::$active?->commit();
    writeState($roomFile, (array)$game);
    send(['ok'=>true]);
}

// The venue list is private to the signed-in organizer. Each match takes a
// snapshot of its selected court, so later edits cannot move a live throw.
function sameLabel(string $a, string $b): bool {
    return preg_match('~\A'.preg_quote($a,'~').'\z~iu',$b) === 1;
}
function venueName(mixed $name, int $max): string {
    if (is_string($name)) $name=preg_replace('/^\s+|\s+$/u','',$name);
    need(is_string($name) && trim($name) !== '' && preg_match('/^[^\p{Cc}\p{Cf}]{1,'.$max.'}$/uD',trim($name)) === 1,
         'Check the venue and court names.');
    return trim($name);
}
function venueIndex(array $entries, mixed $id): int {
    need(is_string($id));
    foreach ($entries as $i=>$item) if ($item['id'] === $id) return $i;
    fail(409, 'The venue or court has changed. Reopen Venues and try again.');
}

// Only the owner's court record grants access. The per-user index is a
// lookup hint, never a copy of court data or a source of permissions.
function assignedCourts(string $dir, array $db, array $user): array {
    $assigned = [];
    foreach ($user['courtOwners'] ?? [] as $ownerId) {
        $owner = $db['users'][$ownerId] ?? null;
        if (!$owner || $owner['suspended']) continue;
        $data = readJson($dir.'/venues-'.$owner['id'].'.json', []);
        foreach ($data['sites'] ?? [] as $site) {
            $courts = [];
            foreach ($site['courts'] as $court) {
                if (!in_array($user['id'], $court['staff'] ?? [], true)) continue;
                $courts[] = array_intersect_key($court, array_flip(['id','name','feet','angle','theme','brand']));
            }
            if ($courts) $assigned[] = ['id'=>$site['id'],'name'=>$site['name'],'courts'=>$courts];
        }
    }
    return $assigned;
}

function venueReply(string $dir, array $db, array $user, array $data, array $extra=[]): never {
    // Only owners receive the usernames of people assigned to their courts.
    foreach ($data['sites'] as $vi=>$site) foreach ($site['courts'] as $ci=>$court) {
        if (!isset($court['staff'])) continue;
        $names = [];
        foreach ($court['staff'] as $id) if (isset($db['users'][$id])) $names[] = $db['users'][$id]['username'];
        $data['sites'][$vi]['courts'][$ci]['staff'] = $names;
    }
    response($db,$user,['venues'=>$data,'assigned'=>assignedCourts($dir,$db,$user)] + $extra);
}

function updateStaff(string $dir, array &$db, array $user, array &$court, object $p): void {
    need(is_bool($p->enabled) && is_string($p->username));
    $name = username(trim($p->username));
    throttle($dir,'staff-lookup',120,300,$user['id']);
    $target = findUser($db,$name);
    if (!$target || ($target['suspended'] && $p->enabled))
        fail(422, 'Enter the full username of an active Fourbag account.');
    $id = $target['id'];
    if ($user['id'] === $id) fail(422,'You already own this court.');
    $members = $court['staff'] ?? [];
    $index = array_search($id,$members,true);
    if ($p->enabled) {
        if ($index !== false) fail(422,'This person is already assigned to this court.');
        // Index first. An interrupted write can leave an unused hint, but
        // never an unintended grant. Revocation edits only the owner file.
        if (!in_array($user['id'], $target['courtOwners'] ?? [], true)) {
            $db['users'][$id]['courtOwners'][] = $user['id'];
            writeJson($dir.'/accounts.json',$db);
        }
        $members[] = $id;
    } else {
        if ($index === false) fail(409,'This person is no longer assigned to this court.');
        array_splice($members,$index,1);
    }
    if ($members) $court['staff'] = $members;
    else unset($court['staff']);
}

function venueSettings(string $dir, array $db, array $user, object $p): never {
    $path = $dir.'/venues-'.$user['id'].'.json';
    $data = readJson($path, ['version'=>0, 'sites'=>[]]);
    if ($p->op === 'venues') venueReply($dir,$db,$user,$data);
    if ($data['version'] !== $p->version) fail(409,'Another device updated these courts. Close and reopen Venues.');
    $sites = &$data['sites'];
    $add = $p->venueId === '';
    if ($add) {
        need($p->op === 'saveCourt' && $p->id === '' && count($sites)<40,'Choose an existing venue or remove one before adding another.');
        $vi = count($sites);
        $sites[] = ['id'=>bin2hex(random_bytes(16)), 'name'=>'', 'courts'=>[]];
    } else $vi = venueIndex($sites,$p->venueId);
    $courts = &$sites[$vi]['courts'];
    if ($p->op === 'setStaff') {
        $ci = venueIndex($courts,$p->id);
        updateStaff($dir,$db,$user,$courts[$ci],$p);
        $saved = $p->id;
    } elseif ($p->op === 'removeCourt') {
        $ci = venueIndex($courts,$p->id);
        array_splice($courts,$ci,1);
        if (!$courts) array_splice($sites,$vi,1);
        $saved = '';
    } else {
        $place = venueName($p->venueName,36);
        $name = venueName($p->name,26);
        foreach ($sites as $i=>$site) if ($i !== $vi && sameLabel($site['name'],$place))
            fail(422, 'That venue exists. Choose it to add a court.');
        foreach ($courts as $court) if ($court['id'] !== $p->id && sameLabel($court['name'],$name))
            fail(422, 'Use a different court name at this venue.');
        $sites[$vi]['name'] = $place;
        $range = fn($v,$lo,$hi)=>(is_int($v)||is_float($v)) && $v>=$lo && $v<=$hi && floor(2*$v)==2*$v;
        need($range($p->feet,8,25) && $range($p->angle,46,72) && in_array($p->theme,['classic','ocean','desert','night'], true),'Invalid court configuration.');
        if ($p->id === '') {
            need(count($courts)<32,'This venue already has 32 courts.');
            $ci=count($courts);
            $saved=bin2hex(random_bytes(16));
        } else {
            $ci=venueIndex($courts,$p->id);
            $saved=$p->id;
        }
        $courts[$ci]=['id'=>$saved,'name'=>$name,'feet'=>$p->feet,'angle'=>$p->angle,'theme'=>$p->theme]
            + array_intersect_key($courts[$ci] ?? [], ['staff'=>true,'brand'=>true]);
        if (property_exists($p,'brand')) {
            $brand = $p->brand;
            need(is_object($brand) && shape($brand,['mark','accent'])
                && is_string($brand->mark) && preg_match('/^[A-Z0-9]{0,6}$/D',$brand->mark)===1
                && in_array($brand->accent,['auto','aqua','sky','lime','gold','coral','orchid'],true),'Choose an accent and up to six letters or digits.');
            $courts[$ci]['brand']=(array)$brand;
        }
    }
    ++$data['version'];
    writeJson($path,$data);
    venueReply($dir,$db,$user,$data,['saved'=>$saved]);
}

// A pulse is a host-reported display snapshot. No QR credentials, match keys,
// calibration samples, account IDs, history or camera data go to operators.
function opsCourt(string $dir, array $db, array $host, string $id, ?string $knownOwner=null): ?array {
    if ($id === '') return ['owner'=>$host['id'],'venue'=>'Personal','name'=>'Open court','staff'=>[]];
    static $cache=[];
    foreach ($knownOwner!==null ? [$knownOwner] : [$host['id'], ...($host['courtOwners'] ?? [])] as $oid) {
        $owner=$db['users'][$oid] ?? null;
        if (!$owner || $owner['suspended']) continue;
        $cache[$oid] ??= readJson($dir.'/venues-'.$owner['id'].'.json', []);
        foreach ($cache[$oid]['sites'] ?? [] as $site) foreach ($site['courts'] as $court) {
            if ($id!==$court['id']) continue;
            if ($oid!==$host['id'] && !in_array($host['id'], $court['staff'] ?? [], true)) continue;
            return ['owner'=>$oid,'venue'=>$site['name'],'name'=>$court['name'],'staff'=>$court['staff'] ?? []];
        }
    }
    return null;
}
function opsSummary(mixed $s): array {
    need(is_object($s) && shape($s,['mode','input','seats','active','bag','phase','turn']));
    need(in_array($s->mode,['ten','astro','high','practice'],true)
        && in_array($s->input,['phone','real','motion','direct','timing'],true)
        && is_array($s->seats) && count($s->seats)>=1 && count($s->seats)<=4
        && is_int($s->active) && isset($s->seats[$s->active])
        && is_int($s->bag) && $s->bag>=0 && $s->bag<=4
        && in_array($s->phase,['Warm-up','Throwing','Changeover','Waiting','Playing','Review','At menu','Setup'],true)
        && is_string($s->turn) && preg_match('/^[0-9A-Za-z ·\\/]{1,32}$/uD',$s->turn));
    foreach ($s->seats as $seat) {
        need(is_object($seat) && shape($seat,['name','score','online'])
            && is_string($seat->name) && preg_match('/^[^\\p{C}]{1,48}$/uD',$seat->name)
            && is_string($seat->score) && preg_match('/^(?:[0-9]{1,7}|—|A|AS|AST|ASTR|ASTRO)$/uD',$seat->score)
            && is_bool($seat->online));
    }
    return (array)$s;
}
function opsRequest(string $dir, array $db, array $user, object $p): never {
    $file=$dir.'/operations.json';
    $now=time();
    $rows=readJson($file,[]);
    $dirty=false;
    // Stale games lose their controls before disappearing. Retain only
    // a stop marker so a sleeping tab cannot undo End on wake.
    foreach ($rows as $k=>$r) {
        if ($now-$r['seen'] > ($r['state']==='ended'?86400:90)) {
            unset($rows[$k]); $dirty=true;
        }
    }
    if ($p->op==='courtPulse') {
        need(is_string($p->run) && preg_match('/^[a-f0-9]{32}$/D',$p->run) && is_bool($p->done)
            && is_string($p->court) && ($p->court==='' || preg_match('/^[a-f0-9]{32}$/D',$p->court)));
        $key=hash('sha256',$user['id'].'/'.$p->run);
        $row=$rows[$key] ?? null;
        if (($row['state'] ?? '')==='ended') response($db,$user,['control'=>['state'=>'ended']]);
        if ($p->done) {
            if ($row) {
                unset($rows[$key]); writeJson($file,$rows);
            }
            response($db,$user,['control'=>['state'=>'closed']]);
        }
        $summary=opsSummary($p->summary);
        $court=opsCourt($dir,$db,$user,$p->court,$row['owner'] ?? null);
        if (!$court || ($row && $row['court']!==$p->court)) fail(403,'That court is no longer assigned to you.');
        if (!$row) {
            if (CourtStore::$active ? CourtStore::$active->atCapacity($user['id'],$now) : (count($rows)>=4096 || count(array_filter($rows,fn($r)=>$r['state']!=='ended' && ($r['host']??'')===$user['id']))>=64))
                fail(429,'Live court capacity reached. Close unused games or retry later.');
            $row=['id'=>bin2hex(random_bytes(16)), 'owner'=>$court['owner'], 'court'=>$p->court, 'host'=>$user['id'],
                  'version'=>1,'state'=>'live'];
        }
        $row['summary']=$summary;
        $row['seen']=$now;
        $rows[$key]=$row;
        writeJson($file,$rows);
        response($db,$user,['control'=>array_intersect_key($row,array_flip(['state','id','version']))]);
    }
    $action=$p->op==='courtAction';
    if ($action) need(is_string($p->id) && is_int($p->version) && in_array($p->action,['pause','resume','end'],true));
    $list=[];
    foreach ($rows as $k=>$r) {
        if ($r['state']==='ended' || ($action && $r['id']!==$p->id)) continue;
        $host=$db['users'][$r['host']] ?? null;
        if (!$host || $host['suspended']) continue;
        if (!$user['admin'] && $r['owner']!==$user['id'] && !in_array($r['owner'],$user['courtOwners']??[],true)) continue;
        $court=opsCourt($dir,$db,$host,$r['court'],$r['owner']);
        if (!$court) continue;
        $role=$r['owner']===$user['id']?'Owner':(in_array($user['id'],$court['staff'],true)?'Staff':($user['admin']?'Admin':''));
        if (!$role) continue;
        $age=max(0,$now-$r['seen']);
        if ($action) {
            if ($p->version!==$r['version'] || $age>15) fail(409,'The court changed or lost connection. Refresh the list.');
            if ($p->action==='end') $rows[$k]=['state'=>'ended','seen'=>$now,'host'=>$r['host']];
            else {
                if (($p->action==='pause')!==($r['state']==='live')) fail(409,'Court state changed. Refresh the list.');
                $rows[$k]['state']=$p->action==='pause'?'paused':'live';
                ++$rows[$k]['version'];
            }
            writeJson($file,$rows);
            response($db,$user,['sent'=>true]);
        }
        $list[]=['id'=>$r['id'],'version'=>$r['version'],'state'=>$r['state'],'age'=>$age,
                 'venue'=>$court['venue'],'court'=>$court['name'],'host'=>$host['username'],
                 'role'=>$role,'summary'=>$r['summary']];
    }
    if ($action) fail(404,'Game unavailable or no longer assigned to you.');
    if ($dirty) writeJson($file,$rows);
    response($db,$user,['courts'=>$list]);
}

function run(): never {
    [$p,$tls] = request();
    CourtStore::$request=$p;
    $dir = privateFolder();
    if ($p->op === 'joinSeat') {
        define('FOURBAG_ACCOUNT_REQUEST', true);
        require_once __DIR__.'/phone.php';
        // Resolve before the account session changes PHP's session path.
        $roomDir = privateStore();
    }
    startAccountSession($dir,$tls);
    if ($p->op !== 'status' && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_FOURBAG_CSRF'] ?? ''))
        fail(403, 'Session changed. Refresh the page before trying again.');
    $lock = @fopen($dir . '/accounts.lock','c+');
    lockStore($lock);
    $db = indexData($dir);
    $user = null;
    if (isset($_SESSION['user'])) {
        $user = $db['users'][$_SESSION['user']] ?? null;
        if (!$user || $user['suspended'] || $user['epoch'] !== ($_SESSION['epoch'] ?? null)
            || time() - ($_SESSION['seen'] ?? 0) >= IDLE) {
            $user = null;
            rotateSession();
        } else $_SESSION['seen'] = time();
    }
    switch ($p->op) {
        case 'status': response($db,$user);
        case 'register': newAccount($p,$dir,$lock,$db);
        case 'login': loginAccount($p,$dir,$lock,$db);
        case 'logout': rotateSession(); response($db,null);
        case 'password': case 'recover': changePassword($p,$dir,$lock,$db,$user);
    }
    if (!$user) fail(401,'Sign in to access your account.');
    if(str_starts_with($p->op,'bag')){
        require_once __DIR__.'/bag-art.php';
        BagArt21::route($p,$dir,$db,$user,$lock);
    }
    if (in_array($p->op,['storageInfo','storageTest','storageEnable'],true))databaseOps($p,$dir,$db,$user);
    if (in_array($p->op,['adminDesk23','adminBuild23','adminList','registration','suspend','resetPassword'],true))
        administration($p,$dir,$db,$user);
    if (in_array($p->op,['venues','saveCourt','removeCourt','setStaff'],true)) venueSettings($dir,$db,$user,$p);
    if (in_array($p->op,['courtList','courtPulse','courtAction'],true)) opsRequest($dir,$db,$user,$p);
    $file = rosterPath($dir, $user);
    $profiles = readJson($file, []);
    $extra = [];
    switch ($p->op) {
        case 'joinSeat':
            response($db,$user,joinSeat($roomDir, $p, $user, ownedProfile($profiles,$p->id)));
        case 'profiles':
            response($db,$user,['profiles'=>array_map('publicProfile',visibleProfiles($profiles))]);
        case 'saveProfile':
            $extra['profile'] = savePlayer($profiles, $p);
            break;
        case 'archiveProfile':
            $player = ownedProfile($profiles,$p->id);
            if ($p->version !== $player['version']) fail(409,'This profile changed. Refresh your profiles before archiving.');
            $profiles[$p->id]['archived'] = true;
            ++$profiles[$p->id]['version'];
            break;
        case 'saveResult':
            $changed = addResult($profiles, $p);
            $extra['profile'] = publicProfile($profiles[$p->id]);
            if (!$changed) response($db,$user,$extra);
            break;
        default: fail(400,'Unknown account request.');
    }
    writeJson($file,$profiles);
    response($db,$user,$extra);
}
if (!defined('FOURBAG_RELAY_COMMIT') && !defined('FOURBAG_INSTALL')) {
    try { run(); }
    catch (Throwable $e) {
        // Never send storage paths, secret values or exceptions back to a browser.
        error_log('Fourbag account storage exception on line '.$e->getLine().'.');
        fail(503, 'The account service is unavailable. Check private account storage.');
    }
}
