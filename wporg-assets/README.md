# WordPress.org listing assets

These files go in the **SVN `/assets` directory** after plugin approval.
They are **not** shipped inside the installable plugin ZIP.

| File | Purpose |
|------|---------|
| `icon-128x128.png` / `icon-256x256.png` | Directory icon |
| `banner-772x250.png` / `banner-1544x500.png` | Header banner (1x / 2x) |
| `screenshot-1.png` | Settings (keys) — caption in `readme.txt` |
| `screenshot-2.png` | Product page recommendations |
| `screenshot-3.png` | Cart cross-sell recommendations |

Captions must stay in sync with `== Screenshots ==` in `readme.txt`.

## Publish to SVN

```bash
svn co https://plugins.svn.wordpress.org/smartvitrines svn-smartvitrines
cp wporg-assets/* svn-smartvitrines/assets/
cd svn-smartvitrines
svn add assets/*
svn ci -m "Add directory assets (icon, banner, screenshots)"
```
