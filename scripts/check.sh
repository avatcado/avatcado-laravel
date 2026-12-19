#!/bin/sh
set -eu

series=${1:?Supply the framework series}
unset COMPOSER
export COMPOSER_NO_INTERACTION=1
export COMPOSER_AUTH='{}'
composer validate --strict --no-check-lock

# Before registry publication, a CI maintainer can supply an exact public SDK revision.
if [ -n "${AVATCADO_PHP_REVISION:-}" ]; then
    php -r 'exit(preg_match("/\\A[0-9a-f]{40}\\z/", getenv("AVATCADO_PHP_REVISION")) ? 0 : 1);'
    test -z "${AVATCADO_PHP_ZIP:-}${AVATCADO_PHP_SHA256:-}"
    AVATCADO_PHP_ZIP=$(mktemp "${TMPDIR:-/tmp}/avatcado-source.XXXXXXXX")
    curl --proto '=https' --fail --silent --show-error --max-time 60 \
        "https://codeload.github.com/avatcado/avatcado-php/zip/$AVATCADO_PHP_REVISION" -o "$AVATCADO_PHP_ZIP"
    AVATCADO_PHP_SHA256=$(php -r 'echo hash_file("sha256", $argv[1]);' "$AVATCADO_PHP_ZIP")
    export AVATCADO_PHP_ZIP AVATCADO_PHP_SHA256
fi
php scripts/dependencies.php "$series"
COMPOSER=composer.test.json composer --no-plugins --no-scripts update --prefer-dist --no-progress
COMPOSER=composer.test.json composer check
sh scripts/verify.sh
