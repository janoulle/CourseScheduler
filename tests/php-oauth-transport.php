<?php
declare(strict_types=1);
// Synthetic constants only. Never load a private configuration or sign a request.
define('CP_CONSUMER_KEY', 'synthetic-unused');
define('CP_CONSUMER_SECRET', 'synthetic-unused');
require_once __DIR__ . '/../includes/tmhoauth/tmhOAuth.php';
function transportAssert(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
$client = new tmhOAuth();
transportAssert($client->config['curl_cainfo'] === false && $client->config['curl_capath'] === false, 'Use the runtime trust store');
transportAssert($client->config['curl_ssl_verifypeer'] === true && $client->config['curl_ssl_verifyhost'] === 2, 'Keep certificate and hostname verification');
$mode = $argv[1] ?? '';
$url = 'https://localhost:9443/fixture.txt';
$code = $client->request('GET', $url, [], false);
if ($mode === 'untrusted') {
    transportAssert($code === 0 && $client->response['errno'] === CURLE_PEER_FAILED_VERIFICATION, 'Reject the untrusted fixture CA');
} elseif ($mode === 'trusted') {
    transportAssert($code === 200 && $client->response['response'] === "synthetic report fixture\n", 'Accept the process-only trusted CA and exact body');
    $code = $client->request('GET', 'https://127.0.0.1:9443/fixture.txt', [], false);
    transportAssert($code === 0 && $client->response['errno'] === CURLE_PEER_FAILED_VERIFICATION, 'Reject a mismatched hostname');
    $code = $client->request('GET', 'http://localhost:9080/', [], false);
    transportAssert($code === 0 && $client->response['errno'] === CURLE_UNSUPPORTED_PROTOCOL, 'Reject plain HTTP before transfer');
} else { throw new InvalidArgumentException('Choose a fixture mode'); }
fwrite(STDOUT, "OAuth transport fixture $mode passed without authentication or real providers.\n");
