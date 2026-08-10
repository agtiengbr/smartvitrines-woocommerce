#!/usr/bin/env bash
# Publica trunk + tag no SVN do WordPress.org (slug: smartvitrines).
# Requer: subversion, rsync, credenciais em wordpress-svn.txt (não versionado).
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
CREDS="$ROOT/wordpress-svn.txt"
SVN_DIR="${SVN_DIR:-$ROOT/../svn-smartvitrines}"
VERSION="$(grep -E '^\s*\*\s*Version:' "$ROOT/smartvitrines.php" | head -1 | sed -E 's/.*Version:\s*//')"

if [[ ! -f "$CREDS" ]]; then
  echo "Missing $CREDS" >&2
  exit 1
fi

SVN_USER=$(grep '^u:' "$CREDS" | awk '{print $2}')
SVN_PASS=$(grep '^p:' "$CREDS" | awk '{print $2}')

if ! command -v svn >/dev/null; then
  echo "Install subversion: sudo apt install subversion" >&2
  exit 1
fi

if [[ ! -d "$SVN_DIR/.svn" ]]; then
  svn co --username "$SVN_USER" --password "$SVN_PASS" --no-auth-cache \
    https://plugins.svn.wordpress.org/smartvitrines "$SVN_DIR"
fi

cd "$SVN_DIR"
mkdir -p trunk assets

rsync -a --delete \
  --exclude='.git' --exclude='.github' --exclude='dist' \
  --exclude='wporg-assets' --exclude='WORDPRESS-ORG.md' --exclude='GITHUB.md' \
  --exclude='wordpress-svn.txt' --exclude='.gitignore' --exclude='.gitattributes' \
  "$ROOT/" ./trunk/

cp "$ROOT/wporg-assets/"*.png ./assets/

svn add trunk/* assets/* --force 2>/dev/null || true

if [[ ! -d "tags/$VERSION" ]]; then
  svn cp trunk "tags/$VERSION"
fi

echo "=== svn status (review) ==="
svn status

read -r -p "Commit release $VERSION to WordPress.org SVN? [y/N] " ans
[[ "$ans" == "y" || "$ans" == "Y" ]] || exit 0

svn ci -m "Release $VERSION" --username "$SVN_USER" --password "$SVN_PASS" --no-auth-cache
echo "Done: https://wordpress.org/plugins/smartvitrines/"
