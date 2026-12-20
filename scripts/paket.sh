#!/bin/sh
# Builds the ZIP for the GitHub release and its SHA-256 file: everything to upload, nothing else.
# Usage: scripts/paket.sh 1.0.0 [target folder]
set -eu
fail() { echo "$1" >&2; exit 1; }
version=${1:?version missing}
root=$(cd "$(dirname "$0")/.." && pwd)
target=$(cd "${2:-.}" && pwd)
name=malzimail-$version.zip
test -z "$(git -C "$root" status --porcelain)" || fail 'Uncommitted changes.'
test ! -e "$target/$name" || fail "$target/$name exists already."

# The version has to be the same everywhere before anything is built.
package=$(git -C "$root" show HEAD:package.json | sed -n 's/^  "version": "\(.*\)",$/\1/p')
changelog=$(git -C "$root" show HEAD:CHANGELOG.md | sed -n 's/^## \[\([0-9][^]]*\)\].*/\1/p' | head -n 1)
test "$version" = "$package" || fail "Version $version does not match package.json ($package)."
test "$version" = "$changelog" || fail "Version $version does not match the newest entry in CHANGELOG.md ($changelog)."

work=$(mktemp -d)
trap 'rm -r "$work"' EXIT
# Only committed files, so no local access data can slip in.
git -C "$root" archive HEAD server LICENSE TRADEMARKS.md THIRD-PARTY-LICENSES.md docs/installation.md \
  docs/google-einrichtung.md docs/postfach-einrichten.md docs/rechtstexte.md docs/betrieb.md | tar -x -C "$work"
mv "$work/server" "$work/malzimail"
cd "$work"
mv docs LICENSE TRADEMARKS.md THIRD-PARTY-LICENSES.md malzimail/
echo "$version" > malzimail/VERSION
composer install --quiet --no-dev --no-interaction --optimize-autoloader --working-dir=malzimail
rm -r malzimail/tests
rm malzimail/phpunit.xml malzimail/phpstan.neon malzimail/phpcs.xml malzimail/eslint.config.mjs
# Libraries bring their own editor and CI settings, which nobody needs on a web space.
find malzimail/vendor -name '.*' -prune -exec rm -r {} +
zip -qr "$name" malzimail

"$root/scripts/paket-pruefen.sh" "$work/$name" "$version"
shasum -a 256 "$name" > "$name.sha256"
mv "$name" "$name.sha256" "$target/"
echo "$target/$name (commit $(git -C "$root" rev-parse --short HEAD))"
