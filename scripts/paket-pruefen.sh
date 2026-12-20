#!/bin/sh
# Checks a finished release ZIP: the right content, and the setup really starts from it.
# Usage: scripts/paket-pruefen.sh malzimail-1.0.0.zip 1.0.0
set -eu
fail() { echo "Package check failed: $1" >&2; exit 1; }
zip=${1:?ZIP file missing}
version=${2:?version missing}
work=$(mktemp -d)
server=
# shellcheck disable=SC2329 # called by the trap
clean() {
  test -z "$server" || { kill "$server"; wait "$server"; } 2>/dev/null || true
  rm -r "$work"
}
trap clean EXIT

unzip -q "$zip" -d "$work"
test "$(ls -A "$work")" = malzimail || fail 'there has to be exactly one folder "malzimail".'
cd "$work/malzimail"

# Complete lists on purpose: a missing file fails just like an extra one.
line() { echo "$1" | tr '\n' ' '; }
same() { test "$2" = "$3" || fail "$1 differ. Expected: $(line "$2")Found: $(line "$3")"; }
sorted() { tr ' ' '\n' | LC_ALL=C sort; }
same 'Top-level entries' "$(echo .htaccess LICENSE THIRD-PARTY-LICENSES.md TRADEMARKS.md VERSION composer.json \
  composer.lock docs migrations public src storage templates vendor | sorted)" "$(find . -mindepth 1 -maxdepth 1 | sed 's|^./||' | sorted)"
same 'Files in storage' "$(echo storage/.htaccess storage/legal/angaben-vorlage.txt | sorted)" \
  "$(find storage ! -type d | sorted)"
same 'Hidden files' "$(echo ./.htaccess ./public/.htaccess ./storage/.htaccess | sorted)" \
  "$(find . -mindepth 1 -name '.*' | sorted)"
# shellcheck disable=SC2016 # PHP variables
same 'Libraries' "$(php -r 'foreach (json_decode(file_get_contents("composer.lock"))->packages as $p) echo "vendor/$p->name\n";' \
  | sorted)" "$(find vendor -mindepth 2 -maxdepth 2 -type d ! -path 'vendor/composer/*' | sorted)"
for library in vendor/*/*/; do
  case $library in vendor/composer/*) continue ;; esac
  ls "$library"LICENSE* >/dev/null 2>&1 || fail "$library has no licence file."
done
for file in public/index.php public/tokens.css public/fonts/poppins/OFL.txt migrations/0001_init.sql docs/rechtstexte.md \
  templates/legal/impressum.php vendor/autoload.php; do
  test -s "$file" || fail "$file is missing."
done
tests=$(find . -type d \( -name tests -o -name Tests -o -name node_modules \))
test -z "$tests" || fail "development files: $tests"
test "$(cat VERSION)" = "$version" || fail "VERSION says $(cat VERSION) instead of $version."

# First step of the setup, with the libraries from the package and nothing else.
# shellcheck disable=SC2016 # PHP variables
port=$(php -r '$s = stream_socket_server("tcp://127.0.0.1:0"); echo substr(strrchr(stream_socket_get_name($s, false), ":"), 1);')
php -S "127.0.0.1:$port" -t public >"$work/server.log" 2>&1 &
server=$!
curl -sSL --retry 50 --retry-delay 0 --retry-max-time 20 --retry-connrefused -o "$work/page.html" \
  "http://127.0.0.1:$port/" 2>"$work/curl.log" || { cat "$work/curl.log" "$work/server.log" >&2; fail 'no answer.'; }
grep -q 'Schritt 1 von 4' "$work/page.html" || { cat "$work/page.html" >&2; fail 'the setup does not start.'; }
test ! -s storage/error.log || { cat storage/error.log >&2; fail 'the setup reports errors.'; }
echo "Package check passed: $(find . ! -type d ! -path './storage/error.log' | wc -l | tr -d ' ') files, setup starts."
