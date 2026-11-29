#!/bin/sh
set -eu

php=$1
composer=$2
source_dir=$(cd "$3" && pwd -P)
output=$4
config=$5
version=$6
tag=$7
mode=$8
update_flags=$9
cache_dir=${10}

commit=$(git -C "$source_dir" rev-parse "$tag^{commit}")
cache_entry=
if [ -n "$cache_dir" ]; then
    mkdir -p "$cache_dir"
    cache_dir=$(cd "$cache_dir" && pwd -P)
    fingerprint=$("$php" bin/cache-key.php "$commit" "$config" "$version" "$mode" "$update_flags" "${DOCS_CACHE_REFRESH:-}")
    cache_entry="$cache_dir/$config-$version-$fingerprint"
fi

mkdir -p "$(dirname "$output")"
stage=$(mktemp -d "$(dirname "$output")/.docs-XXXXXX")
trap 'rm -rf "$stage"' EXIT HUP INT TERM

if [ -n "$cache_entry" ] && [ -f "$cache_entry/.complete" ]; then
    echo "Using cached documentation for $config $version ($commit)"
    cp -a "$cache_entry/." "$stage/"
    rm "$stage/.complete"
else
    git -C "$source_dir" checkout -f "$tag"
    if [ "$mode" = no-vendor ]; then
        rm -rf "$source_dir/vendor"
    else
        # Flags are deliberately split into individual Composer arguments.
        # shellcheck disable=SC2086
        (cd "$source_dir" && "$php" "$composer" update $update_flags)
    fi
    cp -R static/assets/. "$stage/"
    "$php" bin/apitool.php generate --config "$config" --version "$version" --tag "$tag" \
        --output-dir "$stage" "$source_dir"
    if [ -n "$cache_entry" ]; then
        cache_stage=$(mktemp -d "$cache_dir/.docs-XXXXXX")
        cp -a "$stage/." "$cache_stage/"
        touch "$cache_stage/.complete"
        rm -rf "$cache_entry"
        mv "$cache_stage" "$cache_entry"
    fi
fi

# Publish only after every page has been generated successfully.
# mktemp creates a private directory; nginx workers must be able to traverse it.
chmod 755 "$stage"
rm -rf "$output"
mv "$stage" "$output"
