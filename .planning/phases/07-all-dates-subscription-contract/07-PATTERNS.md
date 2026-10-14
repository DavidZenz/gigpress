# Phase 07: All-Dates Subscription Contract - Pattern Map

**Mapped:** 2026-10-14
**Files analyzed:** 10 new/modified files
**Analogs found:** 10 / 10

## File Classification

| New/Modified File | Role | Data Flow | Closest Tracked Analog | Match Quality |
|---|---|---|---|---|
| `gigpress.php` | controller / route / config | request-response, event-driven | `gigpress.php` feed registration, head metadata, sanitizer, shortcode registration | exact |
| `output/ical.php` | service / utility | CRUD read, transform, streaming response | `output/ical.php` legacy selector and RFC 5545 serializer | exact |
| `admin/db.php` | config / migration | CRUD merge | `admin/db.php` default settings and merge helper | exact |
| `admin/settings.php` | component / controller | request-response, CRUD form | `admin/settings.php` Feeds group and generic escaped field renderer | exact |
| `scripts/gigpress-admin.js` | component | event-driven | `scripts/gigpress-admin.js` progressive export preview enhancement | role-match |
| `css/gigpress-admin.css` | config / component style | presentation transform | `css/gigpress-admin.css` scoped settings and progressive-enhancement rules | role-match |
| `tests/compat/public-feeds.php` | integration test | request-response, transform | `tests/compat/public-feeds.php` `ical-contract` fixture/parser/assertions | exact |
| `tests/compat/public-publishing.php` | test registry / dispatcher | event-driven dispatch | `tests/compat/public-publishing.php` fail-closed case registry | exact |
| `tests/compat/administration-settings.php` | integration test | CRUD, request-response, DOM transform | `tests/compat/administration-settings.php` settings/metadata checks | exact |
| `tests/compat/run.sh` | test orchestrator | batch | `tests/compat/run.sh` public case allowlists and retained-fixture contract | exact |

All analog paths above were verified with `git ls-files`. `templates/shows-list-footer.php` is intentionally excluded from the modification list: D-02/D-07 require it to remain unchanged, while tests should assert that it never gains the new link.

## Pattern Assignments

### `gigpress.php` (controller / route / config; request-response and event-driven)

**Analog:** `gigpress.php`

**Canonical query-form URL pattern** (lines 44-46):

```php
define('GIGPRESS_RSS', get_bloginfo('url') . '/?feed=gigpress');
define('GIGPRESS_ICAL', get_bloginfo('url') . '/?feed=gigpress-ical');
define('GIGPRESS_WEBCAL', str_replace('http://', 'webcal://', GIGPRESS_ICAL));
```

For the new contract, prefer one callable helper using `home_url('/')` plus `add_query_arg()` and reuse it in admin, metadata, and shortcode output. Do not persist the URL.

**Discovery metadata and visibility gate** (lines 160-182):

```php
function gigpress_head() {
	global $gpo;
	// ... stylesheet setup ...
	if(!empty($gpo['rss_head'])){
		echo('<link href="'.esc_url(GIGPRESS_RSS).'" rel="alternate" type="application/rss+xml" title="'.esc_attr($gpo['rss_title']).'" />
');
	}
}
```

Add the all-dates `text/calendar` link inside this existing `rss_head` branch. Apply `esc_url()` and `esc_attr()` at the HTML sink. Do not read `display_subscriptions` here.

**Feed registration** (lines 454-462):

```php
function add_gigpress_feeds() {
	add_feed('gigpress','gigpress_feed');
	add_feed('gigpress-ical','gigpress_ical');
}
```

Register `gigpress-ical-all` beside the two existing feeds. Preserve both existing callbacks and slugs.

**Settings authorization and validation** (lines 519-583):

```php
function register_gigpress_settings() {
	register_setting('gigpress', 'gigpress_settings', array('sanitize_callback' => 'gigpress_sanitize_settings'));
}

function gigpress_sanitize_settings($submitted) {
	$stored = get_option('gigpress_settings', array());
	// ... form-context and type checks ...
	$text = array('date_format', 'date_format_long', 'time_format', 'noupcoming', 'nopast', 'artist_label', 'tour_label',
		'external_link_label', 'buy_tickets_label', 'age_restrictions', 'related_heading', 'related', 'rss_title');
	// ...
	} else {
		$valid = strpos($value, "\0") === false;
	}
	// ... retain old value and add_settings_error() on invalid input ...
}
```

