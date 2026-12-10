# Page Link References for ACF

`readme.txt` is the WordPress.org page and user documentation. This file is the developer notes.

Links to this site's pages and posts follow the page. A slug change, a moved site or a switch between `http` and `https` no longer leaves frozen addresses behind. Editors see no new fields.

## Tour

**Tools → Page links (ACF)** lists every ACF link value and menu item. Here one link was saved before the plugin was active, as a full `http://` address:

![Before: one internal link without a reference](.wordpress-org/screenshot-1.png)

**Update all references** stores it as a reference to the page. It now renders root-relative and follows the page:

![After: every internal link is a reference](.wordpress-org/screenshot-2.png)

Page and post items in Appearance → Menus get an optional **Anchor**, so a menu item can open a section of a page and still follow the page:

![The Anchor field on a menu item](.wordpress-org/screenshot-3.png)

## Scheme rule

- Link to a page, post or media item **by reference** (its ID), never by a frozen address.
- Rendered internal links are **root-relative**: `/path/`, `/path/#anchor`.
- Where this site's address must be stored as a string (rich text, settings), use `//host/...`. Use `https://` only where `//` cannot work (for example structured data). Never store `http://`.

## What it does

- **ACF Link fields** (`acf/update_value/type=link`, `acf/load_value/type=link`): when ACF saves a link to a post of any type on this site (same host or root-relative; resolved with `url_to_postid()`, the front page and `get_page_by_path()`), it adds `post_id` and `fragment` (`?query#anchor`) **inside the same array** and stores `url` root-relative. When ACF loads the field, `url` becomes the post's current permalink, root-relative, plus the fragment. `get_field()`, `get_sub_field()`, Oxygen's ACF bindings and the Dynamic Elements for Oxygen link elements get the usual `{title, url, target}`, with return format `url` too. A trashed or deleted target keeps the stored address. External, `mailto:`, `tel:` and `#anchor` links are stored as typed.
- **Menus:** page and post items already reference their object. Each such item gets an **Anchor (optional)** field in Appearance → Menus (meta `_plrefs_anchor`), appended at render. On the front end, post and term item addresses are root-relative. Section links lose `current-menu-item`, `current_page_item` and `aria-current`, so only the page itself is highlighted.
- **Scan and update**, one engine (`includes/engine.php`) with two front ends:
  - **Tools → Page links (ACF)** (one page, `manage_options`): every ACF link value (post, term and user meta outside revisions, options of any ACF options post ID, top-level fields and group, repeater and flexible rows alike, found through ACF's `_name` → field key rows) and every menu item. Each row shows its location, address and status: *Reference*, *Internal, no reference*, *Target missing*, *Site address without a target*, *External*. You can filter by status, "To update" or *http:// site address*, and by location. **Update all references** (nonce-protected AJAX, 25 rows a batch) adds the missing references and turns custom menu links to this site's pages into page/post items plus anchor. The page also lists stored `http://` site addresses anywhere in posts, meta and options; it never changes them.
  - WP-CLI: `wp page-link-references scan [--status=<status>]` and `wp page-link-references migrate [--dry-run] [--import-anchor-key=<meta_key>]`. `--import-anchor-key` (the admin tool reads the filter `plrefs_import_anchor_meta_key`) imports menu anchors stored under another meta key into this plugin's key.

Danish strings are in `languages/`.

## Limits

- Values written outside ACF (`update_post_meta()`, SQL, a WP Migrate find/replace) get their reference only when resaved or after **Update all references** / `wp page-link-references migrate`.
- Links typed inside rich text (WYSIWYG, post content) are not covered.
- A custom menu link with a `?query` to an internal page stays a custom link: a page item cannot keep the query. It is listed as *Site address without a target*.
- Addresses from other plugins or Oxygen dynamic fields (for example the Post Permalink field in a loop) are rendered by those plugins, absolute with the site address's scheme.

## Uninstall

`uninstall.php` deletes only the menu anchor meta (`_plrefs_anchor`). ACF link values keep their `url`, so they keep working without the plugin; the extra `post_id` and `fragment` keys are ignored by ACF.

## Rollout to an existing site

Install and activate the plugin. Then run **Tools → Page links (ACF) → Update all references**, or `wp page-link-references migrate --dry-run` followed by `wp page-link-references migrate`. Check that "To update" is 0, and look through the *http:// site address* list.

## Automatic tests

`.github/workflows/compat.yml` runs the organisation's shared compatibility workflow ([hginnerup-wordpress/.github](https://github.com/hginnerup-wordpress/.github)):

- **When:** every Monday, on pushes to `main`, on pull requests from branches of this repository (never from forks), and when started by hand under Actions.
- **Weekly:** it compares the newest WordPress with `Tested up to` in `readme.txt`. With nothing new it stops.
- **What:** on a fresh install of the newest WordPress, with the lowest and highest supported PHP: `php -l`, Plugin Check, activation, no PHP warnings or notices from the plugin, and the plugin's own checks in `tests/ci/run.sh`:
- without ACF: the plugin and its Tools page load;
- with ACF Pro and with Secure Custom Fields: a Link field saved with a full URL is stored as a reference, and after the target page's slug changes the link and a menu item with an anchor point to the new address.
- **On a pass with a newer WordPress:** it commits `Tested up to` to `readme.txt` on `main`. When the plugin is on WordPress.org and nothing but `readme.txt` and `.wordpress-org/` changed since the last release, it sends only `readme.txt` (and the assets) to WordPress.org, from the environment `wordpress-org-readme`. Code and versions only change with a release.
- **On a failure:** it opens an issue named after the WordPress version, or updates the open one.

Tests with licensed packages (Oxygen, ACF Pro) need organisation secrets. Without them those tests are skipped with a note, and `Tested up to` stays as it is. The test files in `tests/` are not part of the plugin package.

## Contributing

Bug reports and pull requests are welcome. Please keep the scheme rule above, run `php -l` with PHP 8.1 or newer, and run [Plugin Check](https://wordpress.org/plugins/plugin-check/) before opening a pull request. Translations: update `languages/` from the `.pot`.

Releases are made by the repository owner only: publishing a GitHub release (tag = `Version:` = `Stable tag`, plain `2.0.2`) deploys to WordPress.org after the owner approves it. Contributors and agents prepare the version bump by pull request and never create tags or releases.

## License

GPL-2.0-or-later. See `LICENSE`.
