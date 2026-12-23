=== Page Link References for ACF ===
Contributors: hginnerup
Tags: acf, links, permalinks, menus, migration
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

ACF Link fields and menu links to your own pages follow the page: a new slug, a moved site or a switch to https no longer breaks them.

== Description ==

An ACF Link field stores a frozen address. Rename a page, move the site from staging to live, or switch from http to https, and every link to it still points at the old address.

This plugin stores links to your own pages and posts as references to the page itself, the way WordPress menus already do:

* **ACF Link fields:** when ACF saves a link to a page, post or any public post type on this site, the plugin keeps the page's ID and the part after the address (`#anchor`, `?query`) next to it. When the field is read, the address is rebuilt from the page's current permalink. `get_field()`, `get_sub_field()` and page builders that read ACF get the usual title, URL and target. It works in repeaters, groups, flexible content and options pages.
* **Root-relative addresses:** rendered links to your own pages are `/path/` and `/path/#anchor`, so they work on every domain the site runs on.
* **Menu anchors:** each page and post item in Appearance → Menus gets an optional **Anchor** field, so a menu item can go straight to a section of a page and still follow the page. A section link no longer marks the menu item as the current page.
* **Scan and update tool:** Tools → Page links (ACF) lists every ACF link value and menu item with its status (reference, internal without a reference, target missing, external). One button adds the missing references to existing content and turns custom menu links to your own pages into real page items. It also lists `http://` addresses of your own site stored anywhere in the database, without changing them.
* **WP-CLI:** `wp page-link-references scan` and `wp page-link-references migrate [--dry-run]`.

Editors see no new fields in ACF; links are typed and picked as before. External links, `mailto:`, `tel:` and plain `#anchor` links are stored exactly as typed. If a linked page is trashed or deleted, the link keeps its last address.

Made for Advanced Custom Fields and ACF Pro. Secure Custom Fields uses the same hooks and should work too.

= Development =

Development happens on GitHub: https://github.com/hginnerup-wordpress/page-link-references-for-acf. Bug reports and pull requests are welcome.

== Installation ==

1. Install and activate the plugin. ACF (or ACF Pro, or Secure Custom Fields) must be active for the ACF Link part; menu anchors work without it.
2. Go to Tools → Page links (ACF) and click **Update all references** to convert links saved before the plugin was active. Or run `wp page-link-references migrate --dry-run`, then without `--dry-run`.
3. Check that "To update" shows 0.

== Frequently Asked Questions ==

= What happens if I deactivate or delete the plugin? =

Links keep working. Each ACF link still holds an ordinary address, the one it had when it was last saved or read; ACF ignores the extra reference keys. Deleting the plugin removes only the menu anchors it stored.

= Does it change links inside post content or text editors? =

No. Only ACF Link fields and menu items are covered. Links typed in rich text are left alone.

= I stored menu anchors with another plugin or theme. Can I import them? =

Yes. Name the meta key with the filter `plrefs_import_anchor_meta_key`, or pass `--import-anchor-key=<meta_key>` to `wp page-link-references migrate`. The update moves those anchors into this plugin's field.

= Why are the addresses root-relative? =

So the same stored value works on local, staging and live domains, with http and https. Where an absolute address is required, use WordPress's own functions on the post ID.

== Screenshots ==

1. Tools → Page links (ACF) lists every ACF link value and menu item with its status. One link was saved before the plugin was active, as a full address without a reference.
2. After Update all references, every link to the site's own pages is a reference and renders root-relative, anchor included.
3. The optional Anchor field on a page item in Appearance → Menus.

== Changelog ==

= Unreleased =
* Oxygen 6 and Breakdance: the Post Permalink dynamic field prints a root-relative address on the front end, like menu items and Link fields, so post grids keep working after the site moves. Feeds keep the full address.

= 1.1.1 =
* The admin tool's script is loaded as a file through `wp_enqueue_script()`.
* Menu anchors are saved only with a valid Appearance → Menus nonce.
* WordPress loads the bundled translation itself from version 6.8. Older WordPress shows English until language packs exist.

= 1.1.0 =
* First public release, renamed from ACF Page Link References.
* Menu anchors are stored as `_plrefs_anchor`.
* Importing anchors from another meta key replaces the earlier site-specific option.
* Uninstall removes the stored menu anchors.
