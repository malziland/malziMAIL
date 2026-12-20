#!/bin/sh
# Searches every commit of every branch for passwords and keys.
# Usage: scripts/geheimnisse.sh [path to gitleaks]
set -eu
cd "$(dirname "$0")/.."
# -m: also what only came in with a merge commit.
# Without the whole history the scan would pass without having looked.
test "$(git rev-parse --is-shallow-repository)" = false || { echo 'Incomplete history.' >&2; exit 1; }
"${1:-gitleaks}" git --no-banner --redact --log-opts='--all --full-history -m' .
