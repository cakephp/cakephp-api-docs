#!/bin/sh
set -eu

workspace=$(mktemp -d)
mkdir -p "$workspace/logs"
trap 'nginx -c "$workspace/nginx.conf" -p "$workspace" -s quit 2>/dev/null || true; rm -rf "$workspace"' EXIT HUP INT TERM
cat > "$workspace/nginx.conf" <<EOF
pid $workspace/nginx.pid;
error_log $workspace/error.log;
events {}
http {
    access_log off;
    include $(pwd)/nginx.conf;
}
EOF
for version in 3.0 6.0 4.next; do
    mkdir -p "/var/www/html/cakephp/$version"
    printf 'overview' > "/var/www/html/cakephp/$version/index.html"
    printf 'existing page' > "/var/www/html/cakephp/$version/class-Existing.html"
done
nginx -t -c "$workspace/nginx.conf" -p "$workspace"
nginx -c "$workspace/nginx.conf" -p "$workspace"
for version in 3.0 6.0 4.next; do
    wget -q -O "$workspace/page" "http://127.0.0.1/cakephp/$version/class-Existing.html"
    grep -q 'existing page' "$workspace/page"
    # wget follows the redirect; inspect the first response's public Location.
    wget -S -O /dev/null "http://127.0.0.1/cakephp/$version/class-Missing.html?test=1" 2> "$workspace/headers" || true
    grep -q 'HTTP/1.1 302' "$workspace/headers"
    grep -Fq "Location: /$version/?test=1" "$workspace/headers"
done
wget -S -O /dev/null 'http://127.0.0.1/cakephp/6.0/missing.css' 2> "$workspace/headers" || true
grep -q 'HTTP/1.1 404' "$workspace/headers"
echo 'Nginx public redirect checks passed.'
