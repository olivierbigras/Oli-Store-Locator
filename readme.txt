=== Oli Store Locator ===
Contributors: bigrat95
Donate link: https://olivierbigras.com/
Tags: store locator, dealer locator, google maps, interactive map, locations
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Store locator and dealer locator with an interactive map (Google Maps or OpenStreetMap), radius search, filters and Google Sheets sync.

== Description ==

**Oli Store Locator** adds a fast, searchable **store locator** or **dealer locator** to your WordPress site. Visitors type an address, a city or a ZIP / postal code, pick a **search radius**, and see the nearest **locations** on an **interactive map** with distance, opening hours, phone and directions.

Use **Google Maps** when you have an API key, or the free **Leaflet / OpenStreetMap** map with no key and no billing account. Stores are managed as a simple custom post type, imported from a CSV file, or kept in sync automatically from a **Google Sheet**.

Whether you run a retail chain, a restaurant group, a network of dealers or distributors, or a directory of clinics, Oli Store Locator gives you a clean store finder that you can style to match your theme.

= Store locator features =

* **Address, city or ZIP search** with optional autocomplete and a "Use my location" button.
* **Radius search**: configurable radius choices (for example 10, 25, 50, 100 km or miles), results sorted by distance.
* **Interactive map** with markers, marker clustering, custom marker icons, start location and zoom.
* **Result list** below or beside the map, with distance, address, phone, email, website, opening hours and a directions link.
* **Filters** by category / brand, country and province / state.
* **Store name search** and deep links (`?oli_sl_address=`) to pre-fill a search.
* Distance in **kilometres or miles**.
* "Open now" status from structured opening hours.

= Dealer locator features =

* Dealer sheet compatibility: import a dealer / StorePoint-style export with brand columns as-is.
* Brand pills and category filters that re-run the search.
* Private columns (email, rep, customer number) are never imported.
* A minimal black-and-white design preset for dealer directories, with French labels on TranslatePress `/fr/` pages.

= Manage your locations =

* Custom post type **Stores** with address, city, province / state, postal code and country.
* Geocode with the Google Geocoding API or free Nominatim (OpenStreetMap), with 1 request/second rate limiting.
* Manual latitude / longitude override.
* Phone, fax, email, website, opening hours (free text or day-by-day dropdowns).
* Description, featured image or image URL, featured stores.
* Categories (optional marker icon and colour per category) and tags.
* Optional public single-store pages with a configurable slug.
* CSV import and export.

= Google Sheets sync =

Paste a sheet shared as "anyone with the link can view". The plugin reads the public CSV export:

`https://docs.google.com/spreadsheets/d/{ID}/export?format=csv&gid={GID}`

No Google login is required. An optional Sheets API key is available when the public CSV export is blocked.

* Auto-detect columns (name, address, city, province / state, postal code, country, phone, email, website, hours, category, lat, lng, description, image, ID).
* Sync every 5 minutes, 15 minutes, hourly or daily with WP-Cron.
* Save & Start Sync, Sync Now, Pause / Resume, Remove Sync.
* Status panel with created, updated, deleted and skipped counts, plus an error log.
* Idempotent matching on an ID column, otherwise on name + address.
* Geocodes only when the address changed, in batches to avoid timeouts.
* Optional draft or trash for stores removed from the sheet.

= Design and customization =

* Google Maps style presets or custom JSON styles.
* Leaflet tile providers: OpenStreetMap, CARTO, OpenTopoMap or a custom tile URL.
* Colours for primary elements, buttons, text, list hover and clusters.
* Custom marker upload, map height and width, mobile layout, custom CSS.
* Live colour preview in the admin.
* Theme-overridable templates in `yourtheme/oli-store-locator/`.

= Developer friendly =

* Shortcodes: `[oli_store_locator]`, `[oli_store_address]`, `[oli_store_hours]`, `[oli_store_map]`, plus Gutenberg blocks.
* AJAX and REST search (`/wp-json/oli-store-locator/v1/search`) with optional result caching.
* Works on full-page cached sites.
* Hooks and filters (`oli_sl_*`), RTL styles.
* Translations included for French (Canada) and French (France); WPML and TranslatePress friendly.
* Optional consent notice before the map loads.

