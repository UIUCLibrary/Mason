#!/bin/sh
# Build a release tarball from a tag: tools/package.sh v0.1.1 [output-dir]
#
# Produces Mason-<tag>.tar.gz and its .sha256. The tarball holds a single
# top-level Mason/ directory, which is the module's identity: Omeka S keys a
# module on its directory name, and the directory must agree with the
# namespace in Module.php. Both are "Mason", so a clone and a release install
# over the same path.
#
# There is no build step: the CSS in asset/css is committed, so git archive
# from the tagged commit is the whole build.
set -eu

tag=${1:?usage: tools/package.sh <tag> [output-dir]}
outdir=${2:-dist}
module=Mason

case "$tag" in
    v[0-9]*.[0-9]*.[0-9]*) ;;
    *) echo "error: tag must look like v0.1.1, got '$tag'" >&2; exit 1 ;;
esac

cd "$(git rev-parse --show-toplevel)"
commit=$(git rev-parse --verify --quiet "refs/tags/$tag^{commit}") || {
    echo "error: tag '$tag' not found" >&2
    exit 1
}

# The tag must agree with config/module.ini, which is what Omeka shows and what
# ansible-nix pins.
ini=$(git show "$commit:config/module.ini")
want=$(printf '%s\n' "$tag" | sed 's/^v//')
have=$(printf '%s\n' "$ini" | sed -n 's/^[[:space:]]*version[[:space:]]*=[[:space:]]*"\{0,1\}\([^"]*\)"\{0,1\}[[:space:]]*$/\1/p')
if [ "$have" != "$want" ]; then
    echo "error: config/module.ini version is '$have' but tag '$tag' expects '$want'" >&2
    exit 1
fi

mkdir -p "$outdir"
file="$module-$tag.tar.gz"
git archive --format=tar --prefix="$module/" "$commit" | gzip -n -9 > "$outdir/$file"
if command -v sha256sum >/dev/null 2>&1; then
    (cd "$outdir" && sha256sum "$file" > "$file.sha256")
else
    (cd "$outdir" && shasum -a 256 "$file" > "$file.sha256")
fi

echo "$outdir/$file"
cat "$outdir/$file.sha256"
