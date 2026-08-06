#!/usr/bin/env bash
set -Eeuo pipefail

php tests/run.php

for file in $(git diff --name-only -- '*.php'); do
    php -l "$file"
done

git diff --check
