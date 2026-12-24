<?php
declare(strict_types=1);
require_once __DIR__ . '/../automations/report-source.php';
function downloadAssert(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
$directory = getenv('TLS_FIXTURE_DIR');
$mode = $argv[1] ?? '';
$cache = $directory . '/cache-' . $mode . '.txt';
file_put_contents($cache, 'previous synthetic cache');
function expectRejected(string $url, string $cache): void {
    $rejected = false;
    try { getSSLPage($url, 'https://localhost/', $cache); }
    catch (RuntimeException $error) { $rejected = true; }
    downloadAssert($rejected, 'The untrusted or mismatched TLS endpoint must be rejected');
    downloadAssert(file_get_contents($cache) === 'previous synthetic cache', 'Failure must preserve the prior cache');
}
if ($mode === 'untrusted') {
    expectRejected('https://localhost:9443/fixture.txt', $cache);
} elseif ($mode === 'trusted') {
    getSSLPage('https://localhost:9443/fixture.txt', 'https://localhost/', $cache);
    downloadAssert(file_get_contents($cache) === "synthetic report fixture\n", 'The matching trusted endpoint must return exact bytes');
    file_put_contents($cache, 'previous synthetic cache');
    expectRejected('https://127.0.0.1:9443/fixture.txt', $cache);
    $rejected = false;
    try { getSSLPage('http://localhost:9443/fixture.txt', '', $cache); }
    catch (InvalidArgumentException $error) { $rejected = true; }
    downloadAssert($rejected, 'Plain HTTP must be rejected before transfer');
    downloadAssert(file_get_contents($cache) === 'previous synthetic cache', 'Rejected scheme preserves the cache');
    $html = '<html><div class="body"><table><tr><th>Report</th></tr>'
        . '<tr><td><a>course_offering_TEST.csv</a></td></tr>'
        . '<tr><td><a>../course_offering_BAD.csv</a></td></tr>'
        . '<tr><td><a>unrelated.csv</a></td></tr></table></div></html>';
    downloadAssert(courseCsvNames($html) === ['course_offering_TEST.csv'], 'The standard parser must return only supported safe filenames');
    $rejected = false;
    try { courseCsvNames('<html><p>No reports</p></html>'); }
    catch (RuntimeException $error) { $rejected = true; }
    downloadAssert($rejected, 'An empty/changed index must stop the job');
} else { throw new InvalidArgumentException('Choose a fixture mode'); }
fwrite(STDOUT, 'HTTPS fixture mode ' . $mode . " passed; no real provider or saved data used.\n");
