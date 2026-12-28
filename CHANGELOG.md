# Changelog

All notable changes to Oli Store Locator are documented in this file.

## 0.3.3 — 2026-12-27

### Changed

- WordPress.org preparation: the dealer design preset is now named “Minimal” (value `minimal`). Sites that saved the previous preset key keep the same preset.
- Removed client-specific names from settings labels, documentation and the preset stylesheet name (`public/css/oli-sl-preset-minimal.css`).
- Added direct-access protection to directory `index.php` files and bundled `.l10n.php` translation files.
- Completed French (Canada) and French (France) translations (502 strings each) and refreshed the POT.
- Readme rewritten for WordPress.org (Tested up to 7.2).

## 0.3.2 — 2026-12-24

### Fixed

- On full-page cached sites the nonce printed in the page expired before the cache did, so search failed with 403 for visitors. Public search and autocomplete now check the nonce for logged-in users only (both are read-only).

## 0.3.1 — 2026-12-24

### Fixed

- Dealer mode: a dealer named after an email address is now imported under its city. Before, only search results hid it; the post title, slug and public REST API still exposed the email.

## 0.3.0 — 2026-12-24

### Added

- Dealer sheet compatibility (Settings → Google Sheets): reads a dealer list / StorePoint-style export as-is. Comma-separated brands in the tags column and brand columns (one column per brand) become the category (brand) filter; A&L and S&P are shown as Art & Lutherie and Simon & Patrick.
- In dealer mode, email, rep and customer number columns are never imported, previously stored emails are removed on sync, and emails are stripped from public search results.
- Dealer mode normalizes countries (CA → Canada, USA → United States), websites (adds https://, drops N/A / “NO - …”), phone numbers (trailing “Ext.”), and merges identical duplicate rows, keeping the copy that lists brands.
- Country and province/state drop-down filters (Settings → Search). The region list is limited to the selected country; both filters re-run the search on change.
- “Minimal” design preset (Settings → Design): minimal black-and-white dealer directory layout, brand pills, serif italic dealer names, responsive map/list.
- Minimal preset: French labels on TranslatePress /fr/ pages (including the search placeholder), and brand filters re-run the search on change.
- Filter oli_sl_mapped_rows and oli_sl_dealer_brand_columns.
- Unit tests for the dealer sheet format (tests/fixtures (dealer sheet sample)).

### Fixed

- Minimal preset: brand pills were stacked vertically (the base field column layout); they now sit on one wrapping row.
- Dealer mode: store names and brands containing apostrophes or ampersands were shown double-encoded; public store data is now decoded before the front end escapes it.
- Minimal preset on TranslatePress /fr/: the search placeholder, "All countries" and "All provinces / states" stayed English because TranslatePress had not set its language yet when the shortcode rendered; the /fr/ URL is now checked first, the stored placeholder goes through the label filter, and country names are shown in French (filter values unchanged).
- Address suggestions stayed open over the filters after a search was submitted.
- Google Sheets sync: overlapping batch workers (cron plus a manual run) could replay the same batch and create duplicate stores. Each batch is now claimed with an atomic option mutex; a second worker skips instead of replaying.
- The preset body class is now added only on pages that contain the locator.
- Minimal preset on mobile: a tall, narrow map fitted to all dealers zoomed out to world level and showed grey bands above the tiles; the minimum zoom now keeps the map covered and the view stays within the poles.
- The search radius circle is no longer drawn when the radius is effectively unlimited (5000 km or more), which drew a circle around the whole world.
- Address suggestions could reopen over the filters after a search when the suggestion request was still in flight.
- Minimal preset on TranslatePress /fr/: "All countries" and "All provinces / states" were reset to English by TranslatePress gettext handling when its own translation was empty; these two labels no longer go through gettext.
- "Near me" keeps the current result list when location is denied or blocked, instead of emptying it.
- Dealer mode: a dealer whose name is an email address in the source sheet is shown under its city, and its slug (built from that email) is not exposed.

## 0.2.4 — 2026-10-23

### Fixed

- Google → Leaflet fallback keeps the last search results, origin, and radius, then calls `setMarkers` / `fitBounds` so the map matches the list.
- Leaflet CSS/JS load only on that fallback (or when Leaflet is the chosen provider), not on every Google page.
- The same fallback runs if `maps.googleapis.com` fires `error` or does not become ready within about 8 seconds.

### Documentation / i18n

- External services describe the Leaflet fallback. New strings are in the `.pot` and `fr_CA`.
- `load_plugin_textdomain()` documents why it still runs on WordPress &lt; 6.7.

## 0.2.3 — 2026-10-23

### Fixed

- On WordPress 6.5–6.6, `load_plugin_textdomain()` runs on `init` so bundled `/languages` files (e.g. fr_CA “Toutes les catégories”) load. WordPress 6.7+ still uses automatic loading only.
- Invalid Google Maps API keys trigger `gm_authFailure`: a public message plus Leaflet/OpenStreetMap fallback instead of a blank map.
- Detect columns shows a success status when the sheet CSV is valid.
- A successful address geocode after invalid CSV/metabox coordinates no longer leaves the “not geolocated” warning.

### Documentation

- External services names `googleusercontent.com` as the Sheets published-CSV redirect host.
- Nominatim receives the visitor-typed address/ZIP on public Geocode API searches.

## 0.2.2 — 2026-10-23

### Security

- Latitude/longitude must be numeric, finite, and in range (lat −90…90, lng −180…180) on CSV import, Sheets sync, the store metabox, settings, AJAX, and REST. Invalid values are cleared and the store is not geolocated.
- Search skips stored Inf/NaN coordinates so Haversine never returns HTTP 500.
- Sheets fetch allow-list is only `docs.google.com` and `sheets.googleapis.com` (plain hostnames). `wp_safe_remote_get` follows the published-CSV redirect. Requests send `Oli-Store-Locator/{version}; {site}`.
- An HTML Google sign-in page is treated as a fetch error, not a successful empty sheet.

### Fixed

- Gutenberg blocks no longer send empty attributes that overwrote shortcode defaults (radius 0, missing map).
- Google Maps selected without an API key does not load the Maps JS API; admin notice + Leaflet on the public map.
- Sync Now notices survive the settings redirect. Unknown Status values warn and become draft.

### Documentation

- External services: Nominatim (address, admin/import timing, ToS/privacy), CARTO (`basemaps.cartocdn.com`), OpenTopoMap, custom tile URLs, and `google.com/maps` directions.
- MarkerClustererPlus source: https://github.com/googlemaps/js-markerclustererplus

## 0.2.1 — 2026-10-23

### Packaging

- `.gitattributes` `export-ignore` for `tests/`, `bin/`, `.github/`, `phpcs.xml.dist`, Composer files, and other development paths. The wordpress.org ZIP is `git archive`.

### Security

- Locator theme variables and Custom CSS use `wp_add_inline_style` instead of raw `<style>` tags in `wp_head`.
- Uploaded CSV/JSON files and latitude/longitude inputs are sanitized more strictly.

### Documentation

- `readme.txt` `== External services ==` now states what Google Maps, Google Sheets, and map tiles do, when they run, which data is sent, and links to terms and privacy policies.

### Plugin Check

- Google Sheets host allow-list no longer embeds `googleusercontent.com` literals that Plugin Check treats as CDN offloading.
- CLI `bin/make-php.php` no longer `echo`s an unescaped path (the file is not shipped).

## 0.2.0 — 2026-10-20

### Added

- Settings sections aligned with the free wordpress.org store locator: API, Search, Map, User Experience, Markers, Store Editor, Local Pages, Labels, Tools, plus Design, Import / Export, and Google Sheets.
- Name search, featured stores, category colors, GDPR map consent, hide-map-until-search, hide results list, nearest-location fallback, country filtering, and query-string deep links (`oli_sl_address`, `oli_sl_name`).
- Opening-hours open/closed status, more shortcode attributes, admin bar shortcut, geocode-missing and settings import/export tools.
- Google Sheets sync overlap lock, persistent history (date, added, modified, deleted, errors) with automatic purge.
- Fully configurable map design: tile provider, colors, custom markers, clustering, info-window style, list template, optional custom CSS.

### Security

- `/geocode` requires `manage_options` or the dedicated `oli_sl_geocode` capability (granted to administrators). A REST nonce alone is no longer enough.
- The 10-per-minute per-IP geocode budget (429, `REMOTE_ADDR` only, never `X-Forwarded-For`) applies to every public geocode path, including autocomplete.
- CSV export prefixes formula-like cells (`=`, `+`, `-`, `@`, tab, CR) with an apostrophe; import does the same, including `@`.
- CSV Status accepts only `publish`, `draft`, `pending`, and `private`; anything else becomes draft with a warning.
- Google Sheet URLs are validated (`/spreadsheets/d/…` or a published CSV export) before they are saved.

### Fixed

- “Use my location” now sends the selected radius and draws the radius circle when that option is on.
- `fr_CA` `.l10n.php` is generated from the `.po` and covers the Settings screens plus “All categories”.

## 0.1.1 — 2026-10-20

### Security

- REST `/geocode` requires `manage_options` or a valid `wp_rest` nonce (no public `__return_true`).
- Public address search caches geocode results for 30 days and limits external lookups per IP (filterable).
- CSV import checks `is_uploaded_file`, upload error, max size, and `csv`/`txt` types.
- Google Sheets fetch uses `wp_safe_remote_get` and allows only `docs.google.com`, `sheets.googleapis.com`, and `*.googleusercontent.com`.
- Nominatim never sleeps on public requests; it returns an error (or a cached result from the factory).

### Changed

- Visible text and docs say “OpenStreetMap” instead of “OSM”. The stored Leaflet tile key remains `osm`.
- Added `fr_CA` translations alongside `fr_FR`.

## 0.1.0 — 2026-10-20

### Added

- Store custom post type with address, geocoding, lat/lng override, contact fields, hours, description, thumbnail, categories, and tags.
- Front-end locator with address/ZIP autocomplete, radius, max results, category filters, HTML5 geolocation, directions, clustering, and km/miles.
- Google Maps and Leaflet/OpenStreetMap providers, design settings, live admin preview, custom CSS.
- Shortcodes `[oli_store_locator]`, `[oli_store_address]`, `[oli_store_hours]`, `[oli_store_map]` and matching Gutenberg blocks.
- CSV import/export and Google Sheets sync (public CSV export URL, optional API key, 5/15/hourly/daily WP-Cron).
- REST/AJAX search, result caching, theme-overridable templates, hooks/filters, RTL, EN/FR translations (fr_FR).
- Unit tests for CSV parsing, column mapping, and sync diff; GitHub Actions CI.
