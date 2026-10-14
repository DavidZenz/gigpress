# Phase 08: Archive Selection and Calendar Semantics - Pattern Map

**Mapped:** 2026-10-14  
**Files analyzed:** 6  
**Analogs found:** 6 / 6

## File Classification

| New/Modified File | Role | Data Flow | Closest Analog | Match Quality |
|---|---|---|---|---|
| `output/ical.php` | service | request-response, batch | `output/ical.php` (`gigpress_ical_all()` / `gigpress_ical_render()`) | exact |
| `gigpress.php` | config | request-response, transform | `gigpress.php` (`gigpress_sanitize_settings()`) | exact |
| `admin/settings.php` | component | request-response | `admin/settings.php` (Feeds section controls) | exact |
| `admin/db.php` | config | transform | `admin/db.php` (`$default_settings`) | exact |
| `tests/compat/public-feeds.php` | test | request-response, batch | `tests/compat/public-feeds.php` (`ical-all-contract`) | exact |
| `tests/compat/administration-settings.php` | test | request-response | `tests/compat/administration-settings.php` (all-dates settings checks) | exact |

## Pattern Assignments

### `output/ical.php` (service, request-response and batch)

**Analog:** `output/ical.php` — the separate public selectors and shared serializer already provide both seams. The all-dates selector is at lines 122-130; serializer is at lines 133-187. Keep `gigpress_ical()` (lines 85-119) untouched so its filters and `rss_limit` remain legacy-only.

**Independent route and selector pattern** (lines 85-130):

```php
$limit = (!empty($gpo['rss_limit'])) ? $gpo['rss_limit'] : 100;
// legacy gigpress_ical() query, including filters and LIMIT

function gigpress_ical_all() {
    global $wpdb;
    $shows = $wpdb->get_results(
        "SELECT * FROM ... WHERE s.show_status != 'deleted' ..."
        . " ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC, s.show_id ASC"
    );
    gigpress_ical_render($shows, gigpress_ical_all_title(), $filename, true);
}
```

Build cap membership only in `gigpress_ical_all()`: blank/zero selects every non-deleted show; positive cap constrains past shows with a database-side top-N derived relation ranked by `show_expire DESC` and deterministic tie breakers, then combines that relation with all rows whose `show_expire >= GIGPRESS_NOW`. Page the combined relation in the existing ascending `(show_date, show_expire, show_time, show_id)` order, retaining only scalar cap/cursor values in PHP rather than an N-sized ID array or placeholder list. Retain the trailing `show_id` in both `ORDER BY` and the lexicographic continuation predicate. The final SQL shape must satisfy the production-shaped benchmark/EXPLAIN gate before any index decision.

**Shared RFC 5545 serializer pattern** (lines 133-187):

```php
echo "BEGIN:VCALENDAR\r\n";
echo gigpress_ical_property('METHOD', 'PUBLISH', 'text');
...
echo "BEGIN:VEVENT\r\n";
echo gigpress_ical_property('SUMMARY', $plain['calendar_title'] ?? '', 'text');
echo gigpress_ical_property('DESCRIPTION', $details, 'text');
echo gigpress_ical_property('LOCATION', $plain['calendar_location'] ?? '', 'text');
echo gigpress_ical_property('UID', $uid, 'text');
echo gigpress_ical_property('URL', $showdata['permalink'] ?? get_bloginfo('url'), 'uri');
```

Keep existing text, URI, date, and folding helpers (lines 3-83). Replace only the date/email-dependent UID at lines 174-175 with a deterministic all-dates UID based on `show_id` and the canonical site host. Emit `gigpress_ical_property('STATUS', 'CANCELLED', 'text')` only for `show_status === 'cancelled'`, retaining all normal fields and calendar `METHOD:PUBLISH`.

### `gigpress.php` (config, request-response and transform)

**Analog:** `gigpress.php` — settings registration/sanitization at lines 550-614 and feed-route registration at lines 461-492.

**Settings validation pattern** (lines 550-614):

