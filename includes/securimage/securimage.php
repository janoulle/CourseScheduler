<?php
/** Preserve the historical include path; Composer owns the patched library. */
require_once __DIR__ . '/../../vendor/autoload.php';
class_exists('Securimage');
