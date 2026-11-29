#!/usr/bin/env bash
# Cut a release: bump the version, turn the changelog's Unreleased section
# into the new version, commit, and tag it with those notes.
#
# Versions are YEAR.M.P (calendar versioning): P counts releases within the
# month and resets when the month changes, e.g. 2026.11.0, 2026.11.1, 2026.12.0.
# The version lives in two places, always equal after a release:
#   frontend/package.json  (no zero-padded month, so it stays valid semver)
#   backend/config/app.php ('version', sent as the X-App-Version header)
# The app compares them and warns in Settings when they differ.
#
# Usage: scripts/release.sh            # next version
#        scripts/release.sh 2026.11.4  # explicit version
# Then: git push --follow-tags, and deploy (see docs/DEVELOPMENT.md).
set -euo pipefail
cd "$(dirname "$0")/.."

if [[ -n "$(git status --porcelain)" ]]; then
  echo "Working tree has uncommitted changes; commit or stash them first." >&2
  exit 1
fi

# The notes: everything between "## Unreleased" and the next "## " heading.
notes=$(awk '/^## Unreleased[[:space:]]*$/ { found = 1; next } /^## / { if (found) exit } found' CHANGELOG.md)
if [[ -z "$(tr -d '[:space:]' <<<"$notes")" ]]; then
  echo "CHANGELOG.md has nothing under \"## Unreleased\"; add the changes first." >&2
  exit 1
fi

current=$(node -p "require('./frontend/package.json').version")
this_month="$(date +%Y).$(date +%-m)"

if [[ $# -ge 1 ]]; then
  next=$1
elif [[ $current == "$this_month".* ]]; then
  next="$this_month.$(( ${current##*.} + 1 ))"
else
  next="$this_month.0"
fi

if [[ ! $next =~ ^[0-9]{4}\.([1-9]|1[0-2])\.[0-9]+$ ]]; then
  echo "Version must be YEAR.M.P with an unpadded month, e.g. $this_month.0 (got $next)." >&2
  exit 1
fi
if git rev-parse -q --verify "refs/tags/v$next" >/dev/null; then
  echo "Tag v$next already exists." >&2
  exit 1
fi

(cd frontend && npm version "$next" --no-git-tag-version >/dev/null)
sed -i -E "s/^(    'version' => ')[^']*(',)$/\1$next\2/" backend/config/app.php
grep -q "'version' => '$next'," backend/config/app.php || {
  echo "Couldn't update the version in backend/config/app.php." >&2
  exit 1
}

# Keep an empty Unreleased section on top; the old notes become the new version.
heading="## $next · $(date +%F)"
awk -v heading="$heading" '/^## Unreleased[[:space:]]*$/ && !done { print; print ""; print heading; done = 1; next } { print }' \
  CHANGELOG.md > CHANGELOG.md.tmp && mv CHANGELOG.md.tmp CHANGELOG.md

git add frontend/package.json frontend/package-lock.json backend/config/app.php CHANGELOG.md
git commit -q -m "Release v$next"
# Verbatim, or git drops the "### Money" headings as comment lines.
printf 'Release v%s\n%s\n' "$next" "$notes" | git tag -a --cleanup=verbatim "v$next" -F -
echo "Released v$next (was $current). Push with: git push --follow-tags"