Add `ical_all_title` to the text whitelist. Preserve the blank string as the dynamic-default sentinel, reject non-scalars and NUL, and keep the previous stored value on invalid input. Keep the field in the existing Settings API form; no custom save endpoint.

**Shortcode registration** (lines 759-765):

```php
add_action('widgets_init', 'gigpress_load_widgets');

add_shortcode('gigpress_shows','gigpress_shows');
add_shortcode('gigpress_menu','gigpress_menu');
add_shortcode('gigpress_upcoming','gigpress_upcoming');
add_shortcode('gigpress_archive','gigpress_archive');
add_shortcode('gigpress_related_shows','gigpress_show_related');
```

Register `[gigpress_ical_all]` here. Its callback must return escaped markup, accept an optional text attribute through `shortcode_atts()`, and never consult `display_subscriptions`.

---

### `output/ical.php` (service / utility; CRUD read, transform, streaming response)

**Analog:** `output/ical.php`

**Shared RFC 5545 validation/encoding** (lines 3-59):

```php
function gigpress_ical_escape_text($value) {
	$value = wp_scrub_utf8((string) $value);
	// ... remove forbidden code points ...
	$value = str_replace('\\', '\\\\', $value);
	$value = str_replace(array("\r\n", "\r", "\n"), '\\n', $value);
	return str_replace(array(';', ','), array('\\;', '\\,'), $value);
}

function gigpress_ical_property($name, $value, $type = 'text') {
	// text, URI, DATE, and DATE-TIME validation
	return gigpress_ical_fold_line($name . ':' . $value);
}
```

Reuse these helpers for the all-dates calendar title and every event. Do not introduce a second encoder or use HTML escaping for calendar properties.

**Legacy selector contract** (lines 85-99):

```php
function gigpress_ical() {
	global $wpdb, $gpo;
	$further_where = '';
	if (isset($_GET['show_id'])) $further_where .= $wpdb->prepare(' AND s.show_id = %d', absint($_GET['show_id']));
	if (isset($_GET['artist'])) $further_where .= $wpdb->prepare(' AND s.show_artist_id = %d', absint($_GET['artist']));
	if (isset($_GET['tour'])) $further_where .= $wpdb->prepare(' AND s.show_tour_id = %d', absint($_GET['tour']));
	if (isset($_GET['venue'])) $further_where .= $wpdb->prepare(' AND s.show_venue_id = %d', absint($_GET['venue']));
	$limit = (!empty($gpo['rss_limit'])) ? $gpo['rss_limit'] : 100;
	$shows = $wpdb->get_results(
		$wpdb->prepare("SELECT * FROM " . GIGPRESS_ARTISTS . " AS a, " . GIGPRESS_VENUES . " as v, " . GIGPRESS_SHOWS . " AS s LEFT JOIN " . GIGPRESS_TOURS . " AS t ON s.show_tour_id = t.tour_id WHERE show_status != 'deleted' AND s.show_artist_id = a.artist_id AND s.show_venue_id = v.venue_id" . $further_where . " AND s.show_expire >= '" . GIGPRESS_NOW . "' ORDER BY s.show_date ASC, s.show_expire ASC, s.show_time ASC LIMIT %d", $limit)
	);
```

Leave this selection intact. Add a separate all-dates selector that excludes `deleted`, has no date predicate, ignores request filters, omits `rss_limit`, and orders chronologically with `show_id` as a deterministic final key.

**Streaming envelope/event renderer** (lines 119-169):

```php
header('Content-Type: text/calendar');
header('Content-Disposition: attachment; filename="' . $filename . '.ics"');
echo "BEGIN:VCALENDAR\r\n";
echo gigpress_ical_property('VERSION', '2.0', 'text');
// ... calendar properties ...
foreach ($shows as $show) {
	$showdata = gigpress_prepare($show, 'ical');
	// ... DTSTART/DTEND and details ...
	echo "BEGIN:VEVENT\r\n";
	echo gigpress_ical_property('SUMMARY', $plain['calendar_title'] ?? '', 'text');
	// ... remaining properties ...
	echo "END:VEVENT\r\n";
}
echo "END:VCALENDAR\r\n";
```

Extract the smallest shared calendar/event renderer so the two controllers provide their own `$shows`, title, and filename. Phase 7 must not change UID/cancellation semantics or add a history cap.

---

### `admin/db.php` (config / migration; CRUD merge)

**Analog:** `admin/db.php`

