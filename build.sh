#!/usr/bin/env bash
#
# Builds a release of the TA Elektro theme.
#
# Produces two files in dist/:
#   taelektro.zip   the theme, with "taelektro" as the archive's ROOT FOLDER
#   update.json     the manifest WordPress reads via the Update URI header
#
# The archive is built with `git archive`, for three reasons:
#   * it writes forward-slash entry names. Windows PowerShell's Compress-Archive
#     writes BACKSLASHES, which a Linux host extracts as a single file literally
#     named "taelektro\functions.php" instead of a directory — the theme install
#     silently produces garbage.
#   * --prefix gives the correct root folder. GitHub's own release zips unpack to
#     "repo-name-tag/", which WordPress installs as a SECOND theme instead of
#     updating this one. Always attach THIS zip as the release asset.
#   * it archives the committed tree, so a release can never contain a stray
#     uncommitted edit. Files marked export-ignore in .gitattributes are omitted.
#
# The version and repository both come from style.css, so there is one source of
# truth and update.json can never disagree with the theme.
#
# Usage:  bash build.sh [ref]        (ref defaults to HEAD)

set -euo pipefail

cd "$(dirname "$0")"
SLUG="taelektro"
REF="${1:-HEAD}"

# ---------------------------------------------------------------- read header --
hdr() { grep -m1 "^$1:" style.css | sed "s/^$1:[[:space:]]*//" | tr -d '\r'; }

VERSION="$(hdr 'Version')"
UPDATE_URI="$(hdr 'Update URI')"
TESTED="$(hdr 'Tested up to')"
REQ_PHP="$(hdr 'Requires PHP')"

[ -n "$VERSION" ]    || { echo "no Version in style.css"; exit 1; }
[ -n "$UPDATE_URI" ] || { echo "no Update URI in style.css"; exit 1; }

case "$UPDATE_URI" in
  *YOUR-GITHUB-USER*)
    echo "!! style.css still has the placeholder owner in Update URI."
    exit 1;;
esac

# https://raw.githubusercontent.com/OWNER/REPO/main/update.json -> OWNER, REPO
OWNER="$(printf '%s' "$UPDATE_URI" | awk -F/ '{print $4}')"
REPO="$(printf  '%s' "$UPDATE_URI" | awk -F/ '{print $5}')"
[ -n "$OWNER" ] && [ -n "$REPO" ] || { echo "cannot read owner/repo from Update URI"; exit 1; }

PACKAGE="https://github.com/$OWNER/$REPO/releases/download/v$VERSION/$SLUG.zip"
RELEASES="https://github.com/$OWNER/$REPO/releases"

echo "theme      $SLUG $VERSION"
echo "repository $OWNER/$REPO"
echo "ref        $REF"

# ----------------------------------------------------------------- build zip --
git rev-parse --git-dir >/dev/null 2>&1 || { echo "not a git repository"; exit 1; }

if ! git diff --quiet HEAD -- 2>/dev/null; then
  echo "note       uncommitted changes are NOT included; building from $REF"
fi

rm -rf dist
mkdir -p dist
git archive --format=zip --prefix="$SLUG/" -o "dist/$SLUG.zip" "$REF"

# A wrong separator here would break the install silently on the live host, so
# assert it rather than assume it.
if command -v unzip >/dev/null 2>&1; then
  if unzip -l "dist/$SLUG.zip" | grep -q '\\'; then
    echo "!! archive contains backslash separators"; exit 1
  fi
fi

ENTRIES="$(git archive --format=tar --prefix="$SLUG/" "$REF" | tar -t 2>/dev/null | wc -l | tr -d ' ')"
echo "zip        dist/$SLUG.zip ($(du -k "dist/$SLUG.zip" | cut -f1) KB, $ENTRIES entries)"

# ------------------------------------------------------------ write manifest --
cat > dist/update.json <<JSON
{
  "name": "TA Elektro",
  "slug": "$SLUG",
  "version": "$VERSION",
  "url": "$RELEASES",
  "package": "$PACKAGE",
  "tested": "$TESTED",
  "requires_php": "$REQ_PHP"
}
JSON
echo "manifest   dist/update.json"

cat <<NEXT

Next:
  1. bump Version in style.css, commit
  2. gh release create v$VERSION dist/$SLUG.zip --title "v$VERSION"
  3. cp dist/update.json update.json && git add update.json \\
       && git commit -m "release $VERSION" && git push

update.json on the default branch is what the site reads, so the release is only
live once that file is pushed. To see it immediately instead of waiting for the
12-hour check:  wp site transient delete update_themes
NEXT
