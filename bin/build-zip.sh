#!/bin/sh
#
# Build an installable plugin zip in dist/, named for the plugin version,
# e.g. dist/expressbar-1.1.0.zip. Install it under Plugins > Add New >
# Upload Plugin, or unzip it into wp-content/plugins/.
#
# Usage: bin/build-zip.sh [ref]
#
#   ref  the commit, branch or tag to build (default: HEAD). Any earlier
#        version can be rebuilt from its tag, e.g. bin/build-zip.sh v1.0.4
#
# The zip comes from git, not the working folder, so uncommitted edits and
# stray files like .DS_Store never end up in a deploy.

set -eu

cd "$(dirname "$0")/.."

ref="${1:-HEAD}"

version=$(git show "$ref:expressbar/expressbar.php" | sed -n 's/^Version:[[:space:]]*//p' | tr -d '\r')
if [ -z "$version" ]; then
	echo "Couldn't read the Version header from expressbar/expressbar.php at $ref." >&2
	exit 1
fi

commit=$(git rev-parse --short "$ref^{commit}")
out="dist/expressbar-$version.zip"

if [ "$ref" = "HEAD" ] && [ -n "$(git status --porcelain -- expressbar)" ]; then
	echo "Note: expressbar/ has uncommitted changes. They are not in this zip." >&2
fi

action="Built"
if [ -f "$out" ]; then
	action="Replaced"
fi

mkdir -p dist
git archive --format=zip --prefix=expressbar/ -o "$out" "$ref:expressbar"

echo "$action $out (version $version, commit $commit)"
