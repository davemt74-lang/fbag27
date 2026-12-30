<?php
// Fourbag's same-origin, latest-state relay. No camera frames or player logins.
// Optional FOURBAG_PRIVATE_DIR points to an existing private base outside the web root.
declare(strict_types=1);

@ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: no-referrer');
header_remove('Access-Control-Allow-Origin');

const STATE_LIMIT = 192 * 1024;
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
    if ($method === 'GET') {
        $since = $_GET['since'] ?? '0';
        if (!is_string($since) || !preg_match('/^[0-9]{1,16}$/D', $since) || (int)$since > MAX_SEQ) {
            reject(400, 'Invalid revision.');
        }
        return (object)['op' => 'read', 'room' => $_GET['room'] ?? null, 'since' => (int)$since];
    }
    if ($method !== 'POST') {
        header('Allow: GET, POST');
        reject(405, 'Use GET or POST.');
    }
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        reject(415, 'JSON required.');
    }
    $max = STATE_LIMIT + 1024;
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $max) {
        reject(413, 'Match update too large.');
    }
    $body = file_get_contents('php://input', false, null, 0, $max + 1);
    if ($body === false || strlen($body) > $max) reject(413, 'Match update too large.');
    $p = json_decode($body, false, 64);
    if (!is_object($p) || !in_array($p->op ?? null, ['create', 'push', 'end'], true)) {
        reject(400, 'Invalid request.');
    }
    if ($p->op !== 'end') {
        if (!is_object($p->state ?? null)) reject(400, 'Missing match state.');
        $bytes = json_encode($p->state, JSON_FLAGS & ~JSON_THROW_ON_ERROR);
        if ($bytes === false) reject(400, 'Invalid match state.');
        if (strlen($bytes) > STATE_LIMIT) reject(413, 'Match update too large.');
    }
    if ($p->op === 'push' && (!is_int($p->rev ?? null) || $p->rev < 1 || $p->rev > MAX_SEQ)) {
        reject(400, 'Invalid revision.');
    }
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
    $leaf = '/fourbag-' . substr(hash('sha256', __FILE__), 0, 24);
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

function throttle(string $dir, int $now): void {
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

function relay(): void {
    $p = requestData();
    if ($p->op !== 'create' && (!is_string($p->room ?? null) || !preg_match('/^[a-f0-9]{32}$/D', $p->room))) {
        reject(400, 'Invalid match link.');
    }
    $dir = privateStore();
    $lock = @fopen($dir . '/lock', 'c+');
    $sweepDue = $lock && filemtime($dir . '/lock') < time() - 60;
    if (!$lock || !flock($lock, $p->op === 'read' && !$sweepDue ? LOCK_SH : LOCK_EX)) {
        reject(503, 'Match storage unavailable.');
    }
    $now = time();
    if ($p->op === 'create') {
        throttle($dir, $now);
        if (pruneRooms($dir, $now) >= 256) reject(429, 'Too many matches. Try again later.');
        do {
            $room = bin2hex(random_bytes(16));
            $file = $dir . '/room-' . $room . '.json';
        } while (file_exists($file));
        $secret = bin2hex(random_bytes(32));
        writeState($file, ['auth' => hash('sha256', $secret), 'seq' => 1, 'updated' => microtime(true), 'state' => $p->state]);
        sendJson(['room' => $room, 'secret' => $secret, 'seq' => 1]);
    }
    if ($sweepDue) pruneRooms($dir, $now);
    $file = $dir . '/room-' . $p->room . '.json';
    if (!is_file($file)) reject(404, 'Match has ended or expired.');
    $data = json_decode(file_get_contents($file), false, 68, JSON_THROW_ON_ERROR);
    // Count completed seconds since receipt, matching the local spectator server.
    // Rounding both timestamps first could skip a second of a new throw.
    $age = max(0, (int) (microtime(true) - $data->updated));
    if ($age >= ROOM_LIFETIME) reject(410, 'Match has ended or expired.');
    if ($p->op === 'read') {
        $out = ['seq' => $data->seq, 'age' => $age];
        if ($p->since !== $data->seq) {
            $out['state'] = $data->state;
            if (($data->state->real ?? false) === true) {
                $out['ageMs'] = max(0, (int) round((microtime(true) - $data->updated) * 1000));
            }
        }
        sendJson($out);
    }
    if (!is_string($p->secret ?? null) || !hash_equals($data->auth, hash('sha256', $p->secret))) {
        reject(403, 'Only the host can update this match.');
    }
    if ($p->op === 'end') {
        if (!@unlink($file)) reject(503, 'Could not close match.');
        sendJson(['ended' => true]);
    }
    if ($p->rev > $data->seq) {
        $data->seq = $p->rev;
        $data->updated = microtime(true);
        $data->state = $p->state;
        writeState($file, (array)$data);
    }
    sendJson(['seq' => $data->seq]);
}

try {
    relay();
} catch (Throwable $error) {
    reject(503, 'Live match service unavailable.');
}
