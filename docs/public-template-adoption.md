# Adopting the bundled public show layout

GigPress keeps the existing public template lookup order:

1. Child theme: `gigpress-templates/{filename}.php`
2. Parent theme: `gigpress-templates/{filename}.php`
3. `wp-content/gigpress-templates/{filename}.php`
4. The plugin's bundled `templates/{filename}.php`

The main listing's structural files are `shows-list-start.php`, `shows-list.php`, and `shows-list-end.php`. Each file resolves separately. Artist and tour headings and the subscription footer remain separate overrides in `shows-artist-heading.php`, `shows-tour-heading.php`, and `shows-list-footer.php`.

## Bundled responsive layout

When all three structural files resolve to GigPress's bundled files, GigPress adds the `gigpress-layout-bundled` class to the bundled table. The bundled stylesheet retains the wide table at wider viewports. At viewports up to 42em it stacks each show into labelled date, artist (when not already grouped), city, venue, country, and details rows. The actual labels are in the HTML. Long unbroken table values and grouped artist headings wrap within the content width. Time, admission, address, notes, ticket and external links, statuses, and available calendar actions remain visible and can wrap. Artist and tour headings remain outside their show blocks.

The table and its established hooks remain available to themes: `.gigpress-table`, `.gigpress-header`, `.gigpress-row`, `.gigpress-info`, `.gigpress-tour`, `.gigpress-heading`, `.gigpress-date`, `.gigpress-artist`, `.gigpress-city`, `.gigpress-venue`, `.gigpress-country`, `.gigpress-info-item`, and `.gigpress-info-label`. The bundled start partial still exposes `$cols` for later partials.

The show partial continues to receive `$showdata` and `$class`, along with `$artist`, `$group_artists`, `$total_artists`, `$scope`, `$cols`, and `$gpo`. Heading and footer partials keep their existing caller variables. Custom partials can keep using their current filenames, variables, and hooks.

## Keep drafts out of custom templates

GigPress selects published shows before it builds the listing, sidebar or related view. If your override renders the supplied `$showdata`, you can keep it. For an article link, check that `$showdata['related_url']` is nonempty and pass it through `esc_url()` when writing the `href` attribute. A public show can still have a private article.

For a custom selector, call `fetch_gigpress_artists()`, `fetch_gigpress_tours()` or `fetch_gigpress_venues()` without arguments. All three return public choices, even while a manager is viewing the page. A new name created inside a draft first appears when a published show uses it. Existing public artists can still have an empty calendar.

