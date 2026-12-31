=== GigPress ===
Contributors: mrherbivore, DavidZenz
Tags: concerts, events, bands, musicians, tours
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 8.3
Stable tag: 2.11.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage live performance schedules in WordPress. Publish shows with a block, shortcodes, widgets and calendar feeds.

== Description ==

GigPress lets musicians, venues and performers publish a live schedule from WordPress. Add a show once and use it in listings, widgets and calendar feeds.

David Zenz maintains [this independent fork](https://github.com/DavidZenz/gigpress) of Derek Hogue's original plugin. The original project was discontinued and its [WordPress.org listing](https://wordpress.org/plugins/gigpress/) closed on December 27, 2022. Get updates from [GitHub Releases](https://github.com/DavidZenz/gigpress/releases/latest).

* Manage artists, venues, tours, and shows from the WordPress admin, then reuse those details for future events.
* Prepare and preview drafts privately. Publish selected dates together or schedule a shared announcement.
* Schedule presales and general sales for one show or a tour. Preview when visitors can see each ticket link.
* Search across the schedule and review bulk edits or date changes for selected performances.
* Schedule up to 100 independent performances from a list of dates or a weekly pattern.
* Set optional venue and show timezones, preview the local clock and publish the correct calendar time.
* Record show dates and times, multi-day events, venue details, admission and price information, ticket links, and notes.
* Publish listings with the GigPress Shows block, the `[gigpress_shows]` shortcode, a widget or PHP template functions.
* Choose artists, tours and venues by name in the Listing Builder and let visitors filter and share a schedule.
* Link a show to a WordPress post and display its details with the related-show tools.
* Provide RSS and iCalendar feeds, show-specific Google Calendar and iCalendar links, and Schema.org/Event structured data.
* Transfer show timezones in the 24-column CSV or keep using the original 23-column format. Filter exports by artist, tour and date. Matching shows stay unchanged during import.
* Customize show displays with theme templates and CSS without editing plugin files.

== Changelog ==

See the [full changelog](https://github.com/DavidZenz/gigpress/blob/master/changelog.txt) for earlier releases.

= 2.11.0 =

* Announce a show now and open ticket sales later. Set an optional opening or closing time in the box office’s timezone without moving the performance.
* Give presales their own link. Preview each stage privately and choose whether presale switches directly to general sale or ends earlier.
* Schedule a tour at one shared instant or at the same local time in each venue. Review every date before confirming, retry failed changes and undo eligible edits.
* Visitors can check the sale time in their own timezone. Listings, feeds and calendars show only the ticket contacts available for the current stage.
* CSV export previews explain which ticket contacts will be omitted because the file cannot preserve their sale restrictions.
* Back up your files and database before updating from 2.10.0 under Plugins or Network Admin → Plugins. Existing shows keep their times, announcement settings and calendar identities. Ticket schedules are optional.

= 2.10.0 =

* Save shows as drafts, copy a booking to a new draft and preview selected dates privately. Publishing a show leaves its linked WordPress post unchanged.
* Filter shows by Drafts, Scheduled or Published independently of sold-out or cancelled status. Review the exact dates before publishing a selection.
* Announce a tour at one instant across timezones. Correct a scheduled show, postpone the group or cancel the announcement while keeping the performances private. Fresh requests see the dates at the deadline without waiting for WP-Cron.
* Import CSV rows as drafts by default. Publishers can choose immediate publication before uploading. Both the 23-column and 24-column exports include public shows only.
* Check GigPress → Settings → Permissions after upgrading. Public changes require both GigPress access and the WordPress publish_posts capability.
* Back up your files and database before updating from 2.9.0 under Plugins or Network Admin → Plugins. Existing shows keep their visibility, times and calendar identities. Pending import reviews can only create drafts.

= 2.9.0 =

* Set a default timezone for a venue or choose one for an individual show. Existing shows keep using WordPress site time until you change them. Changing a venue default leaves saved performances alone.
* Preview the local time, UTC and your site’s time before saving. GigPress flags skipped or repeated times at either end of a performance when the clocks change.
* Schedule a tour across timezones, review bulk changes and move dates while keeping the advertised local times. Undo restores the previous timezone and protects later edits.
* Use the new 24-column CSV to transfer show timezones. The original 23-column format and saved mappings still work. GigPress warns before an export would lose named timezones.
* Show the advertised local time and UTC offset in bundled listings. Calendar links, downloads, RSS and structured data use the offset for the performance date. Existing calendar subscriptions keep their URLs and event IDs.
* Back up your site, then update from 2.8.0 under Plugins or Network Admin → Plugins. No conversion of existing schedules is required.

= 2.8.0 =

* Find shows by name, show number, date range, status, artist, tour or venue. Select performances across pages and review exactly which shows you checked.
* Edit status, tour, venue, price and ticket details for several shows at once. Compare each change before saving and retry failed saves separately.
* Create up to 100 independent shows from individual dates or a weekly schedule. Exclude dates, adjust individual times and venues, and check for duplicates before saving.
* Move selected shows earlier or later by whole days while keeping their local times, links and calendar event IDs. Shows that need each other’s slots move together or stay in place.
* Review results for 24 hours. Undo bulk edits and date moves without overwriting later changes. Bulk editing, multiple dates and rescheduling require InnoDB for the WordPress options and GigPress tables.
* Back up your site, then update from 2.7.1 under Plugins or Network Admin → Plugins. From 2.4.5, upload the 2.5.0 ZIP once before using the WordPress updater.

= 2.7.1 =

* Undo now restores each show to its original active, sold-out or cancelled status, including when you trash several shows together. Cancelled shows stay cancelled in calendar subscriptions.
* Undo links created before this update cannot recover the original status. If you already used Undo on a cancelled or sold-out show, check its status under GigPress → Shows and correct it if needed.
* Update from 2.7.0 under Plugins or Network Admin → Plugins.

= 2.7.0 =

* Combine artists, tours and venues in a show listing. Monthly and yearly menus count matching shows before the display limit.
* Search by name in GigPress → Listing Builder, preview the results and copy a shortcode. Save private presets for reuse without changing published pages.
* Insert the GigPress Shows block in a post or page. Preview your selection in the editor and see schedule changes on the live page without editing the post again.
* Let visitors filter a listing, share a view and reset it independently, even without JavaScript. Calendar subscriptions follow the selected artists, tours and venues across dates.
* Update from 2.6.0 under Plugins or Network Admin → Plugins. From 2.4.5, upload the 2.5.0 ZIP once before using the WordPress updater.

= 2.6.0 =

* Import a promoter’s CSV by matching columns, choosing a date format and reviewing sample rows. Save a private mapping profile for the next file.
* Compare conflicting shows, import only the ready rows you select and download a report to correct and retry problem rows. Existing shows stay unchanged.
* Combine multiple artists, tours and venues in an all-dates calendar. Preview matching shows and copy a subscription link or shortcode. Editing or deleting a private preset leaves shared links intact.
* Update from 2.5.0 in WordPress under Plugins or Network Admin → Plugins. From 2.4.5, upload the 2.5.0 ZIP once before using the updater.

= 2.5.0 =

* Subscribe to all dates for selected artists, venues and tours, keeping the same calendar event IDs across subscriptions.
* Preview a calendar in Settings → Feeds and copy its subscription URL or shortcode.
* Check for compatible GitHub releases in WordPress and verify the installation ZIP before updating. From 2.4.5, upload the 2.5.0 ZIP once in Plugins → Add Plugin → Upload Plugin.

= 2.4.5 =

* Refresh the export count and the artist and tour filters as soon as a CSV import is confirmed. You can export the new shows without reloading the page, even with JavaScript disabled.

= 2.4.4 =

* Show the “Past shows to include” label when the history limit is invalid and keep the previous value.
* Keep the Feeds settings within narrow screens, wrap long translated button labels and prevent duplicate Copy URL requests while the clipboard is busy.
* Give simultaneous calendar subscriptions up to two seconds to share the initial event identity snapshot.
* Prevent database deadlocks when several subscribers request newly added shows at the same time.
* Update the documentation, contributor credits and links to the maintained GitHub fork.

= 2.4.3 =

* Keep each site's pending CSV import reviews separate on WordPress Multisite. Cancelling a review or removing GigPress data on one site preserves reviews on other sites.
* Enforce the 2 MB and 5,000-show import limits during file reading and parsing, including direct imports. Split larger files and keep the header in each part.

= 2.4.2 =

* Replace permanent-delete GET routes with POST-only, exact-count previews and explicit acknowledgment for emptying trash and deleting unused artists/venues.
* Bind single-use reviews to the current user/site, reject expired or changed selections, and recheck active/trashed dependencies and pending conversion recovery.
* Verify all deletes in an InnoDB transaction, roll back partial failures, and report uncertain commits without replay. Coordinate show entry, CSV, trash/Undo, conversion and uninstall to prevent new dependency races.

= 2.4.1 =

* Preserve exact show seconds and actual midnight across CSV, entry forms and public output. Only 00:00:01 means time unspecified.
* Share timezone-aware calendar dates, reject nonexistent local clock times on new writes, use date-only structured data for unknown times and exclusive all-day Google ends.
* Freeze current calendar UIDs, emit cancellation/revision metadata, and provide a separate opt-in stable-ID feed for reviewed migration. Existing legacy UIDs can still contain the historical administrator email.
* Make mobile show filters/actions fit at 320px and 390px; add native keyboard artist ordering, focus/status feedback and readable cancelled text.
* Group optional show details, add searchable artist/venue selectors and sticky Save actions, and move public ticket actions/status ahead of calendar utilities.
* Add a blank CSV template and row-level import review with expiring, user/site-bound, single-use confirmation. Keep the direct import API for compatibility.
* Batch artist counts and use count-only export previews. Remove deprecated screen icons and load admin assets through exact screen/page detection.
* Preserve the database schema, daily archive cutoff, shortcodes, theme overrides and existing feed URLs. No subscriber migration or deployment is performed.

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

1. Check for WordPress 7.0+ and PHP 8.3+. Back up an existing installation, including the database and theme overrides.
2. Download the `gigpress-<version>.zip` asset from [GitHub Releases](https://github.com/DavidZenz/gigpress/releases/latest).
3. Open **Plugins → Add Plugin → Upload Plugin**, select the ZIP and install it. Activate GigPress. When updating, replace the existing copy in the same `gigpress` directory.
4. Open **GigPress → Add a show** and enter a future date with an artist and venue. Choose **Save draft** to work privately or **Publish now** to display the show.
5. Add `[gigpress_shows]` to a page or post and preview your listing.

== Frequently Asked Questions ==

= How do I update from GitHub? =

From 2.4.5, upload the 2.5.0 release ZIP once using the installation steps above. Preserve the gigpress directory. Starting with 2.5.0, keep GigPress active to see compatible stable releases in Plugins. Use View details and Update now, or Network Admin → Plugins for network-active installations. Existing automatic-update preferences are preserved.

GigPress checks public release metadata and the matching manifest from DavidZenz/gigpress. Successful checks are cached for 12 hours and failures for 15 minutes. Use Dashboard → Updates → Check again for a fresh check. No GitHub login is needed. GitHub receives the server IP and a generic user agent. GigPress sends no show or customer data.

If the ZIP, checksum, plugin identity or requirements cannot be verified, the updater stops before replacement. Retry later or upload a previously verified ZIP manually. Manual installation also works when GigPress is inactive. Keep backups of both the plugin and the database for recovery.

= What versions of WordPress and PHP does GigPress require? =

GigPress requires WordPress 7.0 or newer and PHP 8.3 or newer.

= Do I need to change existing shows after updating? =

No. Public shows stay public and shows in Trash stay there. Each show keeps its timezone. Shows using site time follow Settings → General, including a manual offset. Set an optional default in GigPress → Venues. When adding a show, enter the date and time printed on the ticket, choose the timezone and select Preview time. When editing or copying a show, choose Use venue default to apply a new default.

A show with a named timezone stays upcoming through its last day in that timezone. Site-time shows keep the existing 11:00 UTC rollover. Calendar apps can display the same performance in the subscriber’s timezone. See the [timezone guide](https://github.com/DavidZenz/gigpress#choose-the-timezone-for-a-show).

= Who can publish or schedule shows? =

Anyone with GigPress access can prepare drafts. Public changes also require the WordPress publish_posts capability. Review the access level under GigPress → Settings → Permissions.

In GigPress → Shows, filter by Drafts and select the dates to preview. A publisher can release them immediately or [schedule an announcement](https://github.com/DavidZenz/gigpress#schedule-an-announcement). Check the timezone and exact instant before confirming. The shows keep their own local performance times. Cached pages and calendar apps may update later.

= How do I manage several shows at once? =

In GigPress → Shows, apply filters and check the performances you want across pages. Choose Review selection, then Edit selected shows or Reschedule selected shows. To add new performances, use GigPress → Add a show → Multiple dates. You can adjust one date without changing the others.

Confirm a review within 15 minutes. Your private results are available on this site for 24 hours. Use Bulk edit history or Rescheduling history under Shows to undo eligible changes. For new performances, check Schedule history under Add a show and edit each saved show separately.

Bulk editing, multiple dates and rescheduling require InnoDB for the WordPress options and GigPress tables. See the [show management guide](https://github.com/DavidZenz/gigpress#find-and-select-shows-in-the-admin-screen) for details.

= How do I display my shows? =

Use `[gigpress_shows]` for upcoming shows, `[gigpress_shows scope="past"]` for an archive or `[gigpress_shows artist="12" limit="5"]` for one artist's next five dates. Replace 12 with the artist ID. A GigPress widget and PHP template functions are also available.

Insert the GigPress Shows block in a post or page. The default listing shows upcoming dates. Search artists, tours and venues by name in Choose shows. Use Display for the date range, order, grouping and limit. Date menu adds a monthly or yearly selector. The preview shows matching and displayed counts and up to five rows. Remove or replace any unavailable selections.

Anyone who can edit the post or page can use the block. The published listing uses the existing templates and reflects changed shows automatically. Blocks and shortcodes can share a page. Each block has an independent date menu.

If you manage shows, open GigPress → Listing Builder to select artists, tours and venues by name. Set the dates, grouping, order, limit and optional date menu. Preview up to five rows and copy the shortcode into a post or page. With JavaScript off, choose Update preview and select the text to copy it. Named listing presets belong to your account on this site. Editing or deleting a preset leaves previously published listings unchanged.

A listing can include several artists, tours and venues. For example, `[gigpress_shows artist="12,15" tour="3" venue="7,9" group_artists="no" limit="5"]` shows up to five dates for either artist on tour 3 at either venue. Use up to 25 comma-separated positive IDs per attribute without spaces. Omit unused attributes. A missing or invalid ID makes the selection unavailable.

Grouped listings apply the limit per artist. Monthly and yearly counts include all matching start dates before the display limit. Ongoing shows count as upcoming and appear in `scope="today"`. Choosing a date shows all matches in that period. Choose All dates to restore the normal limit.

= Can visitors filter and share a listing? =

Yes. Open **Visitor filters** in the block or Listing Builder and choose Artist, Tour, Venue or Date in any combination. Leave all four unchecked to keep the original listing. For a shortcode, try `[gigpress_shows visitor_filters="artist,venue,date" filter_id="summer"]`. Give each filtered shortcode on the page a different filter ID and keep that ID if you move the listing.

Visitors can narrow your selection, choose Apply filters and share the resulting URL. Reset filters clears only that listing. With subscriptions enabled, the calendar follows the selected artists, tours and venues across dates, subject to your site's history limit.

= Can I import shows from another GigPress site? =

Yes. Exports exclude drafts and shows awaiting announcement. Export the public shows as CSV and import the file on the destination site. Use Download CSV with timezones to keep named choices. Its 24th column, Show timezone, takes a name such as Europe/Vienna or the lowercase value site for the destination site's own time. The original 23-column format uses site time. Keep the headers of the chosen template in order. Each file can contain up to 5,000 shows and must fit within both the 2 MB limit and your site's upload limit.

For a different layout, choose **Map custom CSV**. Check the separator, match the columns and choose a date format. Map Show timezone to keep named choices. Existing mappings without this field use site time. Save the mapping as a private profile to reuse it on this site.

Each upload starts with **Import as drafts**. To publish on confirmation, a publisher must choose **Publish immediately** before uploading. On either import path, select the Ready rows you want. Download the problem report to review conflicts and correct the source file. GigPress checks for duplicates and conflicts again at confirmation and leaves matching shows unchanged. Correct skipped rows in the source CSV and preview them again. Reviews expire after 15 minutes. On Multisite, each site keeps its own pending review for each user.

= Can I customize the show listing? =

Copy the partials you need into your child theme's `gigpress-templates/` folder. See the [template guide](https://github.com/DavidZenz/gigpress/blob/master/docs/public-template-adoption.md) for lookup order and responsive layouts.

= How do date filters work? =

Use `[gigpress_shows scope="all" show_menu="monthly"]` for a labelled date form with an explicit Show dates button. It works without JavaScript. `year="2032" month="October"` also accepts numeric months, English month names/abbreviations, and `current`. Sort directions accept ASC or DESC, case-insensitively; unsupported values use the normal scope default. Arrays and malformed values cannot become SQL fragments. Invalid dates produce clear feedback.

The form submits `gigpress_date=2032-10` (or `2032` for yearly menus). Existing `gpy`/`gpm` GET links remain supported. Custom scripts expecting a select containing destination URLs should submit the new form. Menu IDs must use letters, numbers, underscores, periods, colons or hyphens. Menu base URLs must be HTTP(S) or site-relative; unsafe destinations fall back to the current site page.

= Can I subscribe to past and upcoming shows together? =

Yes. Open **GigPress → Settings → Feeds** and leave the **Calendar subscription builder** on **All dates**. Choose **Copy URL** and subscribe in your calendar app. The public `/?feed=gigpress-ical-all` feed can include more than 100 shows. Anyone with the URL can read it.

The all-dates calendar defaults to the current site title followed by “All dates”. “Past shows to include” limits the most recently ended shows in each selection. Blank or 0 includes all matching history. Future and ongoing shows are always included. RSS and the existing `/?feed=gigpress-ical` retain their upcoming-only limits and optional artist, tour, venue and single-show filters. The original `/?feed=gigpress-ical-all` stays site-wide.

The default footer keeps the upcoming links. Listings with several IDs in one attribute instead offer “All dates for this selection” when subscription links are enabled. That calendar follows the full selection across dates. `[gigpress_ical_all]` optionally adds a link labelled “Past and upcoming shows”; its `text` attribute changes that label. Manually placed links render regardless of the visible subscription-link setting. Feed discovery follows the RSS discovery setting.

All-dates events use stable IDs and mark cancelled shows with STATUS:CANCELLED. Calendar clients choose their own refresh and cancellation handling; a one-time import does not create an automatically refreshing subscription.

= Can I subscribe to specific artists, tours or venues? =

In the builder, choose **All dates** or **Upcoming shows** and select any combination of artist, tour and venue. You can search longer lists. The event count reflects your saved feed limits. With JavaScript off, choose **Update preview**. **Reset filters** clears the selections and preserves the scope. Previewing a calendar does not save settings.

Use **Copy URL** for either scope. For **All dates**, use **Copy shortcode** to publish the same subscription link on a page or post. Both fields support manual copying.

Use `[gigpress_ical_all artist="12" venue="7"]` to publish a link for artist 12 at venue 7. The public subscription path is `/?feed=gigpress-ical-filtered&artist=12&venue=7`. Replace the numbers with GigPress IDs. For **All dates**, supply up to 25 positive IDs per group, separated by commas. For example, `[gigpress_ical_all artist="12,15" venue="7"]` includes either artist at venue 7. **Upcoming shows** allows one selection per group. Saving a private preset lets you reuse the filters. Editing or deleting the preset leaves shared links unchanged. For a tour with a custom link label, use `[gigpress_ical_all tour="9" text="Subscribe to the tour"]`.

The link and calendar names follow renames without changing the URL. A custom all-dates title appears before the selected names. Each show shares its event ID with the site-wide all-dates feed. The separate UUID feed stays opt-in.

Valid selections with no shows return an empty calendar. Malformed filters return HTTP 400. Missing or deleted selections return 404. The shortcode omits an unavailable link.

= How are feeds cached? =

GigPress builds each complete response from current data, spooling larger responses to a temporary file. It sends a weak content-based ETag and requires revalidation. A matching If-None-Match returns HTTP 304 without a body. Shows, venues, titles and other relevant output changes change that validator automatically. There is no shared server content cache, expiration job or cache lock. Failed generation returns HTTP 503 with no-store and no partial calendar or validator. External caching plugins and proxies must respect these headers.

= Why did an import report a venue conflict? =

Venues match by name, city and country. If an existing venue has different address, state, postal code, phone or URL values, the row is reported as a conflict before creating records. Blank and nonblank values also differ. Reconcile the CSV with that venue or use a distinct venue name, then retry. Existing records are never overwritten. Imported, duplicate, conflicting, rejected, failed and skipped outcomes are separate; permitted managers can open each imported/duplicate show directly with Edit or View.

CSV exports preserve exact values, including leading zeroes and formula-like text. Import affected spreadsheet columns as Text rather than opening a CSV directly. Keep the 23 headers and UTF-8 encoding for round trips. This is not a universal spreadsheet-safety guarantee.

= What happens when I delete GigPress? =

By default, shows, artists, venues, tours and settings remain for reinstallation. To remove those records permanently, an administrator must first enable “Delete GigPress data when uninstalling” under Advanced settings, then delete the plugin. Back up first. WordPress posts, theme templates and unrelated content are retained. Cleanup is verified and stops on a failure; a recognized recovery journal lets reinstallation rebuild missing plugin tables while preserving remaining records. A small random confirmation guard remains to invalidate old cached confirmations; it contains no show data. Cleanup does not flush unrelated caches. It cannot restore records already intentionally removed; use your backup for that.

= How do calendar identities work after a reschedule? =

GigPress freezes the current regular and all-dates event UIDs, including across future date, timezone, email and hostname changes. Existing regular IDs can retain the historical administrator email for compatibility. Every feed includes CONFIRMED/CANCELLED status and persisted revision metadata.

The separate `/?feed=gigpress-ical-stable` feed uses random UUIDs and the same history limit as the all-dates feed. Test a replacement subscription in a separate calendar first to avoid duplicate events. Existing discovery and subscription links stay unchanged. See `docs/calendar-identity-migration.md` for migration instructions and details on event times.

= How do I permanently delete records? =

On the Shows screen, choose Review permanent deletion to see all trashed shows and tours, regardless of list filters. Artist and venue deletion also starts with a review. Check the counts, acknowledge that the operation cannot be undone, then choose Permanently delete. Cancel keeps the records.

A review expires in 15 minutes and can be used once. Changed records, dependencies or pending tour-conversion recovery require a fresh review or resolution before deletion. WordPress posts, calendar identity metadata and unrelated recovery records are retained. Permanent deletion requires InnoDB GigPress tables for safe rollback. GigPress does not convert tables automatically.

== Support ==

See the [user guide](https://github.com/DavidZenz/gigpress#readme) and [release notes](https://github.com/DavidZenz/gigpress/releases). Contributions to this fork are welcome through [pull requests](https://github.com/DavidZenz/gigpress/pulls).
