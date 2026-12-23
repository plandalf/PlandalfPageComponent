#!/bin/sh
set -eu
root=$PWD
cd "${ILIAS_ROOT:-$root/.sandbox/app}"
for php in php83 php84; do
    command -v "$php" >/dev/null || continue
    "$php" vendor/composer/vendor/bin/phpunit --no-configuration --do-not-cache-result --display-warnings --display-deprecations "$root/ComponentTest.php"
done
php83 vendor/composer/vendor/bin/php-cs-fixer fix --dry-run --using-cache=no --config=scripts/PHP-CS-Fixer/code-format.php_cs "$root/classes" "$root/plugin.php" "$root/ComponentTest.php"