= Privacy =

Oli Store Locator does not track visitors and shows no ads or upsells. External map and geocoding services are only contacted when the matching feature is used. See **External services** below.

== External services ==

This plugin does not track visitors and does not include upsells. It only contacts the services below, and only when the matching setting or feature is used. Leaflet, Leaflet.markercluster, and MarkerClustererPlus are bundled locally. The minified MarkerClustererPlus script is `assets/vendor/markerclusterer/index.min.js`; its source is [googlemaps/js-markerclustererplus](https://github.com/googlemaps/js-markerclustererplus).

= Google Maps (JavaScript, Geocoding, Places) =

* What: optional Google Maps JavaScript API (map, Places autocomplete, Directions) and server-side Geocoding / Places Autocomplete.
* When: only if Map provider or Geocoding is set to Google. The browser loads `https://maps.googleapis.com/maps/api/js` on locator pages. The server calls `https://maps.googleapis.com/maps/api/geocode/json` and `https://maps.googleapis.com/maps/api/place/autocomplete/json` when an address is geocoded or autocompleted. If the key is invalid (`gm_authFailure`), the script fails, or Google does not load within about 8 seconds, the public map falls back to the bundled Leaflet/OpenStreetMap tiles (Leaflet is loaded only then) and shows a message. Existing search results are redrawn on the Leaflet map.
* Data sent: the API key you configure; search addresses or coordinates; the visitor's IP as seen by Google when the JS API loads. No store owner account data is sent.
* Terms: [Google Maps Platform Terms](https://cloud.google.com/maps-platform/terms), [Geocoding policies](https://developers.google.com/maps/documentation/geocoding/policies).
* Privacy: [Google Privacy Policy](https://policies.google.com/privacy).

= Google Sheets (published CSV, optional API) =

* What: import / scheduled sync of store rows from a spreadsheet you paste.
* When: when an administrator saves a sheet URL, clicks Detect columns / Sync, or a WP-Cron sync runs. The server uses `wp_safe_remote_get` on `https://docs.google.com/spreadsheets/d/{ID}/export?format=csv` (or a published CSV URL). WordPress follows the HTTPS redirect from that URL to `*.googleusercontent.com` (Google's download host). If you enter a Sheets API key, the plugin also calls `https://sheets.googleapis.com/v4/spreadsheets/`. Requests send a plugin User-Agent (`Oli-Store-Locator/{version}; {site URL}`).
* Data sent: the sheet ID / gid from the URL you entered, and the optional API key. No visitor data is sent. The sheet must be shared as "anyone with the link can view" (or reachable with the key).
* Terms: [Google Terms of Service](https://policies.google.com/terms), [Google APIs Terms](https://developers.google.com/terms).
* Privacy: [Google Privacy Policy](https://policies.google.com/privacy).

= Nominatim (OpenStreetMap geocoding) =

* What: free server-side geocoding and reverse lookup when Geocoding is set to Nominatim.
* When: an administrator looks up coordinates from a store address; CSV import / Sheets sync geocodes a row that has no valid latitude/longitude; an admin tool geocodes missing stores; and, when Geocoding is Nominatim and Search method is Geocode API, a visitor search by address or ZIP (the typed query is geocoded so nearby stores can be ranked). Public visitor searches use cached results and a per-IP limit; they do not sleep on Nominatim.
* Data sent: the address string — a store address on admin/import, or the address/ZIP the visitor typed on a public search — plus the plugin User-Agent (plugin name/version and site URL) to `https://nominatim.openstreetmap.org/`. No visitor account data is sent.
* Terms: [Nominatim usage policy](https://operations.osmfoundation.org/policies/nominatim/).
* Privacy: [OSMF Privacy Policy](https://wiki.osmfoundation.org/wiki/Privacy_Policy).

= Map tiles (OpenStreetMap, CARTO, OpenTopoMap, or custom URL) =

* What: raster map tiles for the free Leaflet map.
* When: on locator pages when Map provider is Leaflet, when Google was selected without an API key, or after the public Leaflet fallback when Google Maps fails to load, and the visitor loads the map (or after GDPR consent, if that option is on).
* Data sent: tile x/y/z coordinates and the visitor's IP to the tile host. No store form data is sent.
* OpenStreetMap (`https://{s}.tile.openstreetmap.org/`): [OSMF Terms of Use](https://wiki.osmfoundation.org/wiki/Terms_of_Use). Privacy: [OSMF Privacy Policy](https://wiki.osmfoundation.org/wiki/Privacy_Policy).
* CARTO (`https://{s}.basemaps.cartocdn.com/`): [CARTO terms](https://carto.com/legal/), [CARTO privacy](https://carto.com/privacy/).
* OpenTopoMap (`https://{s}.tile.opentopomap.org/`): [OpenTopoMap](https://opentopomap.org/), [OpenTopoMap licence / terms](https://opentopomap.org/about), [OSMF Privacy Policy](https://wiki.osmfoundation.org/wiki/Privacy_Policy).
* Custom tile URL: if you enter a custom HTTPS tile template under Settings → Map, the visitor's browser requests tiles from that host. Data sent is the tile x/y/z path and the visitor's IP. Use a host whose terms and privacy policy you accept.

= Google Maps directions links =

* What: "Get directions" opens `https://www.google.com/maps/dir/` with the store coordinates as the destination. In-map directions (Google Maps provider + key only) use the Google Directions service in the browser.
* When: the visitor clicks the directions link (or an in-map route) on a locator result.
* Data sent: destination latitude/longitude (and, for in-map directions, the origin the visitor chose). Google also sees the visitor's IP.
* Terms: [Google Maps Platform Terms](https://cloud.google.com/maps-platform/terms). Privacy: [Google Privacy Policy](https://policies.google.com/privacy).

== Installation ==

1. Upload the `oli-store-locator` folder to `/wp-content/plugins/`, or install the ZIP from Plugins → Add New.
2. Activate the plugin.
3. Go to Stores → Settings. For a free setup, keep Map provider = Leaflet and Geocoding = Nominatim. To use Google Maps, paste your Google Maps API key.
4. Add stores under Stores → Add New, or import a CSV / start a Google Sheets sync.
5. Place `[oli_store_locator]` on a page (or add the Store Locator block).

== Frequently Asked Questions ==

= Do I need a Google Maps API key? =

No. The Leaflet map with OpenStreetMap tiles and Nominatim geocoding works without any key. Google Maps, Google geocoding, Places autocomplete and in-map directions need a Google Maps API key.

= Can I use it as a dealer locator? =

Yes. Enable dealer sheet compatibility to import a dealer export with brand columns, and choose the Minimal design preset for a clean dealer directory with brand filters.

= Can visitors search by radius? =

Yes. Visitors can choose a search radius, and results are sorted by distance in kilometres or miles. You choose which radius values are offered.

= Can I keep my locations in a Google Sheet? =

Yes. Share the sheet with "anyone with the link can view", paste the URL on Stores → Settings → Google Sheets, detect columns, then Save & Start Sync. The plugin then syncs on the schedule you choose.

= Why is a 5-minute sync late? =

WP-Cron runs when someone visits the site. If `DISABLE_WP_CRON` is defined, call `wp-cron.php` from a server cron every 5 minutes.

= Does it work with caching plugins? =

Yes. Search and autocomplete keep working for visitors on full-page cached pages.

= Can I override templates? =

Yes. Copy files from `templates/` to `yourtheme/oli-store-locator/` and edit them there.

= Is it translated? =

French (Canada) and French (France) translations are included, and the plugin is compatible with WPML and TranslatePress.

== Screenshots ==

1. Store locator with interactive map, radius search and result list.
2. Dealer directory with the Minimal design preset and brand filters.
3. Store editor with address, coordinates, contact details and opening hours.
4. Settings: map provider, search options and design.
5. Google Sheets sync status and log.

== Changelog ==

= 0.3.3 =
* WordPress.org preparation: the dealer design preset is now named "Minimal" (sites that saved the previous preset key keep it).
* Removed client-specific names from settings labels, documentation and stylesheet names.
* Added direct-access protection to directory index files and translation files.
* Readme rewritten for WordPress.org with Tested up to 7.2.

= 0.3.2 =
* Search and autocomplete keep working for visitors on fully cached pages: the nonce is now checked for logged-in users only.

= 0.3.1 =
* Dealer mode: a dealer named after an email address is imported under its city, so the email never appears in the title, slug or REST API.

= 0.3.0 =
* Dealer sheet compatibility for dealer / StorePoint-style exports: comma-separated brands and brand columns become the brand filter; email, rep and customer number are never imported.
* Country and province/state filters.
* Minimal design preset for dealer directories, with French labels on TranslatePress /fr/ pages.
* Fixes: brand pills layout, double-encoded names, French placeholder and country labels, and an atomic lock so overlapping sync batches cannot create duplicate stores.

= 0.2.4 =
* After a Google → Leaflet fallback, redraw the last search markers and fit bounds.
* Load Leaflet only when falling back from Google (or when Leaflet is the provider).
* Same fallback if the Maps script errors or does not load within about 8 seconds.
* fr_CA strings for the fallback message and Detect columns success.

= 0.2.3 =
* Load bundled translations with `load_plugin_textdomain()` on WordPress 6.5–6.6 (automatic from 6.7).
* Show a message and Leaflet fallback when Google Maps reports `gm_authFailure`.
* Detect columns reports success for a valid sheet CSV. Clear the "not geolocated" warning after a successful geocode.
* Document `googleusercontent.com` Sheets redirects and visitor addresses sent to Nominatim on search.

= 0.2.2 =
* Reject non-numeric, non-finite, and out-of-range coordinates on import, Sheets sync, metabox, AJAX, and REST.
* Empty Gutenberg block attributes no longer overwrite shortcode defaults (radius, map height).
* Google Maps without an API key falls back to Leaflet and shows an admin notice.
* Document Nominatim, CARTO, OpenTopoMap, custom tiles, and Google directions in External services.
* Treat a Google sign-in HTML response as a Sheets error. Show Sync Now and unknown-status notices.

= 0.2.1 =
* Exclude tests, bin, phpcs, GitHub workflows, and Composer files from the distribution ZIP.
* Move locator CSS variables and custom CSS to `wp_add_inline_style`.
* Document Google Maps, Google Sheets, and map tile services (what, when, data, terms, privacy).
* Tighten sanitization of uploads and coordinates. Plugin Check Offloading false positives on Sheets host checks removed.

= 0.2.0 =
* Settings screens match the free wordpress.org locator sections (API, Search, Map, User Experience, Markers, Store Editor, Local Pages, Labels, Tools).
* Featured stores, category colors, name search, GDPR consent, and more shortcode attributes.
* Google Sheets sync history with automatic purge and an overlap lock.
* Configurable map design: tiles, colors, markers, clustering, info window, list template, custom CSS.
* /geocode requires a capability (not a nonce alone). Public geocode and autocomplete share a per-IP limit. CSV formula cells and Status values are sanitized. Sheet URLs are validated before save.

= 0.1.1 =
* Restrict the REST /geocode route to administrators or a valid wp_rest nonce.
* Cache public geocoding for 30 days and limit external lookups per IP.
* Validate CSV uploads and only fetch Google Sheets from allowed hosts.
* Add French (Canada) translations and write OpenStreetMap in full in visible text.

= 0.1.0 =
* Initial release.

== Upgrade Notice ==

= 0.3.3 =
WordPress.org preparation and a neutral name for the dealer design preset. Settings are unchanged.

= 0.3.2 =
Search works again for visitors on fully cached pages.
