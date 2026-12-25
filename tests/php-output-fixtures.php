<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require '/source/classes/helpers/output.php';

function outputRequire(bool $ok): void {
    if (!$ok) {
        throw new RuntimeException('output_fixture_validation');
    }
}
function outputFragment(string $root, string $path, string $kind): string {
    $text = file_get_contents($root . '/' . $path);
    outputRequire(is_string($text));
    if ($kind === 'menu') {
        $pattern = '~<ul id="social"[^>]*>.*?</div><!-- /.nav-collapse -->~s';
    } elseif ($kind === 'javascript') {
        $pattern = '~<script type="text/javascript">\s*<\?php\s+try\{.*?</script>~s';
    } elseif ($kind === 'dialog') {
        $start = strpos($text, '<!-- Tweet Schedule Modal -->');
        $end = strpos($text, '<!-- Login Modal -->');
        outputRequire($start !== false && $end !== false && $end > $start);
        return substr($text, $start, $end - $start);
    } else {
        outputRequire(preg_match('~<input[^\r\n]*id="token"[^\r\n]*?/>~s', $text, $input) === 1);
        outputRequire(preg_match('~<p id="errorMessage"[^>]*>.*?</p>~s', $text, $message) === 1);
        return $input[0] . $message[0];
    }
    outputRequire(preg_match_all($pattern, $text, $matches) === 1);
    return $matches[0][0];
}
function outputRender(string $fragment, array $variables): string {
    $directory = '/tmp/course-output-' . bin2hex(random_bytes(8));
    outputRequire(mkdir($directory, 0700));
    $path = $directory . '/fragment.php';
    outputRequire(file_put_contents($path, $fragment) !== false);
    extract($variables, EXTR_SKIP);
    ob_start();
    try {
        include $path;
        return ob_get_contents();
    } finally {
        ob_end_clean();
    }
}

$normal = 'Zoë "quoted" & O’Neil';
$markup = 'Quote " & </script><svg data-output-probe="yes" onload="window.__outputProbe=true"></svg>';
$values = ['normal' => $normal, 'markup' => $markup];
$cases = [];
$inventory = [];
try {
    outputRequire(PHP_VERSION === '8.5.14');
    foreach (['old' => '/baseline', 'new' => '/source'] as $version => $root) {
        $specs = [];
        foreach (['index.php', 'about.php', 'howto.php', 'saveschedule.php', 'share/index.php', 'includes/navigation.inc'] as $path) {
            foreach (['account', 'oauth'] as $state) {
                if (in_array($path, ['share/index.php', 'includes/navigation.inc'], true) && $state === 'oauth') {
                    continue;
                }
                $specs[] = [$path, 'menu', $state];
            }
        }
        foreach (['index.php', 'saveschedule.php', 'share/index.php'] as $path) {
            $specs[] = [$path, 'javascript', 'account'];
        }
        foreach (['saved', 'image', 'unauthorized'] as $state) {
            $specs[] = ['includes/dialogs.inc', 'dialog', $state];
        }
        foreach (['activate.php', 'reset.php'] as $path) {
            $specs[] = [$path, 'error', 'account'];
        }
        foreach ($specs as [$path, $kind, $state]) {
            $fragment = outputFragment($root, $path, $kind);
            $inventory[$version . ':' . $kind . ':' . $path] = hash('sha256', $fragment);
            foreach ($values as $valueName => $value) {
                $session = (object) [
                    'loggedIn' => $state !== 'oauth',
                    'username' => $value, 'screen_name' => $value,
                    'gravatar_url' => $valueName === 'normal'
                        ? 'https://synthetic.invalid/avatar.png?name=Zo%C3%AB&size=40'
                        : 'javascript:window.__outputProbe=true',
                    'imgUrl' => $valueName === 'normal'
                        ? 'https://synthetic.invalid/schedule.png?name=Zo%C3%AB&size=40'
                        : 'javascript:window.__outputProbe=true',
                    'oauth_object' => (object) [],
                ];
                if ($state !== 'unauthorized') {
                    $session->twitter_oauth_token = 'synthetic-unused-provider-value';
                }
                $currentSchedule = new class($state, $value) {
                    public function __construct(private string $state, private string $name) {}
                    public function isSaved(): bool { return $this->state === 'saved'; }
                    public function getShortName(): string { return $this->name; }
                };
                $sched = json_encode(['name' => $value], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
                $sectionListingsJSON = json_encode(['label' => $value], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
                $sIDselected = $value;
                $semesterSelected = 'fixture';
                $semesters = ['fixture' => $value];
                $validToken = $value;
                $result = ['errorMessage' => $value];
                $rendered = outputRender($fragment, compact('session', 'currentSchedule', 'sched',
                    'sectionListingsJSON', 'sIDselected', 'semesterSelected', 'semesters', 'validToken', 'result'));
                $id = $version . '-' . $kind . '-' . str_replace(['/', '.'], '-', $path) . '-' . $state . '-' . $valueName;
                outputRequire(preg_match('/\A[a-zA-Z0-9-]+\z/', $id) === 1);
                outputRequire(!file_exists('/output/' . $id . '.html'));
                $styles = '<link rel="stylesheet" href="/assets/css/bootstrap.min.css">' .
                    '<link rel="stylesheet" href="/assets/css/bootstrap-controls.css">' .
                    '<link rel="stylesheet" href="/assets/css/bootstrap-control-states.css">';
                $scripts = '<script src="/assets/js/jquery-3.8.0.min.js"></script>' .
                    '<script src="/assets/js/bootstrap-5.3.9.bundle.min.js"></script>';
                $opener = $kind === 'dialog'
                    ? '<button class="btn btn-primary" id="openTweet" data-bs-toggle="modal" data-bs-target="#tweetModal">Preview schedule message</button>'
                    : '';
                $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8">' .
                    '<meta name="viewport" content="width=device-width,initial-scale=1">' .
                    '<title>Synthetic PHP output regression</title><base href="https://synthetic.invalid/">' . $styles . '</head><body>' .
                    '<main class="container" style="padding:24px"><h1>PHP output regression</h1>' .
                    $scripts . $opener . $rendered . '</main></body></html>';
                outputRequire(file_put_contents('/output/' . $id . '.html', $html) !== false);
                $cases[] = ['id' => $id, 'version' => $version, 'kind' => $kind, 'path' => $path,
                    'state' => $state, 'value_kind' => $valueName, 'value' => $value,
                    'sched' => $sched, 'listings' => $sectionListingsJSON,
                    'avatar' => $session->gravatar_url, 'image' => $session->imgUrl,
                    'sha256' => hash('sha256', $html)];
            }
        }
    }
    outputRequire(!file_exists('/output/manifest.json'));
    outputRequire(file_put_contents('/output/manifest.json', json_encode(
        ['version' => 1, 'cases' => $cases, 'fragments' => $inventory], JSON_THROW_ON_ERROR)) !== false);
    echo 'PHP_OUTPUT_FIXTURES_V1 ' . json_encode(['status' => 'passed', 'cases' => count($cases),
        'fragments' => count($inventory), 'scope' => 'actual view fragments with synthetic variables, not full backend']) . PHP_EOL;
} catch (Throwable $error) {
    echo 'PHP_OUTPUT_FIXTURES_V1 ' . json_encode(['status' => 'incomplete', 'class' => get_class($error)]) . PHP_EOL;
    exit(1);
}
