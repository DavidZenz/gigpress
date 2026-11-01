=== GigPress ===
Contributors: mrherbivore
Tags: concerts, events, bands, musicians, tours
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 2.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage and publish live performance schedules with WordPress shortcodes, widgets, feeds, and GigPress CSV tools.

== Description ==

GigPress helps musicians and performers manage shows in WordPress and publish schedules on their websites. GigPress requires WordPress 7.0 or newer and PHP 8.3 or newer.

* Manage artists, venues, tours, and shows from the WordPress admin, then reuse those details for future events.
* Record show dates and times, multi-day events, venue details, admission and price information, ticket links, and notes.
* Publish combined, upcoming, past, or artist-specific listings with the `[gigpress_shows]` shortcode, a widget, or PHP template functions.
* Link a show to a WordPress post and display its details with the related-show tools.
* Provide RSS and iCalendar feeds, show-specific Google Calendar and iCalendar links, and Schema.org/Event structured data.
* Import and export GigPress CSV files using the established 23-column format. Filter exports by artist, tour, and date; matching shows are left unchanged during import.
* Customize show displays with theme templates and CSS without editing plugin files.

== Changelog ==

Earlier release history is available in `changelog.txt`.

= 2.4.0 =

* Harden shortcode sorting, date-menu destinations and output escaping against SQL injection and stored XSS.
* Follow WordPress post capabilities when creating or associating related posts; contributors create drafts.
* Handle named and malformed month/year filters safely on PHP 8.3–8.5, with a labelled date-filter form that works without JavaScript.
* Reject inverted date ranges and report CSV venue conflicts before writing related records. Import results include direct Edit/View links, including past shows.
* Retain data by default when uninstalling. Offer explicit, verified removal and recovery after interrupted cleanup.
* Generate complete feeds before sending success, return non-cacheable errors on failures, and use content-based conditional responses. Fix fractional and daylight-saving RSS offsets.
* Batch unlimited grouped listings: 52 to 3 queries in the measured 500-show fixture.
* Include the separate all-dates calendar with bounded retrieval, optional history limits, stable event identifiers and cancellation status.
* Declare WordPress 7.0+ and PHP 8.3+ requirements, fork update identity, and a clean production package.

= 2.3.12 =

* Fix for bug introduced in last version where some show defaults would not be saved

== Installation ==

1. Upload the `gigpress` directory to `/wp-content/plugins/` on your web server.
2. In WordPress, open **Plugins** and activate GigPress. The GigPress menu will appear in the dashboard.
3. Add `[gigpress_shows]` to a page or post to display a show listing.
4. Alternatively, add the GigPress widget to a widget area and configure its display options.

== Frequently Asked Questions ==

= What versions of WordPress and PHP does GigPress require? =

GigPress requires WordPress 7.0 or newer and PHP 8.3 or newer.

= How do I display my shows? =

Add `[gigpress_shows]` to a page or post, use the GigPress widget, or call a GigPress template function from your theme.

= Can I import shows from another GigPress site? =

Yes. Export the shows as CSV and import the file on the destination site. Keep the 23 column headers and their order unchanged. Matching shows are not overwritten.

= Can I customize the show listing? =

Yes. Use theme templates and CSS to customize the display without editing plugin files.

= How do date filters work? =

Use `[gigpress_shows scope="all" show_menu="monthly"]` for a labelled date form with an explicit Show dates button. It works without JavaScript. `year="2032" month="October"` also accepts numeric months, English month names/abbreviations, and `current`. Sort directions accept ASC or DESC, case-insensitively; unsupported values use the normal scope default. Arrays and malformed values cannot become SQL fragments. Invalid dates produce clear feedback.

The form submits `gigpress_date=2032-10` (or `2032` for yearly menus). Existing `gpy`/`gpm` GET links remain supported. Custom scripts expecting a select containing destination URLs should submit the new form. Menu IDs must use letters, numbers, underscores, periods, colons or hyphens. Menu base URLs must be HTTP(S) or site-relative; unsafe destinations fall back to the current site page.

= Can a label subscribe to past and upcoming shows together? =

Yes. The public `/?feed=gigpress-ical-all` URL includes all non-deleted past, ongoing and future shows, including more than 100. Copy its URL beside the subscription settings in GigPress Settings. It has no authentication and should contain only public information.

The all-dates calendar has its own title, defaulting to the current site title followed by “All dates”. “Past shows to include” limits only the most recently ended shows; blank or 0 includes all history. Future and ongoing shows are always included. RSS and the existing `/?feed=gigpress-ical` retain their upcoming-only limits and optional artist, tour, venue and single-show filters. The all-dates endpoint does not accept those per-entity filters; its history limit is an administrator setting.

No all-dates link is added to the default public footer. `[gigpress_ical_all]` optionally adds a link labelled “Past and upcoming shows”; its `text` attribute changes that label. Manually placed links render regardless of the visible subscription-link setting. Feed discovery follows the RSS discovery setting.

All-dates events use stable IDs and mark cancelled shows with STATUS:CANCELLED. Calendar clients choose their own refresh and cancellation handling; a one-time import does not create an automatically refreshing subscription.

= How are feeds cached? =

GigPress builds each complete response from current data, spooling larger responses to a temporary file. It sends a weak content-based ETag and requires revalidation. A matching If-None-Match returns HTTP 304 without a body. Shows, venues, titles and other relevant output changes change that validator automatically. There is no shared server content cache, expiration job or cache lock. Failed generation returns HTTP 503 with no-store and no partial calendar or validator. External caching plugins and proxies must respect these headers.

= Why did an import report a venue conflict? =

Venues match by name, city and country. If an existing venue has different address, state, postal code, phone or URL values, the row is reported as a conflict before creating records. Blank and nonblank values also differ. Reconcile the CSV with that venue or use a distinct venue name, then retry. Existing records are never overwritten. Imported, duplicate, conflicting, rejected, failed and skipped outcomes are separate; permitted managers can open each imported/duplicate show directly with Edit or View.

CSV exports preserve exact values, including leading zeroes and formula-like text. Import affected spreadsheet columns as Text rather than opening a CSV directly. Keep the 23 headers and UTF-8 encoding for round trips. This is not a universal spreadsheet-safety guarantee.

= What happens when I delete GigPress? =

By default, shows, artists, venues, tours and settings remain for reinstallation. To remove those records permanently, an administrator must first enable “Delete GigPress data when uninstalling” under Advanced settings, then delete the plugin. Back up first. WordPress posts, theme templates and unrelated content are retained. Cleanup is verified and stops on a failure; a recognized recovery journal lets reinstallation rebuild missing plugin tables while preserving remaining records. A small random confirmation guard remains to invalidate old cached confirmations; it contains no show data. Cleanup does not flush unrelated caches. It cannot restore records already intentionally removed; use your backup for that.

== Support ==

For questions, bug reports, feature requests, or contributions, visit the [GigPress GitHub repository](https://github.com/DavidZenz/gigpress).
