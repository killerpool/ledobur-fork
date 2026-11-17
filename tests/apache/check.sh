#!/usr/bin/env bash
# Проверка .htaccess под настоящим Apache: Docker, образ php:8.3-apache, AllowOverride All.
# Запуск из корня репозитория: tests/apache/check.sh
set -u
cd "$(dirname "$0")/../.."

if ! command -v docker >/dev/null 2>&1 || ! docker info >/dev/null 2>&1; then
    echo "SKIP: Docker is not available"
    exit 0
fi

NAME="ledobur-apache-check-$$"
PORT="${APACHE_PORT:-8088}"
SECRETS_DIR="$(mktemp -d)"
cleanup() { docker rm -f "$NAME" >/dev/null 2>&1; rm -rf "$SECRETS_DIR"; }
trap cleanup EXIT

docker run -d --rm --name "$NAME" -p "$PORT:80" -v "$PWD:/var/www/html:ro" php:8.3-apache bash -c \
    "a2enmod rewrite >/dev/null && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf && apache2-foreground" >/dev/null

for _ in $(seq 1 50); do
    curl -s -o /dev/null "localhost:$PORT/" && break
    sleep 0.2
done

fail=0
# check ОЖИДАЕМЫЙ_КОД ОПИСАНИЕ curl-аргументы...
check() {
    local expected="$1" label="$2"; shift 2
    local code
    code="$(curl -s -o /dev/null -w '%{http_code}' "$@")"
    if [ "$code" = "$expected" ]; then
        printf 'ok    %s %s\n' "$code" "$label"
    else
        printf 'FAIL  %s (expected %s) %s\n' "$code" "$expected" "$label"
        fail=1
    fi
}
# checkLocation ОЖИДАЕМЫЙ_АДРЕС ОПИСАНИЕ curl-аргументы...
checkLocation() {
    local expected="$1" label="$2"; shift 2
    local location
    location="$(curl -s -o /dev/null -D - "$@" | tr -d '\r' | awk 'tolower($1)=="location:" {print $2}')"
    if [ "$location" = "$expected" ]; then
        printf 'ok    -> %s %s\n' "$location" "$label"
    else
        printf 'FAIL  -> %s (expected %s) %s\n' "$location" "$expected" "$label"
        fail=1
    fi
}

BASE="localhost:$PORT"
HTTPS=(-H "Host: ledobur.com" -H "X-Forwarded-Proto: https")

echo "== closed files and folders (behind HTTPS)"
for path in /config.json /model/product.json /model/product.backup.json /model/shop.json /views/footer.html /views/pageProduct.php \
            /docs/code-review-handoff.md /tests/run.php /tools/hash-password.php /.git/config /.htaccess /.gitignore /products/sport-bottom.php; do
    check 403 "$path" "${HTTPS[@]}" "$BASE$path"
done

echo "== public pages and assets"
for path in / "/product?name=sport" /sitemap.xml /feeds/yandex.yml /feeds/google.xml /static/app.js /robots.txt /review /video /hive /login; do
    expected=200
    [ "$path" = "/hive" ] && expected=302
    check "$expected" "$path" "${HTTPS[@]}" "$BASE$path"
done
check 404 "/nope" "${HTTPS[@]}" "$BASE/nope"
check 404 "/product?name=nope" "${HTTPS[@]}" "$BASE/product?name=nope"
check 404 "missing static file is a real 404" "${HTTPS[@]}" "$BASE/static/missing.css"
check 404 "missing image is a real 404" "${HTTPS[@]}" "$BASE/images/missing.png"

echo "== redirects"
checkLocation "https://ledobur.com/" "http -> https" -H "Host: ledobur.com" "$BASE/"
checkLocation "https://ledobur.com/product?name=sport" "http -> https keeps path and query (non-file URL)" -H "Host: ledobur.com" "$BASE/product?name=sport"
checkLocation "https://ledobur.com/static/app.js" "http -> https for a file" -H "Host: ledobur.com" "$BASE/static/app.js"
checkLocation "https://ledobur.com/product?name=sport" "www -> non-www over http" -H "Host: www.ledobur.com" "$BASE/product?name=sport"
checkLocation "https://ledobur.com/product?name=sport" "www -> non-www over https" -H "Host: www.ledobur.com" -H "X-Forwarded-Proto: https" "$BASE/product?name=sport"
check 301 "http redirect is permanent" -H "Host: ledobur.com" "$BASE/"
check 200 "no redirect loop behind a proxy" "${HTTPS[@]}" "$BASE/"

echo "== anonymous pages set no cookie"
if curl -s -D - -o /dev/null "${HTTPS[@]}" "$BASE/product?name=sport" | grep -qi '^set-cookie'; then
    echo "FAIL  Set-Cookie on /product"
    fail=1
else
    echo "ok    no Set-Cookie on /product"
fi

exit $fail
