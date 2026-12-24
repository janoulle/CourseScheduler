#!/usr/bin/env bash
set -euo pipefail
umask 077
test "$(php -r 'echo PHP_VERSION;')" = "$(cat .php-version)"
export TLS_FIXTURE_DIR
TLS_FIXTURE_DIR=$(mktemp -d)
printf 'synthetic report fixture\n' > "$TLS_FIXTURE_DIR/fixture.txt"
openssl req -x509 -newkey rsa:2048 -keyout "$TLS_FIXTURE_DIR/key.pem" \
  -out "$TLS_FIXTURE_DIR/cert.pem" -nodes -days 1 -subj '/CN=localhost' -addext 'subjectAltName=DNS:localhost'
(
  cd "$TLS_FIXTURE_DIR"
  exec openssl s_server -quiet -accept 127.0.0.1:9443 -cert cert.pem -key key.pem -WWW
) &
tls_pid=$!
php -S 127.0.0.1:9080 -t /source &
web_pid=$!
trap 'kill "$tls_pid" "$web_pid" 2>/dev/null || true' EXIT
php -r '
foreach ([9443, 9080] as $port) {
  $ready = false;
  for ($attempt = 0; $attempt < 50; $attempt++) {
    $socket = @fsockopen("127.0.0.1", $port, $errno, $error, 0.1);
    if ($socket) { fclose($socket); $ready = true; break; }
    usleep(100000);
  }
  if (!$ready) { throw new RuntimeException("Fixture server did not become ready"); }
}'
php tests/php-download.php untrusted
php -d "curl.cainfo=$TLS_FIXTURE_DIR/cert.pem" tests/php-download.php trusted
php tests/php-oauth-transport.php untrusted
php -d "curl.cainfo=$TLS_FIXTURE_DIR/cert.pem" tests/php-oauth-transport.php trusted
php -r '
foreach (["grabcsvfiles.php", "generateautocomplete.php", "loadcsvtodatabase.php"] as $file) {
  $curl = curl_init("http://127.0.0.1:9080/automations/" . $file);
  curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
  curl_exec($curl);
  if (curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 404) { throw new RuntimeException("Maintenance entrypoint must reject HTTP"); }
}
echo "All three web guards returned 404 before configuration/database access.\n";
'
unset COURSEPICKER_IMPORT_ENABLED
set +e
php automations/loadcsvtodatabase.php
result=$?
set -e
test "$result" = 2
bash -n automations/cronscript.sh
