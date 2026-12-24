<?php
/** Compatibility include for the maintained Composer-owned PHPMailer package. */
require_once __DIR__ . '/../../vendor/autoload.php';

if (!class_exists('PHPMailer', false)) {
    class_alias(\PHPMailer\PHPMailer\PHPMailer::class, 'PHPMailer');
}