**Defaults and merge-on-missing pattern** (lines 83-145):

```php
$default_settings = array(
	// ...
	'rss_head' => 1,
	'rss_limit' => 100,
	'rss_list' => 1,
	'rss_title' => 'Upcoming shows',
	// ...
);

function gigpress_db_merge_settings($settings) {
	global $default_settings;
	foreach ($default_settings as $key => $value) {
		if (!array_key_exists($key, $settings)) $settings[$key] = $value;
	}
	return $settings;
}
```

Add `ical_all_title => ''`. The empty default is intentional: compute `get_bloginfo('name') . ' — ' . __('All dates', 'gigpress')` when reading it, so later site-title changes remain visible until the owner stores a nonblank override.

---

### `admin/settings.php` (component / controller; request-response and CRUD form)

**Analog:** `admin/settings.php`

**Feeds group declaration** (lines 40-45):

```php
'feeds' => array(__('Feeds', 'gigpress'), array(
	'rss_head' => array('checkbox', __('Make the GigPress RSS feed discoverable', 'gigpress'), __('Add the feed address to your site’s page headers for feed readers.', 'gigpress')),
	'display_subscriptions' => array('checkbox', __('Show RSS and iCalendar subscription links', 'gigpress'), __('Display subscription links alongside your shows. Feed redirect plugins may affect these feeds.', 'gigpress')),
	'rss_title' => array('text', __('RSS and iCalendar feed title', 'gigpress'), __('The title shown in feed readers and calendar applications.', 'gigpress')),
	'rss_limit' => array('number', __('RSS and iCalendar feed limit', 'gigpress'), __('Maximum shows included in each feed. An empty or zero limit uses the existing default of 100.', 'gigpress')),
)),
```

Place the all-dates title and derived URL/Copy row in this section. The URL is display-only and must never be included in `gigpress_settings`.

**Accessible, late-escaped field rendering** (lines 70-129):

```php
<section class="gp-settings-section" aria-labelledby="gp-settings-<?php echo esc_attr($slug); ?>">
  <h2 id="gp-settings-<?php echo esc_attr($slug); ?>" tabindex="-1"><?php echo esc_html($section[0]); ?></h2>
  <!-- ... -->
  <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
  <!-- ... -->
  <input type="<?php echo esc_attr($input_type); ?>" class="regular-text" id="<?php echo esc_attr($id); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" aria-describedby="<?php echo esc_attr($help_id); ?>" />
  <p class="description" id="<?php echo esc_attr($help_id); ?>"><?php echo esc_html($help); ?></p>
</section>
```

Use a labelled `readonly` text input for the canonical URL, a `type="button"` Copy button, and a nearby status node referenced by accessible text. Keep the URL selectable without JavaScript.

---

### `scripts/gigpress-admin.js` (component; event-driven)

**Analog:** `scripts/gigpress-admin.js`

**Scoped progressive enhancement** (lines 5-66):

```javascript
var exportFilters = document.querySelector('.gp-import-export .gp-csv-export-filters');
var exportDownload = document.querySelector('.gp-import-export .gp-csv-download');
var exportSummary = document.getElementById('gp-export-summary');
if (exportFilters && exportDownload && exportSummary && exportPreview.nonce && window.ajaxurl) {
	// ... scoped handlers ...
	exportSummary.textContent = /* translated template result */;
	// ...
	if (control) control.addEventListener('change', refreshExportPreview);
}
```

Follow the same guard-first approach: locate the URL field, button, and status; do nothing if absent. Use `textContent` for status. Try `navigator.clipboard.writeText()`, catch rejection, select/focus the input, attempt the compatibility copy fallback, and leave the URL selected with manual-copy feedback if both fail.

---

### `css/gigpress-admin.css` (config / component style; presentation transform)

**Analog:** `css/gigpress-admin.css`

**Admin-surface scoping** (lines 289-308):

```css
.gp-options .gp-settings-jump ul {
	display: flex;
	flex-wrap: wrap;
	gap: .5em 1.5em;
}
.gp-options .gp-settings-section .regular-text {
	max-width: 100%;
}
```

Only add CSS if native WordPress form controls do not produce a usable URL/Copy row. Scope any rule beneath `.gp-options`; preserve responsive width and visible focus. No public stylesheet change is needed.

---

### `tests/compat/public-feeds.php` (integration test; request-response and transform)

**Analog:** `tests/compat/public-feeds.php`

