#!/bin/sh
# Runs Behat as the CI does, inside the php container (`make behat`): the @javascript scenarios in
# headless Chromium through Panther, against PHP's built-in server with a router in front of the test
# application (the server Panther starts on its own has none and dies mid-run). Extra arguments go
# to Behat, such as --tags='~@javascript'.
set -e

mkdir -p etc/build
router="$(mktemp)"
cat > "$router" <<'PHP'
<?php
if (is_file($_SERVER['DOCUMENT_ROOT'] . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'] . '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
PHP

php -dvariables_order=EGPCS -S 127.0.0.1:9080 -t vendor/sylius/test-application/public "$router" > etc/build/webserver.log 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null; rm -f "$router"' EXIT

tries=30
until php -r 'exit(@file_get_contents("http://127.0.0.1:9080/") === false ? 1 : 0);' || [ "$tries" -eq 0 ]; do
    sleep 1
    tries=$((tries - 1))
done

export PANTHER_EXTERNAL_BASE_URI=http://127.0.0.1:9080
export PANTHER_CHROME_BINARY="${PANTHER_CHROME_BINARY:-/usr/bin/chromium}"
export PANTHER_CHROME_DRIVER_BINARY="${PANTHER_CHROME_DRIVER_BINARY:-/usr/bin/chromedriver}"

vendor/bin/behat --config=behat.yml.dist --strict --no-interaction "$@"
