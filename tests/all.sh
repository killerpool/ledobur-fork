#!/usr/bin/env bash
# Все проверки подряд: PHP (юнит и интеграция), JS и .htaccess под Apache (если есть Docker).
# Покрытие PHP: tests/all.sh --coverage (нужен pcov или Xdebug, см. tests/README.md).
set -u
cd "$(dirname "$0")/.."

status=0
echo "== PHP"
php tests/run.php all "$@" || status=1
echo
echo "== JS"
if command -v node >/dev/null 2>&1; then
    node --test --experimental-test-coverage --test-coverage-include="static/app.js" "tests/js/*.test.js" || status=1
else
    echo "SKIP: node is not installed"
fi
echo
echo "== Apache (.htaccess)"
tests/apache/check.sh || status=1
echo
echo "== php -l"
lint=0
while IFS= read -r file; do
    out="$(php -l "$file" 2>&1)" || { echo "$out"; lint=1; }
done < <(find . -name '*.php' -not -path './.git/*' -not -path './coverage/*')
[ "$lint" = 0 ] && echo "all PHP files pass php -l" || status=1
exit $status
