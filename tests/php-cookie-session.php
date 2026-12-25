<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$checks = 0;
$server = null;
function courseCookieCheck(bool $ok, string $code): void {
    global $checks;
    if (!$ok) {
        throw new RuntimeException($code);
    }
    $checks++;
}
function courseCookieRequest(string $base, string $route, array $headers = []): array {
    $curl = curl_init($base . $route);
    courseCookieCheck($curl !== false, 'curl_setup');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROXY => '',
        CURLOPT_HTTPHEADER => ['Host: fixture.invalid', ...$headers],
    ]);
    $raw = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    curl_close($curl);
    courseCookieCheck(is_string($raw), 'http_transfer');
    courseCookieCheck($status === 200, 'http_status');
    $body = json_decode(substr($raw, $size), true, 512, JSON_THROW_ON_ERROR);
    return ['headers' => substr($raw, 0, $size), 'body' => $body];
}
function courseCookieHeader(array $response, string $name): string {
    foreach (explode("\r\n", $response['headers']) as $line) {
        if (stripos($line, 'Set-Cookie: ' . $name . '=') === 0) {
            return $line;
        }
    }
    throw new RuntimeException('cookie_header_missing');
}
function courseCookieFlags(string $header, bool $hostOnly = true): void {
    courseCookieCheck(preg_match('/;\s*secure(?:;|$)/i', $header) === 1, 'cookie_secure_missing');
    courseCookieCheck(preg_match('/;\s*httponly(?:;|$)/i', $header) === 1, 'cookie_httponly_missing');
    courseCookieCheck(preg_match('/;\s*samesite=lax(?:;|$)/i', $header) === 1, 'cookie_samesite_missing');
    if ($hostOnly) {
        courseCookieCheck(preg_match('/;\s*domain=/i', $header) !== 1, 'cookie_scope_too_broad');
    }
}