If your theme queries GigPress tables directly, review it before enabling drafts. A show scheduled for announcement becomes public on the first fresh request at or after the deadline. Its stored `show_publication` can still say `scheduled`. Checking that column or performance status alone gives the wrong result. For a direct query with the shows table aliased as `s`, use `gigpress_public_show_sql()` in the `WHERE` clause before counting or limiting results. Prefer the [Shows block or shortcode](../README.md#publish-your-first-show) so counts, filters, date limits and links follow the same rules as the listing.

To check the result, save a draft with a distinctive new venue name. Visit the page signed out and verify that the name is absent from both the page and its filter choices. Schedule an announcement and check again just before the deadline. At the deadline, use a fresh request that bypasses the page cache and verify the show appears once wherever it matches the filters.

## Show times and calendar actions

The original `$showdata['time']` still contains just the formatted clock. To adopt the bundled labels, use `$showdata['time_with_zone']` in `shows-list.php` and `related.php`. It is an HTML text fragment ready for display. It stays empty for an unspecified time. Midnight is a valid clock.

`$showdata['timezone_label']` contains only the escaped timezone text. It is empty for a show on site time or a date without a clock. The bundled `sidebar-list.php` adds the time line only when this label is present. Read the show’s saved timezone even if the venue now has a different default.

`$showdata['is_upcoming']` includes the last advertised day and respects the show’s timezone. Use the existing `ticket_link` fragment for tickets, Sold Out and Cancelled. For 2.11.0 timed sales, render `$showdata['ticket_link']` once, intact. It includes the current notice, eligible action and any eligible box-office phone. Only render a separate `ticket_phone` when `empty($showdata['timed_tickets'])`. Existing plain fields remain available to overrides and contain only currently eligible ticket contacts.

The `sale_notice` field is plain text. Escape it with `esc_html()` if you build your own display. Check `status` for a cancellation or sold-out date first. The `sale_state` values are `legacy`, `before_presale`, `presale`, `before`, `open`, `ended` and `unavailable`. The `before` state includes a gap before general sale. Keep pricing separate.

The complete fragment supports the local clock and automatic refresh when plugin scripts run. A custom link built from individual fields updates on the next page load. Avoid caching listings across sale boundaries. Downloaded files and third-party caches cannot be updated in place.

The calendar helper returns an empty string after expiry. For a cancellation, it offers only the iCalendar cancellation download. The existing `gcal` and `ical` fields are still available to older partials.

```php
if (!empty($showdata['time_with_zone'])) {
    echo '<span class="gigpress-info-item">' . $showdata['time_with_zone'] . '</span>';
}
if (function_exists('gigpress_public_calendar_actions')) {
    echo gigpress_public_calendar_actions($showdata);
}
```

Replace the existing clock and calendar markup when adopting this example. Keep the date line, status and other show details in place. If the same partial also serves older plugin versions, retain your earlier markup as a fallback.

## Multiple IDs in show listings

In GigPress 2.7.0, `$artist`, `$tour` and `$venue` still contain a positive integer for one selected ID or `false` otherwise. Keep the artist column visible for a flat listing of multiple artists. Use `$listing_filters` for the complete selection. Its optional `artist`, `tour` and `venue` entries are sorted arrays of distinct IDs.

If you copied the old footer, its last row cannot describe the complete selection. The bundled footer and empty template use the following branch when at least one group has several IDs. Keep your existing single-ID and site-wide links in the other branch. The bundled artist heading also omits individual subscription icons for these selections.

```php
if (!empty($gpo['display_subscriptions']) && !empty($listing_multi)) {
    echo gigpress_listing_subscription($listing_filters);
}
```

## Visitor filters and calendar links

[Visitor filters](../README.md#let-visitors-find-a-show) use the existing `before-menu.php` and `after-menu.php` hooks. The form appears above the listing, including when there are no matches. Keep both hooks outside any other form. With GigPress CSS disabled, give the controls room to wrap and retain a visible keyboard focus outline.

For an enabled listing, `$visitor` holds the form state and `$listing_filters` contains the effective artist, tour and venue IDs. In an owner footer or empty template, handle this case **before** any existing subscription links. Suppress per-artist links in the heading as well. This gives visitors one calendar for their selection even when the displayed month is empty.

```php
if (!empty($visitor)) {
    if (!empty($gpo['display_subscriptions'])) {
        echo gigpress_visitor_subscription($visitor);
    }
} else {
    // Keep the existing subscription logic for listings without visitor filters.
}
```

The helper includes the history explanation and an accessible link. Keep the existing `$no_results_message` visible in an empty listing. Invalid visitor choices display a recovery message in the form before any listing template runs. If you customize the tour heading, use a spanning data cell for the tour label so screen readers can still associate shows with the original column headers.

## Existing custom templates

Any owner-controlled start, body, or end partial prevents automatic bundled-layout opt-in for that listing. This applies to complete custom sets and mixed sets, such as a bundled start with an owner body or an owner start with a bundled body. Reusing legacy class names alone does not opt custom markup into the responsive rules. This keeps mixed partial combinations under owner control.

To adopt the bundled responsive CSS intentionally, first check that the custom structural markup has the same main-table and show-row structure. Add `gigpress-layout-bundled` to the outer show table, for example:

```php
<table class="gigpress-table <?php echo $scope; ?> gigpress-layout-bundled" cellspacing="0">
```

The class is the explicit opt-in marker. Keep the existing class and hook names when copying or adapting the bundled partials. The responsive labels in the bundled body partial use `.gigpress-mobile-label`; add equivalent labelled markup to an owner body partial if its phone view needs those labels.

The rules are part of the public `css/gigpress.css` stylesheet. They inherit the active theme's fonts, link colors, and content width. With GigPress CSS enabled, the plugin stylesheet loads before a child theme's `gigpress.css`, or the parent theme's file when no child file exists. When `disable_css` is enabled, GigPress enqueues neither stylesheet; if you still want the responsive layout, copy the scoped `.gigpress-layout-bundled` rules into a stylesheet your theme normally loads. Existing `disable_js` behavior does not control the layout or calendar-link visibility; the bundled calendar anchors remain ordinary links. The legacy calendar toggle and hidden-panel rules are scoped to tables without the bundled opt-in marker, so owner templates that retain those hooks can continue using the existing script.

Do not assume an older custom template receives the stacked layout simply because it uses the original filenames, classes, or CSS variables. Recheck complete and mixed override combinations after changing any of the three structural files.
