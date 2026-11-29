#!/bin/sh
set -eu

# Source and rendered-documentation directories are Docker BuildKit cache mounts.
for project in cakephp authentication authorization chronos elastic-search queue; do
    source_dir="/sources/$project"
    if [ ! -d "$source_dir/.git" ]; then
        git clone "https://github.com/cakephp/$project.git" "$source_dir"
    else
        git -C "$source_dir" fetch --prune --tags origin
    fi
    case "$project" in
        cakephp)
            for major in 3 4 5 6; do
                make "build-cakephp$major-all" CAKEPHP_SOURCE_DIR="$source_dir"
            done
            ;;
        elastic-search) make build-elastic-all ELASTIC_SOURCE_DIR="$source_dir" ;;
        *)
            variable=$(printf '%s_SOURCE_DIR' "$project" | tr '[:lower:]' '[:upper:]')
            make "build-$project-all" "$variable=$source_dir"
            ;;
    esac
done