**Fail-closed case selection and state restoration** (lines 162-190):

```php
function gigpress_public_feeds_case($case) {
	global $wpdb, $gpo;
	$valid = array('rss-contract', 'ical-contract', 'empty-contracts');
	if (!in_array($case, $valid, true)) return array('case' => $case, 'checks' => array('known_feed_case' => false));
	$seed = gigpress_public_feeds_seed();
	if (!$seed) return array('case' => $case, 'checks' => array('feed_fixture_seeded' => false), 'reason' => 'hostile feed fixture could not be seeded');
	$oldSettings = $gpo;
	$storedSettings = get_option('gigpress_settings');
	// ...
}
```

Add `ical-all-contract` to `$valid`. Extend the fixture with historical, ongoing, future, and deleted rows plus filter IDs and an `rss_limit` below total membership. Restore options/rows in the existing cleanup path.

**Anonymous endpoint plus independent parser assertions** (lines 288-313, 350-377):

```php
$filterReads = gigpress_public_feeds_http(/* anonymous URLs */);
$filterParsed = array_map(function ($response) {
	return gigpress_public_feeds_parse_ical($response['body']);
}, $filterReads);

foreach ($allIcalResponses as $response) {
	$parsed = gigpress_public_feeds_parse_ical($response['body']);
	$formatChecks = $formatChecks && $parsed['valid_envelope']
		&& $parsed['crlf_only'] && $parsed['within_limits'] && $parsed['valid_utf8_lines'];
}

$checks['ical_independent_parser_confirms_crlf_envelope_types_folds_and_utf8'] = /* boolean */;
$checks['ical_public_reads_leave_migrated_rows_settings_schema_and_links_unchanged'] = $before === $after;
```

Make every check a nonempty boolean. Assert exact all-dates membership/order, deleted exclusion, filter/limit independence, effective title, hostile title encoding, and legacy `ical-contract` behavior side by side.

---

### `tests/compat/public-publishing.php` (test registry / dispatcher; event-driven dispatch)

**Analog:** `tests/compat/public-publishing.php`

**Exact registry and record validation** (lines 4-39, 105-117):

```php
function gigpress_public_publishing_case_registry() {
	return array(
		// ...
		array('case' => 'ical-contract', 'module' => $root . 'public-feeds.php', 'callback' => 'gigpress_public_feeds_case'),
	);
}

function gigpress_public_publishing_valid_registry($registry) {
	$expected = array(/* exact case names */);
	// reject missing, duplicate, malformed, or extra entries
}

function gigpress_public_publishing_validate_record($case, $record, $output) {
	$checks = /* ... */;
	$booleanChecks = $wellFormed && !array_filter($checks, function ($value) { return !is_bool($value); });
	$passed = $booleanChecks && !array_filter($checks, function ($value) { return $value !== true; });
	// ...
}
```

Register `ical-all-contract` in the registry, exact expected list, and required list. Keep failure closed for empty checks, nonboolean checks, emitted output, duplicates, and unknown cases.

---

### `tests/compat/administration-settings.php` (integration test; CRUD, request-response, DOM transform)

**Analog:** `tests/compat/administration-settings.php`

**DOM-based safe-output verification** (lines 17-24, 47-75, 97-123):

```php
function gigpress_administration_settings_dom($html) {
	$dom = new DOMDocument();
	$previous = libxml_use_internal_errors(true);
	$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
	// ...
	return new DOMXPath($dom);
}

$html = gigpress_administration_settings_render($baseline);
$xpath = gigpress_administration_settings_dom($html);
$checks['hostile_attributes_encoded'] = /* exact DOM value and no injected nodes */;

ob_start(); gigpress_head(); $feed_html = ob_get_clean();
$feed_dom = gigpress_administration_settings_dom($feed_html);
$checks['feed_discovery_title_is_encoded_attribute'] = /* exact decoded attribute and no script */;
```

Extend the Feeds expected-key list with `ical_all_title`. Check blank-default title changes with the site title, custom title independence from `rss_title`, URL field/button/status presence regardless of `display_subscriptions`, metadata's `rss_head` matrix, and hostile values at both admin and `<head>` sinks.

**Settings lifecycle pattern** (lines 200-218, 245-258):

```php
update_option('gigpress_settings', $baseline);
$html = gigpress_administration_settings_render($baseline);
$checks['registered_sanitize_callback'] = /* ... */;
// submit through the real registered sanitizer
$saved = get_option('gigpress_settings');
$checks['exact_baseline_owned_keys_preserved'] = $saved === $expected;
```