```php
register_setting('gigpress', 'gigpress_settings', array('sanitize_callback' => 'gigpress_sanitize_settings'));
...
$editable = array_merge($flags, $text, array_keys($choices), array('shows_page', 'rss_limit', 'related_category'));
...
$valid = is_scalar($value) && !is_float($value);
...
} elseif ($key === 'rss_limit' || $key === 'related_category') {
    if ($key === 'rss_limit' && $value === '') {
        $stored[$key] = '';
        continue;
    }
    $valid = preg_match('/^[0-9]+$/D', $value) === 1 && (float) $value <= PHP_INT_MAX;
    $value = (int) $value;
}
...
add_settings_error('gigpress_settings', 'gigpress-settings-' . $key, ...);
```

Add the cap option to the editable numeric branch alongside `rss_limit`, with blank preserved and valid unsigned integers converted to integer. Invalid non-scalars, floats, negatives, and invalid text must leave its existing value intact and call `add_settings_error()`. Do not reuse or change the `rss_limit` key.

**Public feed registration pattern** (lines 461-470):

```php
add_feed('gigpress-ical', 'gigpress_ical');
add_feed('gigpress-ical-all', 'gigpress_ical_all');
```

No route change is needed: retain both registrations exactly.

### `admin/settings.php` (component, request-response)

**Analog:** `admin/settings.php` — Feeds metadata rows at lines 40-45; standard field rendering at lines 82-151; all-dates URL row at lines 152-163.

**Feeds control declaration pattern** (lines 40-45):

```php
'feeds' => array(__('Feeds', 'gigpress'), array(
    'rss_limit' => array('number', __('RSS and iCalendar feed limit', 'gigpress'), ...),
    'ical_all_title' => array('text', __('All-dates calendar title', 'gigpress'), ...),
)),
```

Add `ical_all_past_limit` immediately after `ical_all_title`, using `number`, the locked label `Past shows to include`, and the exact locked help text. This location renders it directly below the existing all-dates URL because that URL's manual row follows the configured Feeds fields.

**Native number and accessible-row pattern** (lines 82-151):

```php
$input_type = $type === 'format' ? 'text' : $type;
if ($type === 'number' && $value !== '' && !preg_match('/\A[0-9]+\z/', $value)) $input_type = 'text';
...
<tr id="gp-setting-row-<?php echo esc_attr($key); ?>">
...
<input type="<?php echo esc_attr($input_type); ?>" ...
  <?php if ($input_type === 'number') echo 'min="0" step="1"'; ?>
  aria-describedby="<?php echo esc_attr($help_id); ?>" />
```

Use this rendering path; it preserves blank default display, labels, `aria-describedby`, and safe handling of legacy invalid stored values.

### `admin/db.php` (config, transform)

**Analog:** `admin/db.php` — defaults at lines 90-122 and merge helper at lines 136-144.

**Blank-default and migration-safe merge pattern**:

```php
'rss_title' => 'Upcoming shows',
'ical_all_title' => '',
...
function gigpress_db_merge_settings($settings) {
    global $default_settings;
    foreach ($default_settings as $key => $value) {
        if (!array_key_exists($key, $settings)) $settings[$key] = $value;
    }
}
```

Add `ical_all_past_limit => ''` beside `ical_all_title`. Do not create a migration: this merge makes the missing key visible as a blank unlimited setting while preserving stored settings.

### `tests/compat/public-feeds.php` (test, request-response and batch)

**Analog:** `tests/compat/public-feeds.php` — independent iCalendar parser at lines 108-163 and `ical-all-contract` at lines 405-554.

**Fixture, route-read, and independent-membership pattern** (lines 405-454):

```php
$limitOption['rss_limit'] = 1;
update_option('gigpress_settings', $limitOption);
$allUrls = array($allBase, $allBase . '&show_id=1891', ...);
$allReads = gigpress_public_feeds_http($allUrls);
$expectedRows = $wpdb->get_results("SELECT show_id, show_date, show_expire, show_time ...");
usort($expectedRows, function ($left, $right) { ... });
$allMembership = $allMembership
    && gigpress_public_feeds_ical_ids($parsed) === $expectedIds;
```

