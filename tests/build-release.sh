#!/bin/sh
set -eu

root=$(pwd)
workspace=$(mktemp -d)
cleanup() {
    status=$?
    if [ "$status" -ne 0 ] && [ -f "$workspace/log" ]; then
        cat "$workspace/log" >&2
    fi
    rm -rf "$workspace"
    exit "$status"
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM
source_dir="$workspace/source"
output="$workspace/output"
cache_dir="$workspace/cache"
# Exercise generator changes in an isolated copy, without modifying the checkout.
mkdir "$workspace/generator"
cp -R src templates static config bin composer.json composer.lock "$workspace/generator/"
ln -s "$root/vendor" "$workspace/generator/vendor"
mkdir -p "$source_dir/src" "$source_dir/config"
git -C "$source_dir" init -q
git -C "$source_dir" config user.name 'API docs test'
git -C "$source_dir" config user.email 'test@example.invalid'
printf '%s\n' '<?php namespace Cake; class Example { public function first(): string { return "first"; } }' > "$source_dir/src/Example.php"
git -C "$source_dir" add .
git -C "$source_dir" commit -qm 'Initial fixture'

build() {
    (cd "$workspace/generator" && sh bin/build-release.sh php "$root/composer.phar" "$source_dir" "$output" \
        cakephp6 6.0 HEAD no-vendor '' "$cache_dir") > "$workspace/log" 2>&1
}

build
if grep -q 'Using cached documentation' "$workspace/log"; then
    echo 'Changed inputs unexpectedly reused cached documentation.' >&2
    exit 1
fi
test -s "$output/class-Cake.Example.html"
# PHP expressions must reach the PHP interpreter unchanged.
# shellcheck disable=SC2016
php -r 'if ((fileperms($argv[1]) & 0005) !== 0005) { throw new RuntimeException("Published docs must be accessible to nginx workers."); }' "$output"
# Restoring the cache replaces old output rather than retaining stale pages.
touch "$output/stale.html"
build
grep -q 'Using cached documentation' "$workspace/log"
test ! -e "$output/stale.html"
test ! -e "$output/.complete"
# PHP expressions must reach the PHP interpreter unchanged.
# shellcheck disable=SC2016
php -r 'if ((fileperms($argv[1]) & 0005) !== 0005) { throw new RuntimeException("Cached docs must be accessible to nginx workers."); }' "$output"

sed 's/<h1>/<h1>template changed /' "$workspace/generator/templates/pages/overview.twig" > "$workspace/overview.twig"
mv "$workspace/overview.twig" "$workspace/generator/templates/pages/overview.twig"
build
if grep -q 'Using cached documentation' "$workspace/log"; then
    echo 'A template edit unexpectedly reused cached documentation.' >&2
    exit 1
fi
grep -q 'template changed' "$output/index.html"

printf '%s\n' '<?php namespace Cake; class Example { public function second(): string { return "second"; } }' > "$source_dir/src/Example.php"
git -C "$source_dir" add .
git -C "$source_dir" commit -qm 'Change source'
build
if grep -q 'Using cached documentation' "$workspace/log"; then
    echo 'Changed inputs unexpectedly reused cached documentation.' >&2
    exit 1
fi
grep -q 'second' "$output/class-Cake.Example.html"
DOCS_CACHE_REFRESH=refresh build
if grep -q 'Using cached documentation' "$workspace/log"; then
    echo 'Changed inputs unexpectedly reused cached documentation.' >&2
    exit 1
fi

# A failed build must retain the last complete output and its useful diagnostics.
printf '%s\n' '<?php class {' > "$source_dir/src/Example.php"
git -C "$source_dir" add .
git -C "$source_dir" commit -qm 'Invalid source'
if build; then
    echo 'Invalid source unexpectedly succeeded.' >&2
    exit 1
fi
grep -q 'Example.php' "$workspace/log"
grep -q 'second' "$output/class-Cake.Example.html"
echo 'Release build cache checks passed.'
