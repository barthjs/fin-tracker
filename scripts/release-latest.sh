#!/usr/bin/env bash

set -euo pipefail

# Prints RELEASE_IS_LATEST=true if the tag is the highest stable version,
# and RELEASE_IS_LATEST_MAJOR=true if it is the highest one of its major version.
#
# Usage: release-latest.sh <tag>

TAG="${1:?tag required}"

# is_highest reports whether the tag is the highest stable version among the tags that match the pattern.
is_highest() {
  local highest
  highest=$(git tag --list "$1" | grep -E '^v[0-9]+\.[0-9]+\.[0-9]+$' | sort -V | tail -n 1)
  [ "$highest" = "$TAG" ]
}

if is_highest 'v*'; then
  echo "RELEASE_IS_LATEST=true"
fi

if is_highest "${TAG%%.*}.*"; then
  echo "RELEASE_IS_LATEST_MAJOR=true"
fi
