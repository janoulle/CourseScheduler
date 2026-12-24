<?php
// Synthetic MIME construction only. Never connect or send a message.
require_once __DIR__ . '/../includes/phpmailer/PHPMailerAutoload.php';
require_once __DIR__ . '/../includes/phpmailer/PHPMailerAutoload.php';

function requireTest($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
}

requireTest(PHPMailer::VERSION === '7.5.0', 'The legacy include must load the pinned maintained package');
foreach (['Password reset request', 'Password Reset Successful', 'Welcome to Course Picker'] as $subject) {
    $mail = new PHPMailer();
    requireTest($mail instanceof \PHPMailer\PHPMailer\PHPMailer, 'Composer class alias is compatible');
    $mail->isSMTP();
    $mail->Host = 'smtp.example.invalid';
    $mail->SMTPAuth = true;
    $mail->Username = 'synthetic-user';
    $mail->Password = 'synthetic-test-value';
    $mail->SMTPSecure = 'tls';
    $mail->From = 'sender@example.invalid';
    $mail->FromName = 'Synthetic Course Picker';
    requireTest($mail->addAddress('recipient@example.invalid', 'Zoë Test'), 'Valid synthetic recipient');
    requireTest($mail->addReplyTo('reply@example.invalid', 'Synthetic Reply'), 'Valid synthetic reply');
    $mail->WordWrap = 50;
    $mail->Subject = $subject;
    $mail->Body = '<p>This is a synthetic message.</p>';
    $mail->AltBody = 'This is a synthetic message.';
    requireTest($mail->preSend(), 'The actual maintained library must construct the message');
    $mime = $mail->getSentMIMEMessage();
    requireTest(strpos($mime, $subject) !== false, 'Subject is preserved');
    requireTest(strpos($mime, 'multipart/alternative') !== false, 'Both existing message bodies are preserved');
    requireTest(strpos($mime, 'recipient@example.invalid') !== false, 'Recipient is preserved');
    requireTest($mail->Mailer === 'smtp', 'Existing callers keep SMTP transport');
    requireTest($mail->SMTPSecure === PHPMailer::ENCRYPTION_STARTTLS, 'TLS is preserved');
    requireTest($mail->getSMTPInstance() instanceof \PHPMailer\PHPMailer\SMTP, 'SMTP autoloading works without connecting');
}
$mail = new PHPMailer();
requireTest(!$mail->addAddress('not-an-address'), 'Invalid ordinary input is rejected');
fwrite(STDOUT, "Maintained mailer: three synthetic message contracts and invalid address handling passed; no message sent.\n");
