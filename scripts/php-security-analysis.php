<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** Run the pinned analyzer without loading the application or persisting source excerpts. */
function phpAuditRequire(bool $ok): void {
    if (!$ok) {
        throw new RuntimeException('audit_validation');
    }
}

function phpAuditConfig(string $root, string $target): void {
    if (!is_dir($root)) {
        phpAuditRequire(mkdir($root, 0700, true));
    }
    $directory = htmlspecialchars($target, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $xml = '<?xml version="1.0"?>' .
        '<psalm xmlns="https://getpsalm.org/schema/config" errorLevel="1" phpVersion="8.5" ' .
        'loadLibraryPlugins="false" allFunctionsGlobal="true" allConstantsGlobal="true" ' .
        'runTaintAnalysis="true" cacheDirectory="/work/cache">' .
        '<projectFiles><directory name="' . $directory . '"/></projectFiles>' .
        '<fileExtensions><extension name=".php"/><extension name=".inc"/><extension name=".phtml"/>' .
        '<extension name=".php3"/><extension name=".php4"/><extension name=".php5"/>' .
        '<extension name=".php7"/><extension name=".php8"/></fileExtensions>' .
        '<enableExtensions><extension name="mysqli"/></enableExtensions>' .
        '<unsuppressibleIssues><issue name="SecurityIssue"/><issue name="TaintedInput"/></unsuppressibleIssues></psalm>';
    phpAuditRequire(file_put_contents($root . '/psalm.xml', $xml) !== false);
}

function phpAuditRun(array $arguments, string $root, string $label): array {
    $output = '/work/' . $label . '.raw.json';
    $errors = '/work/' . $label . '.raw.stderr';
    phpAuditRequire(!file_exists($output) && !file_exists($errors));
    $process = proc_open(
        $arguments,
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', $output, 'w'], 2 => ['file', $errors, 'w']],
        $pipes,
        $root
    );
    phpAuditRequire(is_resource($process));
    $exit = proc_close($process);
    phpAuditRequire(is_file($output) && filesize($output) <= 16 * 1024 * 1024);
    phpAuditRequire(is_file($errors) && filesize($errors) <= 2 * 1024 * 1024);
    if (!in_array($exit, [0, 2], true) && ($GLOBALS['phpAuditMode'] ?? '') === 'controls') {
        echo 'PHP_CONTROL_PROCESS_FAILURE_V1 ' . json_encode([
            'exit_code' => $exit, 'label' => $label,
            'stdout' => substr(file_get_contents($output), 0, 2000),
            'stderr' => substr(file_get_contents($errors), 0, 2000)]) . PHP_EOL;
    }
    return [$exit, file_get_contents($output), hash_file('sha256', $errors)];
}

function phpAuditArguments(string $root): array {
    return [PHP_BINARY, '/tools/psalm.phar', '--no-progress', '--no-cache',
        '--output-format=json', '--taint-analysis', '--threads=1', '-r', $root, '-c', $root . '/psalm.xml'];
}

function phpAuditPolicy(string $text): void {
    foreach (token_get_all($text) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            phpAuditRequire(!preg_match('/@psalm-taint-[a-z-]+/i', $token[1]));
        }
    }
}

