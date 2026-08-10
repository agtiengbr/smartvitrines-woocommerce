#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
VERSION="$(grep -E '^\s*\*\s*Version:' "$ROOT/smartvitrines.php" | head -1 | sed -E 's/.*Version:\s*//')"
STAGING="/tmp/smartvitrines-zip/smartvitrines"
OUT="$ROOT/dist/smartvitrines-${VERSION}.zip"

rm -rf /tmp/smartvitrines-zip
mkdir -p "$STAGING" "$ROOT/dist"

rsync -a \
  --exclude='.git' --exclude='.github' --exclude='dist' \
  --exclude='wporg-assets' --exclude='WORDPRESS-ORG.md' --exclude='GITHUB.md' \
  --exclude='wordpress-svn.txt' --exclude='*.zip' \
  --exclude='.gitignore' --exclude='.gitattributes' \
  "$ROOT/" "$STAGING/"

python3 - "$STAGING" "$OUT" <<'PY'
import sys, zipfile
from pathlib import Path
src, out = Path(sys.argv[1]), Path(sys.argv[2])
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
    for p in sorted(src.rglob("*")):
        if p.is_file():
            z.write(p, Path("smartvitrines") / p.relative_to(src))
print(f"Built {out} ({out.stat().st_size} bytes)")
PY
