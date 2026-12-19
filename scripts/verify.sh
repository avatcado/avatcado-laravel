#!/bin/sh
set -eu

work=$(mktemp -d "${TMPDIR:-/tmp}/avatcado-laravel.XXXXXXXX")
archive="$work/avatcado-laravel-0.1.0.zip"
unset COMPOSER
export COMPOSER_DISABLE_NETWORK=1
export COMPOSER_NO_INTERACTION=1
export COMPOSER_AUTH='{}'

mkdir "$work/consumer"
composer --no-plugins --no-scripts archive --format=zip --dir="$work" --file=avatcado-laravel-0.1.0
php scripts/prepare.php "$archive" "$work/consumer"
cp scripts/consumer.php "$work/consumer/"
(
    cd "$work/consumer"
    composer --no-plugins --no-scripts install --no-progress --no-dev
    composer --no-plugins check-platform-reqs --no-dev
    php consumer.php
    php vendor/avatcado/laravel/examples/demo.php > actual.txt
    printf '%s\n' '200 registered' '422 unregistered' '422 format' '503 pending' '409 review' '409 simulated' > expected.txt
    diff -u expected.txt actual.txt
)

# A missing provider or bundle must block distribution.
php -r 'copy($argv[1], $argv[2]); $z = new ZipArchive(); $z->open($argv[2]); $z->deleteName("src/AvatcadoServiceProvider.php"); $z->close();' "$archive" "$work/broken.zip"
if php scripts/prepare.php "$work/broken.zip" "$work" >"$work/negative.log" 2>&1; then
    echo 'Incomplete archive passed verification.' >&2
    exit 1
fi
echo 'Verified the installed package and rejected the incomplete archive.'
php -r 'echo hash_file("sha256", $argv[1]), "  ", $argv[1], PHP_EOL;' "$archive"
