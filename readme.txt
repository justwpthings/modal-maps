=== Modal Maps ===
Contributors: justwpthings
Tags: maps, leaflet, directory, geolocation, ajax
Requires at least: 6.2
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.44
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, modal-based map engine for structured listings in WordPress.

== Description ==

Modal Maps is a map-first directory framework designed for structured listings.
It stores data in dedicated tables, supports dynamic listing fields, and renders listings on Leaflet maps using modal popups.

Core highlights:

* Map-only architecture (no single listing frontend pages required)
* Dynamic listing types, sections, and fields
* Bounding-box map queries via AJAX
* Marker clustering support
* Structured filters and search
* CSV export and chunked/resumable CSV import
* Internal taxonomy buckets per listing type (categories, locations, tags)
* Gutenberg block and shortcode support

== Installation ==

1. Upload the `modal-maps` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the Plugins screen in WordPress.
3. Open `Modal Maps` in wp-admin to create listing types, fields, listings, and maps.
4. Insert a map using shortcode: `[modal_maps id="123"]` or the block `modal-maps/map`.

== Frequently Asked Questions ==

= Does this create a custom post type? =

No. Listings are stored in dedicated plugin tables.

= How are map markers fetched? =

Markers are requested through `admin-ajax.php` using viewport bounds and active filters.

= Can I import large CSV files? =

Yes. The plugin supports chunked background CSV importing with progress polling and resumable sessions.

= Are Leaflet assets bundled locally? =

The plugin supports local vendor assets under `assets/frontend/vendor/`. If those files are missing, CDN fallback is used by default and can be disabled with the `mm_allow_external_asset_fallback` filter.

== Changelog ==

= 1.0.44 =
* Cleared remaining PCP warnings for dynamic compatibility-hook wrappers and uninstall cleanup query checks.
* Added targeted static-analysis handling for dynamic placeholder replacement edge case in taxonomy bulk delete matching.
* Kept all legacy `mm_*` hooks functional while using prefixed `modal_maps_*` hooks for standards compliance.

= 1.0.43 =
* Added prefixed hook aliases (`modal_maps_*`) with backward-compatible legacy `mm_*` execution.
* Reworked dynamic `IN (...)` query preparation to use unpacked placeholders for cleaner static analysis.
* Renamed helper and uninstall symbols for stronger plugin-prefix compliance.

= 1.0.42 =
* Hardened request input handling for public and admin AJAX endpoints.
* Added strict table-prefix sanitization in database table name resolution.
* Applied compatibility-safe Plugin Check cleanup for custom-table SQL and hook naming scans.

= 1.0.41 =
* Security and WordPress.org-readiness hardening.
* Frontend map requests now use map-scoped nonces and rate limiting.
* Improved popup HTML sanitization and CSV export cell safety.
* Plugin Check cleanup for SQL prep flow and package metadata consistency.

= 1.0.40 =
* Bundled Leaflet and MarkerCluster vendor assets locally under `assets/frontend/vendor/`.
* Updated frontend enqueue flow to prioritize local bundled assets.
* Kept CDN fallback optional through `mm_allow_external_asset_fallback`.

= 1.0.39 =
* Security hardening for AJAX and CSV import handling.
* Added stricter upload validation and safer import file cleanup.
* Added uninstall cleanup routine for plugin options/transients/user meta.
* Improved map payload input normalization and layout sanitization.
* Added WordPress.org-compatible metadata and repository hygiene files.

= 1.0.38 =
* Modal UX and layout refinement.

== Upgrade Notice ==

= 1.0.44 =
Includes bundled local map assets and safer fallback behavior. Update recommended.
