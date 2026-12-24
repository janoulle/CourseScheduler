<?php
declare(strict_types=1);

/** Retrieve a complete, verified HTTPS response before replacing its cache. */
function getSSLPage(string $url, string $referer, string $filename): void {
    if (parse_url($url, PHP_URL_SCHEME) !== 'https') {
        throw new InvalidArgumentException('Only HTTPS downloads are allowed');
    }
    $curl = curl_init($url);
    if ($curl === false) { throw new RuntimeException('Cannot initialize HTTPS download'); }
    try {
        curl_setopt_array($curl, [
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
            CURLOPT_PROTOCOLS_STR => 'https',
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FAILONERROR => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_REFERER => $referer,
            CURLOPT_USERAGENT => 'CoursePicker maintenance',
        ]);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($body === false || $status < 200 || $status >= 300 || $body === '') {
            throw new RuntimeException('HTTPS download failed (curl code ' . curl_errno($curl) . ')');
        }
    } finally { unset($curl); }
    $temporary = tempnam(dirname($filename), '.course-download-');
    if ($temporary === false) { throw new RuntimeException('Cannot prepare the download cache'); }
    try {
        if (file_put_contents($temporary, $body) !== strlen($body) || !rename($temporary, $filename)) {
            throw new RuntimeException('Cannot publish the complete download cache');
        }
    } finally { if (is_file($temporary)) { unlink($temporary); } }
}

/** Use the standard DOM parser without network/entity loading or path names. */
function courseCsvNames(string $html): array {
    $previous = libxml_use_internal_errors(true);
    try {
        $document = new DOMDocument();
        if (!$document->loadHTML($html, LIBXML_NONET)) {
            throw new RuntimeException('Cannot parse the report index');
        }
        $names = [];
        $xpath = new DOMXPath($document);
        $anchors = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " body ")]//tr//td//a');
        foreach ($anchors as $anchor) {
            $name = trim($anchor->textContent);
            if (preg_match('/^course_offering[A-Za-z0-9_.-]*\.csv$/D', $name)) { $names[$name] = true; }
        }
        if (!$names) { throw new RuntimeException('No supported CSV links found; import must stop'); }
        return array_keys($names);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}