function phpAuditControls(): array {
    $root = '/work/control-check';
    $fixtures = $root . '/fixtures';
    phpAuditRequire(mkdir($fixtures . '/vendor', 0700, true));
    $code = <<<'FIXTURE'
<?php
function audit_input(): string {
    $value = $_GET['value'] ?? '';
    return is_string($value) ? $value : '';
}
/** @psalm-suppress TaintedHtml */
function audit_unsafe_html(string $value): void {
    echo $value; // error: TaintedHtml, TaintedTextWithQuotes
}
function audit_safe_html(string $value): void {
    echo htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function audit_unsafe_sql(mysqli $database, string $value): void {
    $database->query('SELECT id FROM synthetic_items WHERE id = ' . $value); // error: TaintedSql
}
function audit_safe_sql(mysqli $database, string $value): void {
    $statement = $database->prepare('SELECT id FROM synthetic_items WHERE id = ?');
    if ($statement === false) {
        throw new RuntimeException('synthetic_prepare_failed');
    }
    $statement->bind_param('s', $value);
    $statement->execute();
}
audit_unsafe_html(audit_input());
audit_safe_html(audit_input());
audit_unsafe_sql(new mysqli(), audit_input());
audit_safe_sql(new mysqli(), audit_input());
FIXTURE;
    phpAuditRequire(file_put_contents($fixtures . '/flows.php', $code) !== false);
    phpAuditRequire(file_put_contents($fixtures . '/entrypoint.php',
        '<?php file_put_contents("/work/application-executed", "synthetic sentinel");') !== false);
    phpAuditRequire(file_put_contents($fixtures . '/vendor/autoload.php',
        '<?php file_put_contents("/work/autoloader-executed", "synthetic sentinel");') !== false);
    phpAuditRequire(file_put_contents($fixtures . '/composer.json',
        '{"autoload":{"files":["entrypoint.php"]}}') !== false);
    phpAuditConfig($root, $fixtures);
    $arguments = [...phpAuditArguments($root), '--test',
        '--test-receipt=/work/control-test-receipt.json'];
    [$exit, $raw, $errorHash] = phpAuditRun($arguments, $root, 'control');
    $issues = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    phpAuditRequire(is_array($issues) && array_is_list($issues));
    if ($exit !== 0 || $issues !== []) {
        $summary = [];
        foreach ($issues as $issue) {
            $summary[] = ['type' => $issue['type'] ?? null, 'line' => $issue['line_from'] ?? null,
                'message' => substr($issue['message'] ?? '', 0, 512)];
        }
        echo 'PHP_CONTROL_FAILURE_V1 ' . json_encode(['exit_code' => $exit, 'issues' => $summary]) . PHP_EOL;
    }
    phpAuditRequire($exit === 0 && $issues === []);
    $receipt = json_decode(file_get_contents('/work/control-test-receipt.json'), true, 512, JSON_THROW_ON_ERROR);
    phpAuditRequire(($receipt['exit_code'] ?? null) === 0 && count($receipt['analyzed'] ?? []) >= 2);
    phpAuditRequire(!file_exists('/work/application-executed') && !file_exists('/work/autoloader-executed'));
    phpAuditPolicy('<?php $literal = "'. '@psalm-taint-escape html' . '";');
    $rejected = false;
    try {
        phpAuditPolicy('<?php /** '. '@psalm-taint-escape html */ echo $_GET["value"];');
    } catch (RuntimeException) {
        $rejected = true;
    }
    phpAuditRequire($rejected);
    return ['kind' => 'php_analyzer_controls', 'status' => 'passed',
        'cross_function_html_and_sql' => 'passed', 'escaped_html_and_prepared_sql' => 'passed',
        'application_and_autoloader_not_executed' => 'passed', 'source_security_suppression_ineffective' => 'passed',
        'source_taint_annotation_rejected' => 'passed',
        'native_test_receipt_sha256' => hash_file('sha256', '/work/control-test-receipt.json'),
        'stderr_sha256' => $errorHash];
}

function phpAuditSource(): array {
    $manifest = json_decode(file_get_contents('/control/input.json'), true, 512, JSON_THROW_ON_ERROR);
    phpAuditRequire(is_array($manifest) && array_is_list($manifest) && count($manifest) > 0);
    $paths = [];
    foreach ($manifest as $entry) {
        $path = $entry['path'] ?? '';
        phpAuditRequire(is_string($path) && preg_match('/\A[A-Za-z0-9_.\/-]+\.(?:php|inc|phtml|php[34578])\z/', $path) === 1);
        phpAuditRequire(!str_contains($path, '..') && !isset($paths[$path]));
        $file = '/source/' . $path;
        phpAuditRequire(is_file($file) && !is_link($file) && filesize($file) <= 2 * 1024 * 1024);
        $text = file_get_contents($file);
        phpAuditRequire(hash('sha1', 'blob ' . strlen($text) . "\0" . $text) === ($entry['blob'] ?? null));
        phpAuditPolicy($text);
        $paths[$path] = ['git_blob' => $entry['blob'], 'sha256' => hash('sha256', $text)];
    }
    $root = '/work/source-check';
    phpAuditConfig($root, '/source');
    [$exit, $raw, $errorHash] = phpAuditRun(phpAuditArguments($root), $root, 'source');
    phpAuditRequire(in_array($exit, [0, 2], true));
    $issues = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    phpAuditRequire(is_array($issues) && array_is_list($issues) && count($issues) <= 10000);
    $projected = [];
    $counts = [];
    foreach ($issues as $issue) {
        $type = $issue['type'] ?? '';
        $file = $issue['file_path'] ?? '';
        $line = $issue['line_from'] ?? null;
        $severity = $issue['severity'] ?? '';
        phpAuditRequire(is_string($type) && preg_match('/\A[A-Za-z][A-Za-z0-9_]{0,100}\z/', $type) === 1);
        phpAuditRequire(is_string($file) && str_starts_with($file, '/source/'));
        $relative = substr($file, strlen('/source/'));
        phpAuditRequire(isset($paths[$relative]) && is_int($line) && $line > 0);
        phpAuditRequire(is_string($severity) && strlen($severity) <= 32);
        $counts[$type] = ($counts[$type] ?? 0) + 1;
        $projected[] = ['type' => $type, 'severity' => $severity, 'path' => $relative, 'line' => $line];
    }
    phpAuditRequire(($exit === 0 && $issues === []) || ($exit === 2 && $issues !== []));
    $head = getenv('AUDIT_SOURCE_HEAD');
    $tree = getenv('AUDIT_SOURCE_TREE');
    phpAuditRequire(is_string($head) && preg_match('/\A[a-f0-9]{40}\z/', $head) === 1);
    phpAuditRequire(is_string($tree) && preg_match('/\A[a-f0-9]{40}\z/', $tree) === 1);
    ksort($counts);
    return ['kind' => 'php_source_analysis', 'status' => $exit === 0 ? 'observed_no_issues' : 'findings_present',
        'analyzer' => 'Psalm 7.51.1', 'source_head' => $head, 'source_tree' => $tree,
        'php_version' => PHP_VERSION, 'target_php' => '8.5', 'files' => $paths,
        'input_files' => count($paths), 'issue_count' => count($projected), 'issue_types' => $counts,
        'issues' => $projected, 'stderr_sha256' => $errorHash,
        'limits' => 'Static analysis of tracked PHP only. No application, database, account or provider execution. Not whole-server readiness.'];
}

$phpAuditStage = 'runtime';
try {
    phpAuditRequire(PHP_SAPI === 'cli' && PHP_VERSION === '8.5.14');
    $mode = $argv[1] ?? '';
    phpAuditRequire(in_array($mode, ['controls', 'source'], true));
    $GLOBALS['phpAuditMode'] = $mode;
    $phpAuditStage = 'version';
    phpAuditRequire(is_file('/tools/psalm.phar') && !file_exists('/work/application-executed') &&
        !file_exists('/work/autoloader-executed'));
    if (!is_dir('/work/version-check')) {
        phpAuditRequire(mkdir('/work/version-check', 0700));
    }
    [$versionExit, $version] = phpAuditRun(
        [PHP_BINARY, '/tools/psalm.phar', '--version'], '/work/version-check', 'version-' . $mode
    );
    phpAuditRequire($versionExit === 0 && preg_match('/\APsalm 7\.51\.1(?:@|\s|$)/', $version) === 1);
    $phpAuditStage = $mode;
    $report = $mode === 'controls' ? phpAuditControls() : phpAuditSource();
    phpAuditRequire(!file_exists('/work/application-executed') && !file_exists('/work/autoloader-executed'));
    $encoded = json_encode($report, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    phpAuditRequire(!file_exists('/work/' . $mode . '.report.json'));
    phpAuditRequire(file_put_contents('/work/' . $mode . '.report.json', $encoded . PHP_EOL) !== false);
    echo 'PHP_SECURITY_V1 ' . $encoded . PHP_EOL;
    exit(($report['status'] === 'findings_present') ? 2 : 0);
} catch (Throwable $error) {
    echo 'PHP_SECURITY_V1 ' . json_encode(['status' => 'incomplete', 'failure' => get_class($error), 'stage' => $phpAuditStage]) . PHP_EOL;
    exit(1);
}