try {
    courseCookieCheck(PHP_VERSION === '8.5.14', 'runtime_version');
    $source = getenv('COURSE_COOKIE_SOURCE') ?: '/source';
    courseCookieCheck(in_array($source, ['/source', '/baseline'], true), 'source_scope');
    $temporary = sys_get_temp_dir() . '/course-cookie-' . bin2hex(random_bytes(8));
    courseCookieCheck(mkdir($temporary . '/public', 0700, true), 'fixture_directory');
    courseCookieCheck(mkdir($temporary . '/sessions/coursepicker', 0700, true), 'fixture_storage');
    $router = $temporary . '/router.php';
    $routerCode = <<<'ROUTER'
<?php
$source = getenv('COURSE_COOKIE_SOURCE');
if (!in_array($source, ['/source', '/baseline'], true)) {
    http_response_code(500);
    exit;
}
require $source . '/classes/helpers/cookie.php';
require $source . '/classes/helpers/session.php';
header('Content-Type: application/json');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/cookie-set') {
    $ok = Cookie::Set('FixtureCookie', 'synthetic value /&+', 3600);
    echo json_encode(['ok' => $ok, 'stored' => Cookie::Get('FixtureCookie')]);
} elseif ($path === '/cookie-domain') {
    $ok = Cookie::Set('DomainCookie', 'synthetic', 3600, '/', 'fixture.invalid');
    echo json_encode(['ok' => $ok]);
} elseif ($path === '/cookie-delete') {
    $ok = Cookie::Delete('FixtureCookie', '/', false, true);
    echo json_encode(['ok' => $ok, 'removed' => !Cookie::Exists('FixtureCookie')]);
} elseif ($path === '/session-set' || $path === '/session-read') {
    $session = new Session();
    $again = new Session();
    if ($path === '/session-set') {
        $session->fixture = 'synthetic persisted value';
    }
    echo json_encode(['id' => session_id(),
        'value' => isset($session->fixture) ? $session->fixture : null,
        'strict' => ini_get('session.use_strict_mode'),
        'cookies_only' => ini_get('session.use_only_cookies'),
        'trans_sid' => ini_get('session.use_trans_sid'),
        'name' => $again->getSessionName()]);
} else {
    http_response_code(404);
    echo '{}';
}
ROUTER;
    courseCookieCheck(file_put_contents($router, $routerCode) !== false, 'fixture_router');
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errorNumber, $errorText);
    courseCookieCheck(is_resource($socket), 'fixture_port');
    $address = stream_socket_get_name($socket, false);
    fclose($socket);
    courseCookieCheck(is_string($address), 'fixture_address');
    $base = 'http://' . $address;
    $command = [PHP_BINARY, '-d', 'session.use_strict_mode=0',
        '-d', 'session.use_only_cookies=0', '-d', 'session.use_trans_sid=1',
        '-S', $address, '-t', $temporary . '/public', $router];
    $server = proc_open($command,
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', $temporary . '/server.log', 'a'],
         2 => ['file', $temporary . '/server.log', 'a']], $pipes, $temporary,
        ['COURSE_COOKIE_SOURCE' => $source]);
    courseCookieCheck(is_resource($server), 'fixture_server');
    $ready = false;
    for ($attempt = 0; $attempt < 100; $attempt++) {
        $connection = @stream_socket_client('tcp://' . $address, $errorNumber, $errorText, 0.1);
        if (is_resource($connection)) {
            fclose($connection);
            $ready = true;
            break;
        }
        usleep(20000);
    }
    courseCookieCheck($ready, 'fixture_startup');

    $set = courseCookieRequest($base, '/cookie-set');
    courseCookieFlags(courseCookieHeader($set, 'FixtureCookie'));
    courseCookieCheck($set['body']['ok'] === true &&
        $set['body']['stored'] === 'synthetic value /&+', 'cookie_value_preserved');

    $domain = courseCookieRequest($base, '/cookie-domain');
    $domainHeader = courseCookieHeader($domain, 'DomainCookie');
    courseCookieFlags($domainHeader, false);
    courseCookieCheck(preg_match('/;\s*domain=fixture\.invalid(?:;|$)/i', $domainHeader) === 1,
        'explicit_cookie_domain_preserved');

    $deleted = courseCookieRequest($base, '/cookie-delete', ['Cookie: FixtureCookie=synthetic']);
    $deleteHeader = courseCookieHeader($deleted, 'FixtureCookie');
    courseCookieFlags($deleteHeader);
    courseCookieCheck($deleted['body']['ok'] === true && $deleted['body']['removed'] === true,
        'cookie_delete_preserved');
    courseCookieCheck(preg_match('/;\s*max-age=0(?:;|$)/i', $deleteHeader) === 1,
        'cookie_expiry_preserved');

    $chosen = 'synthetic-session-id-do-not-adopt';
    $session = courseCookieRequest($base, '/session-set', ['Cookie: CoursePicker=' . $chosen]);
    courseCookieFlags(courseCookieHeader($session, 'CoursePicker'));
    $id = $session['body']['id'];
    courseCookieCheck(is_string($id) && preg_match('/\A[A-Za-z0-9,-]{16,128}\z/', $id) === 1,
        'server_session_identifier');
    courseCookieCheck($id !== $chosen, 'uninitialized_session_identifier_rejected');
    courseCookieCheck($session['body']['strict'] === '1' &&
        $session['body']['cookies_only'] === '1' && $session['body']['trans_sid'] === '0',
        'session_settings_enforced');
    courseCookieCheck($session['body']['name'] === 'CoursePicker', 'session_name_preserved');

    $again = courseCookieRequest($base, '/session-read', ['Cookie: CoursePicker=' . $id]);
    courseCookieCheck($again['body']['id'] === $id &&
        $again['body']['value'] === 'synthetic persisted value', 'session_roundtrip_preserved');
    $urlOnly = courseCookieRequest($base, '/session-read?CoursePicker=' . rawurlencode($id));
    courseCookieCheck($urlOnly['body']['id'] !== $id && $urlOnly['body']['value'] === null,
        'url_session_identifier_ignored');
    echo 'COOKIE_SESSION_V1 ' . json_encode(['status' => 'passed', 'checks' => $checks]) . PHP_EOL;
} catch (Throwable $error) {
    $reason = preg_match('/\A[a-z0-9_]+\z/', $error->getMessage()) === 1
        ? $error->getMessage() : 'unexpected_exception';
    echo 'COOKIE_SESSION_V1 ' . json_encode(['status' => 'failed', 'failure' => $reason,
        'class' => get_class($error), 'checks' => $checks]) . PHP_EOL;
    exit(1);
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
}
