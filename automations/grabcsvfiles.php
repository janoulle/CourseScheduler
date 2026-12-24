<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/report-source.php';

if (($argv[1] ?? '') === '--fetch-index' && isset($argv[2])) {
    getSSLPage('https://apps.reg.uga.edu/reporting/staticReports',
        'https://apps.reg.uga.edu/reporting/', $argv[2]);
    exit;
}
if ($argc !== 3 || !is_file($argv[1]) || !is_dir($argv[2])) {
    fwrite(STDERR, "Usage: php grabcsvfiles.php INDEX_HTML EXISTING_CSV_DIRECTORY\n");
    exit(2);
}
foreach (courseCsvNames(file_get_contents($argv[1])) as $name) {
    getSSLPage('https://apps.reg.uga.edu/reporting/static_reports/' . rawurlencode($name),
        'https://apps.reg.uga.edu/reporting/', rtrim($argv[2], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name);
}
