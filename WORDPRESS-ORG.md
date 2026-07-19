# WordPress.org — publication checklist

Target: [Plugin Directory](https://wordpress.org/plugins/) (not WooCommerce.com Marketplace).

Slug preference: **`smartvitrines`** (available as of prep — API returned “Plugin not found”). Fallback: `agti-smartvitrines`.

## Before you submit

1. WordPress.org account with a regularly checked **company email** (AGTI).
2. Whitelist `plugins@wordpress.org`.
3. Set `Contributors:` in `readme.txt` to your **WordPress.org username** (case-sensitive). Current placeholder: `agti` — change if the username differs.
4. Validate readme: https://wordpress.org/plugins/developers/readme-validator/
5. Installable ZIP ready: `dist/smartvitrines-1.0.0.zip` (excludes `wporg-assets/`, `.git`, docs-only files).
6. **Plugin Check** (required checkbox on the submission form) — already run; see below.

## Plugin Check (done)

Official [Plugin Check](https://wordpress.org/plugins/plugin-check/) via WP-CLI on the Woo harness (`woocommerce-smartvitrines`, port 8098):

```bash
docker compose run --rm wpcli plugin check smartvitrines \
  --exclude-files=.gitignore,.gitattributes,GITHUB.md,WORDPRESS-ORG.md \
  --exclude-directories=dist,wporg-assets,.github \
  --slug=smartvitrines --format=table --mode=new

# With runtime loader:
docker compose run --rm wpcli plugin check smartvitrines \
  --exclude-files=.gitignore,.gitattributes,GITHUB.md,WORDPRESS-ORG.md \
  --exclude-directories=dist,wporg-assets,.github \
  --slug=smartvitrines --format=table --mode=new \
  --require=./wp-content/plugins/plugin-check/cli.php
```

**Result:** `Success: Checks complete. No errors found.` (static + runtime; also verified on the extracted submission ZIP with `--slug=smartvitrines`).

Fixes applied for Plugin Check:

- Removed discouraged `load_plugin_textdomain()` (WP.org auto-loads the text domain).
- Prefixed template locals as `$smartvitrines_*`.
- Submission ZIP omits `.git*`, `.github`, `dist/`, `wporg-assets/`, maintainer markdown.

You can tick the submission checkbox. Reports saved under `/tmp/plugin-check-final.txt` and `/tmp/plugin-check-zip-extract.txt` on the build machine.

## Submit

1. Open https://wordpress.org/plugins/developers/add/
2. Upload `dist/smartvitrines-1.0.0.zip` and a short description of what the plugin does (SaaS recommendations for WooCommerce; account required; free tier).
3. Wait for Plugins Team review (often a few business days). Address any feedback.

## After approval (SVN)

```bash
svn co https://plugins.svn.wordpress.org/smartvitrines svn-smartvitrines
cd svn-smartvitrines

# Code → trunk (flat: smartvitrines.php at trunk root, not nested folder)
rsync -a --delete \
  --exclude='.git' --exclude='dist' --exclude='wporg-assets' \
  --exclude='WORDPRESS-ORG.md' --exclude='GITHUB.md' \
  /path/to/smartvitrines-woocommerce/ ./trunk/

svn add trunk/* --force
svn cp trunk tags/1.0.0
cp /path/to/smartvitrines-woocommerce/wporg-assets/* ./assets/
svn add assets/* --force
svn ci -m "Initial release 1.0.0 + directory assets"
```

Confirm listing: https://wordpress.org/plugins/smartvitrines/

## Assets note

`wporg-assets/` is for SVN `/assets` only. Do **not** put those PNGs inside the installable ZIP.

Screenshots 1–3 captions live in `readme.txt` under `== Screenshots ==`.

## Security preflight (done in prep)

- Settings API + `settings_fields` nonces
- REST `GET /wp-json/smartvitrines/v1/order/{id}` requires `Authorization: Bearer {secret_key}` (`hash_equals`); empty secret → deny
- Order export has no customer PII
- Front SDK / API calls only after Public Key is saved
- Local SDK file (no third-party JS CDN for the tracker)
- PHP `php -l` clean on plugin sources

Optional: run [Plugin Check](https://wordpress.org/plugins/plugin-check/) on a local WP after install of the ZIP.

## Rebuild ZIP

From repo root:

```bash
rm -rf /tmp/smartvitrines-zip && mkdir -p /tmp/smartvitrines-zip/smartvitrines
rsync -a \
  --exclude='.git' --exclude='.github' --exclude='dist' --exclude='wporg-assets' \
  --exclude='WORDPRESS-ORG.md' --exclude='GITHUB.md' \
  --exclude='*.zip' --exclude='.gitignore' --exclude='.gitattributes' \
  ./ /tmp/smartvitrines-zip/smartvitrines/
python3 -c "
import zipfile
from pathlib import Path
src=Path('/tmp/smartvitrines-zip/smartvitrines')
out=Path('dist/smartvitrines-1.0.0.zip')
out.parent.mkdir(exist_ok=True)
with zipfile.ZipFile(out,'w',zipfile.ZIP_DEFLATED) as z:
    for p in src.rglob('*'):
        if p.is_file():
            z.write(p, Path('smartvitrines')/p.relative_to(src))
print(out, out.stat().st_size)
"
```
