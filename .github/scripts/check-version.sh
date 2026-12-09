#!/usr/bin/env bash
# Fails unless the release tag, the main file's "Version:" and readme.txt's
# "Stable tag" are all the same. Usage: check-version.sh <tag> <main-file> [readme]
set -euo pipefail

tag="${1:-}"; main="${2:-}"; readme="${3:-readme.txt}"
if [ -z "$tag" ] || [ -z "$main" ]; then
  echo "Usage: check-version.sh <tag> <main-file> [readme]" >&2
  exit 2
fi

trim() { sed -E 's/^[[:space:]]+|[[:space:]\r]+$//g'; }
header=$(grep -m1 -iE '^[[:space:]*#@]*Version:' "$main" | sed -E 's/^[^:]*:[[:space:]]*//' | trim || true)
stable=$(grep -m1 -iE '^Stable tag:' "$readme" | sed -E 's/^[^:]*:[[:space:]]*//' | trim || true)

echo "Release tag: ${tag}"
echo "Version header (${main}): ${header:-<missing>}"
echo "Stable tag (${readme}): ${stable:-<missing>}"

if [ -z "$header" ] || [ -z "$stable" ]; then
  echo "::error::Version or Stable tag not found."; exit 1
fi
if [ "$tag" != "$header" ] || [ "$tag" != "$stable" ]; then
  echo "::error::Release tag, Version header and Stable tag must be identical (plain version, no 'v')."; exit 1
fi
echo "Versions match."