Extend this one case: seed historical rows across a forced internal page boundary, an end-date tie, a multi-day record, cancelled and sold-out past rows, an ongoing row, future row, and deleted row. Assert blank/missing/zero unlimited membership; positive N selects N most recent past by end date; all ongoing/future remain; each ID appears once in chronological display order; and legacy query selectors/`rss_limit` behavior remains unchanged.

**Calendar semantic assertions** (lines 108-163, 465-510): use the parser's per-property event map to compare a target event across date/time/title/details/location/link/status edits. Assert stable UID; `STATUS:CANCELLED` only while cancelled; unchanged summary/description/location/URL/dates for the cancelled event; and same UID after activation returns.

### `tests/compat/administration-settings.php` (test, request-response)

**Analog:** `tests/compat/administration-settings.php` — all-dates title lifecycle checks at lines 26-100, control DOM checks at lines 103-173, section group map at lines 251-331, and numeric validation matrix at lines 404-483.

**Default/merge and invalid-storage pattern** (lines 36-82):

```php
unset($legacy['ical_all_title']);
$merged = gigpress_db_merge_settings($legacy);
$checks['all_dates_title_missing_default_blank'] = ... === '';
...
$prior = get_option('gigpress_settings');
update_option('gigpress_settings', array('ical_all_title' => array('invalid')));
$checks['all_dates_title_non_scalar_retains_prior_with_text_error'] =
    get_option('gigpress_settings') === $prior && count($non_scalar_errors) === 1;
```

Mirror this for the cap: default/legacy-missing value is blank, valid blank/zero/positive values save, invalid values preserve prior storage with one error, and unrelated/unknown/falsey values survive.

**Section and DOM placement pattern** (lines 251-331):

```php
'feeds' => array('Feeds', array(
    'rss_head', 'display_subscriptions', 'rss_title', 'rss_limit', 'ical_all_title'
)),
...
$controls = $xpath->query('//section[@aria-labelledby="' . $id . '"]//input[...]');
$checks['semantic_row_' . $key] = ...;
```

Add the cap to the Feeds membership list, then assert its number input, blank value, label, exact helper copy, row placement after the title and URL, and `min="0" step="1"` accessibility attributes.

## Shared Patterns

### Persistence and validation
**Sources:** `admin/db.php:90-144`, `gigpress.php:550-614`  
**Apply to:** cap default, save, and tests.

Store a blank sentinel in `$default_settings`; register it in `$editable`; use the existing scalar/not-float gate, unsigned-integer regex, `PHP_INT_MAX` check, and settings error path. Preserve stored data if validation fails.

### Feed isolation
**Sources:** `output/ical.php:85-130`, `gigpress.php:461-470`  
**Apply to:** all-dates membership implementation and regression tests.

`gigpress-ical` owns filters and `rss_limit`; `gigpress-ical-all` owns its unfiltered non-deleted selection. Keep both routes registered and query paths independent.

### iCalendar serialization safety
**Source:** `output/ical.php:3-83, 133-187`  
**Apply to:** UID and cancellation additions.

Always route controlled and show-derived values through `gigpress_ical_property()`; do not hand-format calendar lines. Preserve VCALENDAR `METHOD:PUBLISH`; add VEVENT `STATUS:CANCELLED` conditionally.

### Compatibility assertions
**Sources:** `tests/compat/public-feeds.php:108-163, 405-554`; `tests/compat/administration-settings.php:26-173, 251-483`  
**Apply to:** every phase behavior change.

Extend existing named cases instead of creating a harness. The parser already captures arbitrary VEVENT properties, and the DOM harness already validates settings control grouping, help association, and persistence behavior.

## No Analog Found

None. Every needed change extends an existing, tracked Phase 7 feed/settings/test seam.

## Metadata

**Analog search scope:** `output/`, repository root, `admin/`, `tests/compat/`  
**Files scanned:** 6 tracked source/test files  
**Pattern extraction date:** 2026-10-14
