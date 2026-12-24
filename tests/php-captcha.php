<?php
// Only a fresh synthetic PHP session is used. No database or audio is opened.
function requireCaptchaTest($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}
ini_set('session.save_path', '/tmp');
session_name('synthetic-captcha');
session_id(bin2hex(random_bytes(16)));
session_start();
require_once __DIR__ . '/../includes/securimage/securimage.php';
$_SERVER['REMOTE_PORT'] = '12345';
$options = ['use_database' => false, 'send_headers' => false, 'no_exit' => true];
$captcha = new Securimage($options);
$captcha->createCode();
$code = $captcha->getCode();
requireCaptchaTest(is_string($code) && strlen($code) > 0, 'Session challenge is created');
requireCaptchaTest(!(new Securimage($options))->check('not-a-code'), 'An incorrect answer is rejected');
requireCaptchaTest((new Securimage($options))->check($code), 'The current correct answer is accepted');
requireCaptchaTest(!(new Securimage($options))->check($code), 'An accepted answer cannot be reused');
$html = Securimage::getCaptchaHtml(['input_text' => 'Enter <sample> & continue'], Securimage::HTML_INPUT | Securimage::HTML_INPUT_LABEL);
requireCaptchaTest(strpos($html, '&lt;sample&gt; &amp; continue') !== false, 'Ordinary label markup is escaped');
ob_start();
$captcha->show();
$png = ob_get_clean();
$size = getimagesizefromstring($png);
requireCaptchaTest(is_array($size) && $size['mime'] === 'image/png', 'The actual patched library renders a PNG with GD');
fwrite(STDOUT, "Patched CAPTCHA: session answers, one-time use, escaped labels and synthetic PNG rendering passed; no database or audio opened.\n");
