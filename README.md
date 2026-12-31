# GigPress

Publish a concert schedule on your WordPress site. Add a show once, then use it on a tour page, in a sidebar widget, in a related post and in your subscribers’ calendars.

[Download the latest stable GigPress release](https://github.com/DavidZenz/gigpress/releases/latest) · [All releases](https://github.com/DavidZenz/gigpress/releases) · [Changelog](changelog.txt)

Under **Assets**, choose `gigpress-<version>.zip` for WordPress. The matching `.manifest.json` is used by the updater.

**Requires WordPress 7.0+ and PHP 8.3+.** Tested through WordPress 7.1.

**New in 2.10.0** · [Save a draft](#save-a-draft-and-publish-a-show) · [Preview and publish dates](#preview-and-publish-selected-drafts) · [Schedule an announcement](#schedule-an-announcement) · [Import a tour privately](#move-shows-with-csv)

**Manage a tour** · [Draft and publish a show](#save-a-draft-and-publish-a-show) · [Preview a tour](#preview-and-publish-selected-drafts) · [Find and select shows](#find-and-select-shows-in-the-admin-screen) · [Edit several shows](#edit-several-shows-at-once) · [Schedule multiple dates](#schedule-several-dates-at-once) · [Reschedule shows](#reschedule-existing-shows)

## About this fork

Derek Hogue created GigPress. The original project was [discontinued](https://wordpress.org/support/topic/overkill-bring-back-gigpress/) and its [WordPress.org listing](https://wordpress.org/plugins/gigpress/) closed on December 27, 2022. [David Zenz](https://github.com/DavidZenz) maintains this independent fork for sites that want to keep their GigPress shows, shortcodes and theme customizations.

Get updates from [this repository’s releases](https://github.com/DavidZenz/gigpress/releases/latest). The plugin still uses the `gigpress` directory and the existing GigPress tables.

## Install or update

1. **Updating an existing site?** Back up the database, plugin directory and theme overrides. Test the update on a staging copy first. Keep the existing GigPress data in place.
2. Download the `gigpress-<version>.zip` **release asset**. GitHub’s automatic source archives include development files and use a different directory name.
3. In WordPress, open **Plugins → Add Plugin → Upload Plugin**, select the ZIP and choose **Install Now**. For an update, choose **Replace current with uploaded**. Activate GigPress if needed.
4. Check the site timezone under **Settings → General**. Shows use it unless you save a named timezone for the performance.

On a site with an existing archive, check a past show, an upcoming show and any custom templates after updating. Keep the calendar identity options in your database backup. The [calendar migration guide](docs/calendar-identity-migration.md) explains how large archives initialize and how existing subscriptions keep their event IDs.

### Updates from GitHub

**Coming from 2.4.5?** Install [2.5.0](https://github.com/DavidZenz/gigpress/releases/tag/2.5.0) once using the ZIP steps above. Keep the `gigpress/gigpress.php` path. Version 2.4.5 cannot discover this upgrade itself.

Starting with 2.5.0, active installations can show newer compatible stable releases in **Plugins → Installed Plugins**. Select **View details** for the release notes and requirements, then **Update now**. For a network-active installation, use **Network Admin → Plugins**. GigPress leaves your automatic-update preferences unchanged. If GigPress is inactive or its updater is unavailable, you can still upload the ZIP.

During WordPress update checks, GigPress requests public release information from [DavidZenz/gigpress](https://github.com/DavidZenz/gigpress/releases). It uses no GitHub account or token and sends no show or customer data. GitHub receives the server's IP address and a generic updater user agent. Successful checks are cached for 12 hours and failures for 15 minutes. **Dashboard → Updates → Check again** requests fresh data.

Before installation, GigPress checks the release, manifest, ZIP size and SHA-256, plugin path, version and minimum requirements. These checks rely on GitHub and the release publisher. If verification fails, the current files remain in place. Retry after checking connectivity. If GitHub remains unreachable, use a previously verified installation ZIP. If a completed upgrade causes problems, restore the matching plugin files and database backup together.

## Publish your first show

Open **GigPress → Add a show**. Select or create an artist and venue and choose a future date. You can also add a tour, ticket link, price, admission details, notes or a related WordPress post.

Choose **Save draft** to work privately with your team. A [publisher](#who-can-publish) can choose **Publish now** to make the show visible immediately.

If you move shows to Trash by mistake, choose **Undo** in the confirmation notice. Each show returns with its original visibility and status, including sold out or cancelled. Undo links from before 2.7.1 lack that history. If you used one before updating, check the affected shows in **GigPress → Shows**.

Add a **Shortcode** block to a page, enter `[gigpress_shows]` and preview the page. The listing updates when you edit a show.

| What to display | Shortcode |
| --- | --- |
| Upcoming shows | `[gigpress_shows]` |
| The next five shows for artist 12 | `[gigpress_shows artist="12" limit="5"]` |
| Past shows, newest first | `[gigpress_shows scope="past"]` |
| Past and upcoming shows with a month picker | `[gigpress_shows scope="all" show_menu="monthly"]` |
| Shows linked to the current post | `[gigpress_related_shows]` |
| A link to the all-dates calendar | `[gigpress_ical_all text="Subscribe to all shows"]` |
| A calendar for artist 12 at venue 7 | `[gigpress_ical_all artist="12" venue="7"]` |
| Either of two artists on tour 3 at either venue | `[gigpress_ical_all artist="12,15" tour="3" venue="7,9"]` |

Replace `12` with the artist’s ID. You can also filter listings by `tour` or `venue` ID. For a sidebar, add the GigPress widget to a widget area.

### Save a draft and publish a show

When upgrading from 2.9.0, existing public shows stay public and shows in Trash stay there.

1. In **GigPress → Add a show**, enter the date, artist and venue. Choose **Save draft** to work privately with your team. A saved show draft stays available until someone changes it or moves it to Trash.
2. Open **GigPress → Shows**, set **Publication** to **Drafts** and choose **Apply filters**. Anyone with GigPress access can edit it. Visitors cannot see it in listings, search choices, related shows, event metadata, feeds or calendar downloads.
3. When the details are ready, a publisher can open the draft and choose **Publish now**. You can also publish directly from the new show form. Public edits use **Update public show** and take effect immediately.

New artist, venue and tour names added inside a draft stay out of public choices until a published show uses them. Changes to an existing public name can affect several shows and require a publisher. If your theme has its own show filters or queries, [check how it handles drafts](docs/public-template-adoption.md#keep-drafts-out-of-custom-templates).

A show and its related WordPress post have separate publication settings. If you request a new post while saving a draft, the post also stays in draft, even if you selected the show date. Publish it separately in **Posts**. Publishing a show leaves any linked post unchanged.

**Sold out** and **Cancelled** describe the performance. Both stay public once published. Use **Cancelled** to notify calendar subscribers. Use **Trash** to remove a show from public listings and feeds. A published show cannot return to draft.

#### Who can publish?

Check **GigPress → Settings → Permissions** after upgrading. The configured access level controls who can work on drafts. Public changes also require the WordPress `publish_posts` capability. With the default settings, contributors can prepare drafts and authors, editors and administrators can publish. A stricter setting still applies to those roles.

The same permissions apply to changes that affect public shows, including edits to shared artists, venues and tours, Trash, Undo and retries. For a selection containing public shows, ask a publisher to make the change or select only drafts. Multiple-date scheduling creates public shows and requires a publisher. Contributors can [import a tour as drafts](#move-shows-with-csv).

### Set ticket sale times (in development for 2.11.0)

Open the ticket details on a single show. Enter a price, ticket URL and box-office phone as usual. **General sale opens** and **General sale closes** are optional for a show without a presale. Leave all times blank to keep existing behavior.

- Set only an opening time to start selling at that minute. Set only a closing time to sell immediately until that minute. You can also set both. At the closing instant the link and phone disappear.
- **Ticket sale timezone** defaults to the performance timezone. Choose a different zone for a box office in another city. Use **Preview time** to check local time, UTC offset and UTC. If the clock skips that minute, enter another time. If it occurs twice, choose the intended offset and preview again.
- Publishing the show and opening sales are separate decisions. Visitors can see the price and opening time on a public show before sales start. GigPress releases the timed ticket link and phone only while the sale is open and the performance is active and upcoming. Keep restricted details out of notes and other public fields.
- Moving the performance, changing its timezone or postponing its announcement leaves saved sale instants fixed. Review any warnings. To remove the restriction, clear any presale details and both general sale times and review the change before saving. **Copy as draft** omits timed ticket details unless you choose to keep the times, URL and phone together.

To offer a presale, enter **Presale URL**, **Presale opens** and **General sale opens**. Use the same sale timezone for both stages. Leave **Presale closes** blank to hand off automatically, even if you later move the general opening. Set an earlier close for a gap with no ticket link. Overlapping times are rejected.

Choose **Preview time** and open the stages in **Private ticket preview**. Each stage shows the local clock, UTC and the destination available if the show were published. The general ticket URL and phone stay private during presale. Preview again after editing. Only the signed-in editor session receives that preview. Keep codes, eligibility checks and purchases with the provider.

### What visitors see

Before the presale, visitors see its opening time. During presale, **Presale tickets** leads to the early provider. If presale ends early, the link disappears until the general opening. General sale uses your configured ticket label and can include a box-office phone. Sold-out, cancelled and past shows have no purchase action.

The time beside the action uses the sale timezone. **Show my local time** adds the visitor’s own clock. With plugin scripts enabled, an open listing checks the server when availability changes. If that check fails, use **Refresh for ticket availability**. With scripts disabled, reload the page to see the latest action. RSS and iCalendar subscribers see changes on their next successful refresh.

The export preview counts the matching shows whose ticket contacts will be left out. Both CSV layouts omit presale links and the general ticket URL and phone for timed shows, even during a sale. The files cannot carry the sale window. Keep a database backup for a complete transfer.

Fresh requests use the server clock. No scheduled task is required. Check page and feed caches around both deadlines. A cached page or a downloaded calendar may still show older details. The ticket provider controls purchases through links people already have.

### Preview and publish selected drafts

To reuse a booking, open **GigPress → Shows** and choose **Copy as draft** on its row. The new form starts with the original performance details, including status, local time and timezone. Check the date and status before saving. Opening the form creates nothing. The first save always creates a separate draft, even for publishers. It has its own show ID and no linked post. The copy creates no article and never reuses the original calendar event.

1. Choose **Drafts** under **Publication**, filter by tour and check the dates you want. You can select dates across pages. Choose **Review selection** to check the full list.
2. Choose **Preview selected drafts**. The private page shows those dates in the listing layout with links and subscriptions disabled. Only your signed-in session can open this preview. To have a teammate check it, ask them to select the same drafts in Shows.
3. A publisher chooses **Publish selected drafts**. Check the number of eligible dates, artists, venues, local times, timezones and skipped shows. Confirm the displayed count within 15 minutes or choose **Cancel**. Publishing makes the dates public immediately. There is no Undo for publication.
4. Check **Publication history** within 24 hours. If a date changed, disappeared or was already published, GigPress skips it. Check changed dates in Shows and start a fresh review. For a failed save, choose **Review failed drafts** and confirm the new list. It excludes dates that already went public.

### Schedule an announcement

A [publisher](#who-can-publish) can announce one draft or an entire tour at the same instant. Each show keeps its own performance date, local time and timezone. Linked posts have their own publication settings.

1. In **GigPress → Shows**, filter **Publication** by **Drafts**. Check the dates, across pages if needed, and choose **Schedule announcement**.
2. Enter a future date and time. The timezone starts with the WordPress site setting. Choose another zone if needed. If the clocks skip that time, choose a different time. If it occurs twice, choose the occurrence by its UTC offset.
3. Choose **Review announcement**. Check the local time, offset and UTC equivalent, then check every included and skipped show. Confirm the count within 15 minutes and before the deadline. If a reviewed show changed, review the selection again.

For example, Friday, July 2, 2027 at 10:00 in `Europe/Vienna` is 08:00 UTC, 09:00 in London and 04:00 in New York. Changing the site timezone later leaves that announcement instant in place. Fresh listings, blocks, feeds, calendars and exports use the new visibility from that instant, even with WP-Cron disabled. Page caches and calendar apps may refresh later.

Use **Publication → Scheduled** to find individual dates. Open **Pending announcements → View announcement** to manage the group before its deadline.

- **Change show** lets you review the venue, timezone, tour, status, price and ticket details for one performance. Moving to a different venue keeps the saved timezone unless you change it. **Copy as draft** makes an independent show.
- **Postpone announcement** moves the entire group to a later instant. Review and confirm the new time before the original deadline.
- **Cancel announcement** leaves the dates as private drafts. It preserves performance statuses and sends no calendar cancellation. To change other details or the list of shows, cancel, edit and schedule the drafts again.

If the confirmation page fails to load, check **Pending announcements** and **Publication → Published** before trying again. Once the dates go public, you cannot withdraw them through an announcement.

### Choose the timezone for a show

Existing shows keep following the timezone under **Settings → General**, including a manually selected offset. You can leave every venue and show on site time.

1. In **GigPress → Venues**, set **Default timezone** to a city such as `America/New_York`, UTC or WordPress site time. The same choice is available when you create a venue while adding a show.
2. Enter the local date and time printed on the ticket. A new show starts with **Use venue default**. You can choose a different **Show timezone** for a single performance.
3. Choose **Preview time** to check the local offset, UTC and the time at your site. For example, on July 15, 2027, 20:00 in New York is midnight UTC on July 16 and 02:00 in Vienna. For a multi-day show, check both dates. If a clock change skips or repeats a time, choose an unambiguous time before saving.
4. Save the show. A new related post scheduled for a timed show uses that instant. Changing the show later leaves the existing post alone.

**Edit** and **Copy as draft** start with the saved timezone, even if you switch venues. To apply a different venue’s timezone, choose **Use venue default** again. Changing a timezone keeps the local date and clock. Changing a venue default leaves existing shows alone. To follow future changes to the site timezone, choose **WordPress site time**.

**Not specified** keeps the event date-only. Use `00:00:00` for midnight. GigPress reserves `00:00:01` for an unspecified time.

**International tours** — You can also [schedule several dates](#schedule-several-dates-at-once), [edit a selection](#edit-several-shows-at-once), [move a tour](#reschedule-existing-shows) and [transfer show timezones by CSV](#move-shows-with-csv). Check the local and UTC times in admin before publishing.

### Schedule several dates at once

Open **GigPress → Add a show → Multiple dates** to create up to 100 independent shows. For a Friday residency, for example, choose **Weekly schedule**, set the first and last Friday, check **Friday** and enter any weeks off under **Exclude dates**.

1. Choose **Individual dates** for an irregular tour. Enter one date per line as `YYYY-MM-DD`. Repeat a date for two performances on the same day. For a weekly schedule, choose any combination of weekdays. The end date counts, and exclusions use the same one-date-per-line format.
2. Enter the local start time or leave it blank. **Length in days** includes the first and last day. Choose an existing artist and venue. You can also select an active tour and an existing post you can edit, then add ticket details and notes.
3. Choose **Review dates** to check every date in order. **Change** adjusts one performance’s venue, local time or timezone. **Use shared details** removes its override. **Edit schedule** changes the shared choices. Check the revised preview, especially if you removed or repeated a date. A local time that occurs twice or disappears during a clock change needs correction.
4. Choose **Create** with the displayed count within 15 minutes. Each saved show gets its own ID and edit link. Editing one leaves the others alone. **Cancel** leaves all shows unchanged.

**Copy the venue default** takes the timezone from each performance’s venue when you save. A named override such as `Europe/London` or **WordPress site time** takes precedence. For a July tour, 20:00 in London is 19:00 UTC and 20:00 in New York is 00:00 UTC the next day. Check both ends of a multi-day performance. If a venue changes after review, check the skipped row and review it again.

GigPress skips repeated performances and existing shows with the same artist, venue, date and time, including sold-out and cancelled shows. Shows in Trash do not count. GigPress checks again when you confirm and leaves existing shows untouched.

Open **Add a show → Schedule history** for your private results on this site for 24 hours. If a save fails, **Review failed dates** offers just those dates for a fresh review. Scheduling requires InnoDB for the WordPress options and GigPress tables so each show and its result can be saved together.

### Find and select shows in the admin screen

Open **GigPress → Shows**. Choose **All**, **Upcoming** or **Past**. The numbers next to these choices cover the whole schedule. The matching count reflects your filters. Shows in Trash stay out of both counts.

- Search for text in an artist, venue, city or tour name. Enter a show number such as `#123` for one performance. Choose **All** if you are unsure of the date.
- Use **Publication** to show **All**, **Drafts**, **Scheduled** or **Published**. Combine it with a performance status to find, for example, sold-out drafts.
- Use **From**, **Through** or both. A multi-day show appears if any day overlaps the range. Check one or more statuses, or leave them unchecked to include every status.
- Expand **Artists, tours and venues**. Choose up to 25 names per group. For example, two artists and one venue find shows by either artist at that venue. With JavaScript off, enter a name in a group and choose **Apply filters** to narrow the choices.
- Choose **Apply filters** after changing the search, dates, status, names, order or page size. **Reset filters** keeps the current scope, order and page size.

Check the shows you need. **Select this page** checks only the visible rows. Paging, sorting and changing the page size keep your checks. Choose **Save selection** to refresh the count without JavaScript or before opening a show to edit or copy it. **Back to Shows** returns to the same list.

Use **Review selection** to see exactly which shows you checked. **Clear selection** keeps your filters. When a filter or scope change would clear checked shows, choose **Cancel** to keep them. A saved selection is private to your account and site. It expires two hours after the last change and can end sooner if the site clears its temporary storage.

**Trash selected shows** opens a separate confirmation for the checked shows across all pages. The **Trash** button on a row acts only on that show. Review the numbers and names before confirming.

### Edit several shows at once

1. Check shows on one or more pages and choose **Edit selected shows**. You can also start from **Review selection**.
2. Choose **Set** for each field to change. You can set the status, an existing active tour, an existing venue, show timezone, price, ticket URL or ticket phone. **Keep unchanged** preserves each show's own value. Choose **Clear** to remove a tour or ticket detail. Status and venue are required.
3. Choose **Review changes** and compare the current and proposed values for each show. Choose **Edit choices** to correct them, **Cancel** to return to the selection, or **Confirm changes** within 15 minutes.
4. Check the result for each show. If the show, its destination or the interpretation of its clock changed, check the conflicting shows again from the list. **Review failed shows** lets you retry only database failures.

Changing the venue alone keeps the saved timezone. To change it, choose **Set** under **Show timezone**. Choose **Copy each destination venue’s default**, **WordPress site time** or a named timezone. The advertised date and local time stay fixed. Compare the UTC times in **Review changes**. Undo restores the previous timezone as well as any changed venue.

Open **GigPress → Shows → Bulk edit history** to see your own results for 24 hours, even if a show no longer matches your filters. **Undo changes** restores each verified show's original values once. GigPress skips later edits and unavailable original venues or tours. If a restore fails, **Retry failed Undo** only retries those failures. Trash has its own Undo.

Bulk editing requires InnoDB for the WordPress options and GigPress tables so that show changes and recovery data can be saved together. Unconfirmed bulk edit choices and reviews expire after 15 minutes. WordPress schedules removal of expired records, and access ends at expiry even if scheduled work runs late.

### Change ticket schedules across a tour (in development for 2.11.0)

A publisher can check dates across multiple pages and choose **Edit selected shows**. Under **Ticket schedule**, choose **Same local time at each venue** for a rolling opening, or one named timezone to open everywhere at the same instant. Venues without a timezone use the performance clock. Check flagged repeated hours before choosing the first or second occurrence.

- Choose **Set** only for the times you want to change. **Keep unchanged** preserves the actual instant and each show's individual links. Choose **Set** on a URL only when every selected date should share that destination.
- To switch automatically at general opening, clear the presale close. To remove a presale, clear its two times and URL together. Clearing all times can make remaining general tickets immediately available.
- Review each date's before and after values, including UTC and local time. Confirm within 15 minutes. A conflicting date is skipped. Shows awaiting announcement stay in **Pending announcements**, where a publisher can review a change to an individual date.
- Use **Bulk edit history** within 24 hours to retry database failures or undo eligible changes. A later edit, a pending announcement or a sale transition can prevent restoration. Review those dates separately.

### Reschedule existing shows

1. In **GigPress → Shows**, check the performances you want to move, even across several pages. Choose **Reschedule selected shows**.
2. Choose **Earlier** or **Later**, enter a whole number of days and select **Preview dates**. A move of seven days keeps the same weekday and local time, even across a clock change. Untimed shows stay untimed. Multi-day shows keep their length.
3. Compare the original and proposed dates. Use **Change dates** to try another interval, **Cancel** to return to your selection, or **Move** with the displayed count to confirm within 15 minutes.
4. Check the results. GigPress checks again when you confirm. It skips changed shows, missing or repeated local times and slots occupied by the same artist at the same venue, date and time. Cancelled and sold-out shows still occupy their slots.

Each performance uses its own saved timezone. Check the original and proposed offsets at both ends. A 20:00 show can move across a daylight saving change and still start at 20:00 locally. An unavailable or repeated local time needs correction before moving that show.

If Friday’s show moves into Saturday’s slot, Saturday’s show must also be able to move. GigPress moves both together or leaves both in place. Other shows can still move.

The original show IDs and links stay the same. Published blocks and shortcodes reflect the new dates when visitors reload them. Subscribers see the changes when their calendar app refreshes the same URL. Use **Edit selected shows** separately to mark a show cancelled or sold out.

Open **GigPress → Shows → Rescheduling history** for your private results on this site for 24 hours. **Undo rescheduling** restores the original dates where possible. A later edit or an occupied original slot protects the whole affected group. **Retry failed Undo** retries only failed restores. Rescheduling uses the same InnoDB requirements as bulk editing.

### What time will visitors see?

The Shows block, shortcode, sidebar and related shows display the advertised clock for a performance with a saved timezone. Visitors in different countries see the same time. For a July show at 20:00, for example, they’ll see **20:00 New York time (UTC−04:00)** in a 24-hour format. If the offset changes during a multi-day show, both offsets appear. A show without a time lists only its dates.

For shows with a saved timezone, **Today** and **Upcoming** use midnight in that timezone. A performance stays upcoming through its last local day. Shows that follow WordPress site time keep the existing 11:00 UTC rollover. GigPress sorts shows by advertised date and time, so a change of timezone alone won’t reorder the tour.

If you use copied templates, see [show times and calendar actions](docs/public-template-adoption.md#show-times-and-calendar-actions) to add the new labels.

### Use the GigPress Shows block

Starting with GigPress 2.7.0, anyone who can edit a post or page can insert **GigPress Shows**. The block starts with upcoming dates. You can build a listing even when someone else manages the shows.

1. Open the block inserter, search for **GigPress Shows** and select it.
2. In **Choose shows**, search by artist, tour or venue name. You can also search by city. Choose up to 25 items per group. Leave a group empty to include all. Use the × beside a name to remove it.
3. In **Display**, set the date range and order. Group shows by artist to limit each artist separately, or choose **One list** for an overall limit. In **Date menu**, optionally add a month or year selector with counts.
4. Check the first five shows and the matching and displayed counts. Use WordPress **Preview** to check your theme’s layout. Publish when ready.

A valid empty listing starts showing dates as they are added. If a selected name becomes unavailable, remove or replace it in the sidebar. For a loading error, choose **Retry preview**.

The block saves your choices. Rescheduled and cancelled shows update on the site without another post edit. Existing shortcodes and custom templates continue to work. Each block’s date menu works independently, even alongside a shortcode. Private presets stay in the Listing Builder.

### Build a listing by name

If you have permission to manage shows, open **GigPress → Listing Builder** below **Shows**.

1. Search for artists, tours and venues. Choose up to 25 in each group. A show can match any selected name in a group and must match every group you use. Leave a group empty to include all. Use the removal buttons to change your selection without repeating a search.
2. Choose upcoming, past, today or all dates. Set the order, grouping, limit and optional monthly or yearly menu. A blank limit displays every match.
3. Check **Preview**. It shows the first five rows in page order and reports both matches and displayed shows. If one artist has 24 dates and another has one, a limit of two per artist displays three shows. **One list** with the same limit displays two.
4. Choose **Copy shortcode** and paste it into a Shortcode block in a post or page. You can publish an empty schedule before announcing dates. If a selection is unavailable, remove or replace it and update the preview.

Without JavaScript, choose **Search names** after typing, then **Update preview** after changing the form. Select the shortcode text and copy it manually. You can also use this field when your browser blocks clipboard access.

Use **My listing presets** to save a preview under a name. Choose a saved listing and **Open preset** to reuse it. **Update from preview** replaces its settings. You can also rename or delete it. Presets are private to your account on this site and separate from calendar presets and CSV profiles. Each shortcode contains its own settings, so preset changes leave published pages alone. Editing a show still updates those pages.

### Let visitors find a show

Open **Visitor filters** in the GigPress Shows block or Listing Builder. Check any combination of **Artist**, **Tour**, **Venue** and **Date**. Leave them all unchecked to keep your current listing and date menu. When you enable filters, only the checked controls appear. **Date** uses months by default. Choose a yearly menu for a year picker.

For example, this shortcode offers artist, venue and month filters above the next five shows. To include a tour picker, add `tour` to the comma-separated `visitor_filters` list.

```text
[gigpress_shows artist="12,15" venue="7,9" group_artists="no" limit="5" visitor_filters="artist,venue,date" filter_id="summer" show_menu_count="yes"]
```

- **Choose the scope.** Replace the IDs with your own. The choices come from eligible shows before the display limit. Visitors can narrow your selection. Choosing a month or year shows every match for that period. **All dates** restores the usual limit.
- **Keep links working.** Give each filtered shortcode on a page a different `filter_id` and keep it when you move the listing. Use up to 40 lowercase letters, digits or hyphens, starting with a letter. The builder suggests an ID. Change it when reusing a preset on the same page. Duplicating a block creates a new ID automatically.
- **Share a view.** Choose one or more options, select **Apply filters** and copy the page URL. Back and Forward work without JavaScript. **Reset filters** clears just that listing. If a date or name is no longer available, change the choice or reset.
- **Subscribe.** With subscriptions enabled, the calendar follows the selected artists, tours and venues across dates, including new matches and cancellations. The note beside the link explains your site’s history limit. A month or row limit only changes the page.

### Publish a selection of shows

Use comma-separated IDs to publish several artists, tours or venues together. For example, this listing shows the next five dates for either artist 12 or 15 on tour 3 at venue 7 or 9.

```text
[gigpress_shows artist="12,15" tour="3" venue="7,9" group_artists="no" limit="5" show_menu="monthly" show_menu_count="yes"]
```

Replace the example IDs with your own. Use up to 25 positive IDs per attribute, without spaces. A show must match every attribute you supply. Repeated IDs count toward 25 but never repeat a show. Omit an attribute to leave it unrestricted. A blank, invalid or missing ID makes the entire selection unavailable. A valid selection with no matching shows displays an empty message.

- By default shows are grouped by artist and the limit applies to each artist. Use `group_artists="no"` for one chronological list and one overall limit.
- Use `scope="today"` for shows running today. Ongoing shows also appear in upcoming listings until they expire. Monthly and yearly menus count shows by start date, before applying a display limit. Choosing a period shows all its matches. Choose **All dates** to restore the usual limit.
- For a separate menu, use the same selection and scope, for example `[gigpress_menu artist="12,15" tour="3" venue="7,9" type="monthly" show_count="yes"]`.
- With subscription links enabled, the bundled templates offer **All dates for this selection** when any group includes several different IDs. This calendar follows the selected artists, tours and venues across dates, subject to your calendar history setting. The page’s date and display limit do not restrict the subscription.

See the [template guide](docs/public-template-adoption.md) if you use custom headings or a custom footer.

## Share a calendar or RSS feed

Open **GigPress → Settings → Feeds** and find the **Calendar subscription builder**.

1. Keep **All dates** to include past shows, or choose **Upcoming shows** for ongoing and future dates.
2. Check the artists, tours and venues you want. With **All dates**, choose up to 25 per group. For example, two artists and two venues include either artist at either venue. A tour selection also requires a matching tour. Leave a group empty to include all its choices. **Upcoming shows** allows one choice per group.
3. Check the event count, limit and first three matching shows. Search by name without losing checked items. **Reset filters** clears your choices and keeps the scope. The preview updates as you choose filters and uses your saved feed settings. With JavaScript off, choose **Update preview**. You can build a link without saving changes.
4. Choose **Copy URL** and paste it into your calendar app’s subscription dialog. For **All dates**, you can also choose **Copy shortcode** and paste it into a WordPress post or page to publish the same link. If copying is unavailable, select the text and copy it manually.

A subscription can pick up rescheduled or cancelled shows. Importing an ICS file once gives you a snapshot.

Keep using your existing subscription URL. Google Calendar links and iCalendar files use the performance’s actual instant. The calendar app can display it in a different timezone. A date-only show on July 19–20 uses July 21 as the exclusive end in the file. RSS uses the local offset for timed shows and keeps a midnight date stamp for shows with no advertised hour.

On a cancelled show, the bundled listing offers **Download cancellation (iCalendar)** and removes the ticket and Google Calendar links. The event keeps its ID on each subscription. When a published change affects the event, the next refresh carries a new revision. Unchanged refreshes keep the same revision.

### Reuse a selection

Under **My calendar presets**, name the displayed preview and choose **Save as new preset**. Presets are private to your administrator account on this site. To make a change, select a preset, choose **Open preset**, adjust the filters and choose **Update from preview**. With JavaScript off, choose **Update preview** before saving. Preset actions reload the page, so save any unrelated settings first.

To rename a preset, enter a new name and choose **Rename selected**. To remove it, check **Confirm deletion** and choose **Delete selected preset**. Already shared links and shortcodes keep their original filters and continue to include new matching shows. Share a fresh link if subscribers should follow a different selection.

| Feed path on your site | What it contains |
| --- | --- |
| `/?feed=gigpress` | RSS for upcoming shows |
| `/?feed=gigpress-ical` | The existing upcoming iCalendar feed |
| `/?feed=gigpress-ical-all` | Past, ongoing and future shows |
| `/?feed=gigpress-ical-filtered&artist=12&venue=7` | All dates for artist 12 at venue 7 |
| `/?feed=gigpress-ical-stable` | The same all-dates selection with separate UUIDs for a planned subscription migration |

**Past shows to include** applies separately to each all-dates calendar. Leave it blank or enter `0` for the full matching archive. Enter `20` to include the 20 most recently ended shows that match the selection plus every matching ongoing and future show. The upcoming feeds have a separate limit.

### Publish a filtered calendar

Place `[gigpress_ical_all tour="9" text="Subscribe to the tour"]` in a page or post. For a direct subscription, append `/?feed=gigpress-ical-filtered&tour=9` to your site address. Replace the example numbers with GigPress IDs. Use positive IDs separated by commas in one parameter per group, such as `&artist=12,15&tour=3&venue=7,9`. GigPress sorts and deduplicates IDs and includes each show once. The original `gigpress-ical-all` URL stays site-wide.

The link and calendar use the current names, so renaming a venue leaves its subscription URL intact. A custom all-dates title appears before the selection. The shortcode's optional `text` changes the link label only. A show keeps its site-wide all-dates ID in every filtered calendar.

A valid selection with no shows returns an empty calendar. A malformed filter returns HTTP 400, a removed or unknown selection returns 404, and a temporary failure returns 503. The shortcode omits the link if it cannot resolve the selection.

Mark a show **cancelled** to publish a cancellation with the same event ID. Sold-out shows stay in the feed. Deleted shows drop out. Each calendar app controls when it refreshes and how it displays changes.

These feeds are public even if you hide the subscription links. The existing upcoming calendar can include the historical administrator email in its event IDs. Review the [calendar migration guide](docs/calendar-identity-migration.md) before switching subscribers to the UUID feed to avoid duplicates.

## Move shows with CSV

Under **GigPress → Import/Export**, download the blank template or export existing shows. You can filter the export by artist, tour and date.

Both export formats contain public shows only. The summary counts matching drafts and scheduled shows excluded from the file. If all dates are private, choose the blank template to start a new file.

Both import paths start with **Import as drafts**. Select **Import selected rows as drafts** after checking the preview. To make the dates public on confirmation, a publisher must choose **Publish immediately** before uploading, then **Import and publish selected rows**. To switch modes during review, cancel and upload again. A review started before upgrading can only create drafts.

Save the file as UTF-8. Each file can contain up to 5,000 shows and must fit within both 2 MB and the site’s upload limit. Repeat the header in each file if you split a schedule. Import spreadsheet columns as text to preserve leading zeroes, phone numbers and literal values.

**GigPress CSV** — Keep all 23 headers in their original order. This format uses WordPress site time, even at venues with a named default. Choose **Validate and preview CSV**.

**Show timezones** — Choose **Download CSV with timezones** or the 24-column template. The extra column comes last and is named `Show timezone`. Fill it on every row. Use a timezone from the show editor, such as `Europe/Vienna`, or enter `site` in lowercase. Blank values, abbreviations such as `CET` and numeric offsets such as `+01:00` need correction.

| Show timezone | What the destination saves |
| --- | --- |
| `America/New_York` | New York local time, including clock changes |
| `UTC` | The named UTC timezone |
| `site` | The destination site’s WordPress timezone, including a manual offset |

The 23-column **Download CSV** option warns how many named choices would be lost and asks you to confirm. If the destination site uses a different timezone, `site` still means the destination’s clock. Choose a named zone to preserve a specific city’s time. Importing shows leaves venue defaults unchanged.

**Custom CSV** — Choose **Map custom CSV** for a promoter’s schedule with a header row and up to 100 columns.

1. Check the first five records. If the columns look wrong, choose comma, semicolon or tab and select **Apply separator**.
2. Check the suggested matches. Assign Date, Artist, Venue, City and Country once each. Use the country codes in GigPress, such as `AT` for Austria and `UK` for the United Kingdom. Map optional fields or choose **Ignore**. Map **Show timezone** to keep named choices. Existing profiles without this field use site time. To associate existing posts, check **Include related-post associations** at upload and map the destination site's post IDs.
3. Choose `YYYY-MM-DD`, `DD.MM.YYYY`, `DD/MM/YYYY` or `MM/DD/YYYY` for all dates. Use 24-hour times such as `19:30` or `19:30:15`. Leave Time blank when unknown. Midnight is `00:00`.
4. Choose **Review mapped shows** and open a row to compare values. For example, `03/04/2026` means 3 April with day first and 4 March with month first. Confirm the interpretation of ambiguous dates or use **Back to mapping** to change it without uploading again.

### Reuse a mapping

On the custom mapping screen, open **Save this mapping**, enter a name and choose **Save new profile**. On your next upload, choose the profile and select **Apply profile**. If the columns changed, check the new assignments and date format, then confirm the layout. Choose **Update** to save those changes for next time.

Profiles are private to your account on this site. They save the layout, separator, date format and field choices. The profile omits uploaded shows, related-post permission and the publication choice. Use **Manage my mapping profiles** on the import screen to rename or delete a profile without changing any shows.

### Choose shows and correct problems

Both import paths start with every **Ready** row selected. Clear individual boxes or use **Clear selection** and select only the shows you want. **Select all ready** applies to every page. Changing pages saves your choices. With JavaScript disabled, use **Update selection** to refresh the total. Confirming the import rechecks the chosen shows and leaves all others unchanged.

| Review result | What to do |
| --- | --- |
| Already exists | Open the matching show and check its date, time, artist and venue. |
| Duplicate in file | Compare the earlier row indicated. Only the first matching row is eligible. |
| Conflict | Compare venue details or the two show timezones. A different zone for the same artist, venue, date and local time needs review. Correct the source or edit the existing show. |
| Invalid | Fix the indicated field or check the mapping and date format. |

When there are problems, use **Download correction CSV** during review or on the import results screen. The report lists source row numbers, fields, reasons and next steps. Correct the original schedule and retry the affected rows. Each new upload starts with drafts, even with a saved mapping. Matching shows keep their details and visibility. To publish an existing draft, use [Shows](#preview-and-publish-selected-drafts).

A review lasts 15 minutes. A new upload replaces it. The custom source stays private to your account and site until confirmation, cancellation or expiry. After import, the separate correction report is available for 15 minutes. Download it before leaving the results screen.

## Customize the listing

Copy the template partials you need from [templates/](templates/) to `gigpress-templates/` inside your child theme. GigPress checks the child theme, parent theme and `wp-content/gigpress-templates/` before using its bundled files. The [template guide](docs/public-template-adoption.md) covers the responsive layout, CSS classes and existing overrides.

## Retain or remove data

Uninstalling GigPress keeps your shows, artists, venues, tours and settings by default. To erase them, back up your site, enable **Delete GigPress data when uninstalling** under **GigPress → Settings → Advanced**, then delete the plugin. Related WordPress posts and theme templates remain. See the [WordPress readme](readme.txt) for individual record deletion and recovery details.

## Contribute

[Pull requests](https://github.com/DavidZenz/gigpress/pulls) are welcome. Describe the affected workflow, the WordPress and PHP versions you tested and how to reproduce the change. Use synthetic data for examples. The [compatibility workflow](.github/workflows/) shows the test matrix, and the [administration browser guide](tests/compat/ADMIN-BROWSER.md) explains how to start a disposable WordPress site.

Maintainers can follow the [release guide](docs/releasing.md) to reproduce an installation ZIP, run the full compatibility suite and review a candidate before publishing it.

Thanks to original author Derek Hogue (`mrherbivore`), fork maintainer [David Zenz](https://github.com/DavidZenz), and the [contributors](https://github.com/DavidZenz/gigpress/graphs/contributors) who have worked on GigPress.

Licensed under the [GNU General Public License, version 2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