Exercise the real Settings API sanitizer rather than calling an isolated helper only. Verify blank is accepted, NUL/non-scalar input retains the prior value, and no stored derived URL/title appears for an uncustomized site.

---

### `tests/compat/run.sh` (test orchestrator; batch)

**Analog:** `tests/compat/run.sh`

**Case allowlist and retained-fixture exactness** (lines 550-558, 1459-1474, 1623-1631):

```bash
if [[ "$scenario" == public-publishing ]]; then
  [[ "$upgrade_case" =~ ^(tracer-1\.4|...|ical-contract|empty-contracts|all)$ ]] || fail "unsupported public-publishing case: $upgrade_case"
fi

[[ "$public_case" =~ ^(tracer-1\.4|...|ical-contract|empty-contracts|all)$ ]] || fail "unknown public fixture case"

printf '%s\n' "$result" | jq -e '
  .status == "PASS"
  and .public_publishing.required_cases == [/* exact ordered set */]
  and ([.public_publishing.cases[].case] == .public_publishing.required_cases)
  and ([.public_publishing.cases[] | .status == "PASS" and (.checks|length)>0 and .assertion_count == (.checks|length) and ([.checks[]]|all)]|all)
' >/dev/null || fail "retained public registry is missing, duplicated, empty or failed"
```

Add `ical-all-contract` everywhere the public case set is enumerated, including the matrix allowlist, retained fixture allowlist, and exact jq array. Update count-specific diagnostic text such as “nine-case” when the registry becomes ten cases.

## Shared Patterns

### Authorization and lifecycle

**Source:** `gigpress.php:519-583`, `admin/settings.php:67-136`

Apply to the title setting only. Keep it inside the existing `register_setting('gigpress', ...)` and `options.php` form lifecycle. The public feed, metadata, and shortcode are intentionally anonymous/public and must not gain an auth guard.

### Context-specific escaping

**Sources:** `gigpress.php:177-181`, `admin/settings.php:70-129`, `output/ical.php:3-59`

- HTML URL: `esc_url()`
- HTML attribute/value: `esc_attr()`
- Visible shortcode/status text: `esc_html()` in PHP and `textContent` in JavaScript
- iCalendar text: `gigpress_ical_property(..., 'text')`
- iCalendar URL: `gigpress_ical_property(..., 'uri')`

Never pass HTML-escaped data into the iCalendar encoder and never output stored text into HTML without sink-specific escaping.

### Dynamic default

**Sources:** `admin/db.php:83-145`, `gigpress.php:525-583`

Store `ical_all_title` as blank by default. A single effective-title helper returns the current site title plus translated “All dates” only when the stored override is blank. This preserves automatic updates after WordPress site-title changes.

### Independent visibility contracts

**Sources:** `gigpress.php:160-182`, `templates/shows-list-footer.php:14-34`

- `rss_head` controls RSS and all-dates metadata.
- `display_subscriptions` continues to control only the legacy footer links.
- Admin URL/title remain available regardless of either checkbox.
- `[gigpress_ical_all]` renders whenever explicitly placed.
- Do not modify `templates/shows-list-footer.php`.

### Error and fallback behavior

**Sources:** `gigpress.php:525-583`, `scripts/gigpress-admin.js:5-66`

Invalid saved input retains the old value and adds a WordPress settings error. Missing/rejected Clipboard API support must degrade to selection/fallback/manual-copy feedback; it must not make the URL unavailable.

### Test contract

**Sources:** `tests/compat/public-publishing.php:19-39,83-118`, `tests/compat/public-feeds.php:288-377`

Every new case must be named in all fail-closed registries, return at least one boolean assertion, emit no unparsed output, and exercise anonymous HTTP responses through the independent iCalendar parser. Snapshot read-only state before/after feed requests.

## No Analog Found

None. The repository already contains a direct analog or an established same-file extension point for every Phase 07 file.

## Metadata

**Analog search scope:** plugin root, `admin/`, `output/`, `scripts/`, `css/`, `templates/`, `tests/compat/`

**Tracked-source gate:** verified all named analogs with `git ls-files`; no runtime mirror or ignored install path is referenced.

**Pattern families:** 5 — WordPress registration/sanitization, iCalendar serialization, admin settings/progressive enhancement, compatibility registry, batch harness.

**Pattern extraction date:** 2026-10-14
