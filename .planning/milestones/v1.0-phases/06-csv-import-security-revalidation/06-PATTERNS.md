# Phase 6: CSV Import Security Revalidation - Pattern Map

**Mapped:** 2026-10-14  
**Files analyzed:** 1 expected modified file  
**Analogs found:** 4 relevant tracked source/test analogs

## File Classification

| New/Modified File | Role | Data Flow | Closest Analog | Match Quality |
|-------------------|------|-----------|----------------|---------------|
| `tests/compat/csv-import.php` | test | batch validation + CRUD/readback | Existing `import-rows` case in the same file | exact |

The current code already implements the requested escaping and URL checks. Research identifies the smallest remaining evidence gap in the existing `import-rows` regression: read back the same hostile artist name from storage, and make blank optional-URL acceptance explicit. No new fixture or production file is currently indicated. If source review finds a behavioral defect, use the source seams below and keep changes within SEC-01/SEC-02.

## Pattern Assignments

### `tests/compat/csv-import.php` (test, batch validation + CRUD/readback)

**Analog:** the existing `import-rows` case in `tests/compat/csv-import.php` (tracked).

The case loads the CSV module and its tracked fixture inside the WordPress compatibility runner, stores assertions in `$checks`, snapshots the plugin tables around write-sensitive behavior, and returns a structured PASS/FAIL result. Extend this case and its existing fixture rather than adding another test harness.

**Fixture and setup pattern** (lines 3-9, 15-18):

```php
function gigpress_csv_import_snapshot() {
	global $wpdb;
	$snapshot = array();
	foreach (array('shows' => GIGPRESS_SHOWS, 'artists' => GIGPRESS_ARTISTS, 'venues' => GIGPRESS_VENUES, 'tours' => GIGPRESS_TOURS) as $name => $table) $snapshot[$name] = $wpdb->get_results('SELECT * FROM ' . $table . ' ORDER BY 1', ARRAY_A);
	$snapshot['related_posts'] = $wpdb->get_results('SELECT ID, post_title, post_status, post_content FROM ' . $wpdb->posts . ' ORDER BY ID', ARRAY_A);
	return $snapshot;
}

function gigpress_csv_import_case($case) {
	global $wpdb, $admin, $gpo;
	require_once WP_PLUGIN_DIR . '/gigpress/admin/csv.php';
	$fixture = require WP_PLUGIN_DIR . '/gigpress/tests/compat/fixtures/csv/import-records.php';
	$checks = array('selected_case' => in_array($case, array('import-rows', 'import-retry', 'upload-guards'), true));
```

The fixture's base row has empty `Artist URL`, `Venue URL`, `Ticket URL`, and `External URL` cells (`tests/compat/fixtures/csv/import-records.php:5-8`, tracked). Reuse that row for the blank-URL assertion.

**Validation-before-write and feedback pattern** (lines 60-92):

```php
foreach (array(GIGPRESS_SHOWS, GIGPRESS_ARTISTS, GIGPRESS_VENUES, GIGPRESS_TOURS) as $table) $wpdb->query('DELETE FROM ' . $table);
$beforeBoundedValidation = gigpress_csv_import_snapshot();
// $boundedCases includes invalid Artist URL, Venue URL, Ticket URL, and External URL values.
foreach ($boundedCases as $name => $caseSpec) {
	$row = $fixture['base']; $row[$caseSpec[0]] = $caseSpec[1];
	$boundedOutcomes[$name] = gigpress_csv_import_records(array($row));
}
$afterBoundedValidation = gigpress_csv_import_snapshot();
$checks['schema_bounded_values_rejected_before_all_writes_and_retry_is_clean'] = $allBoundedRejected
	&& $beforeBoundedValidation === $afterBoundedValidation;
```

The actual case table maps each invalid-URL case to its column, then checks `field`, `reason`, and `next_step` (`tests/compat/csv-import.php:87-92`). Preserve that field-specific failure contract. The test owns disposable WordPress fixture tables; keep destructive cleanup and DB snapshots inside this runner-owned test case.

**Exact stored-value readback pattern** (lines 98-120):

```php
$first = gigpress_csv_persist_record($literalPrepared);
$storedShow = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . GIGPRESS_SHOWS . ' WHERE show_id = %d', (int) ($first['show_id'] ?? 0)), ARRAY_A);
$storedArtist = $storedShow ? $wpdb->get_row($wpdb->prepare('SELECT artist_name, artist_url FROM ' . GIGPRESS_ARTISTS . ' WHERE artist_id = %d', $storedShow['show_artist_id']), ARRAY_A) : null;
$storedVenue = $storedShow ? $wpdb->get_row($wpdb->prepare('SELECT venue_url FROM ' . GIGPRESS_VENUES . ' WHERE venue_id = %d', $storedShow['show_venue_id']), ARRAY_A) : null;
```

Reuse the safe `$wpdb->prepare()` readback pattern for the hostile row's imported artist ID, and compare `artist_name` directly to the original hostile CSV value. Current checks at lines 121-126 prove import success and escaped/inert output, but do not read back the stored value for that same hostile input; the exact-name assertion at lines 113-120 applies to a different literal row.

**Rendering assertion pattern** (lines 121-126):

```php
$hostileRow = $fixture['base']; $hostileRow['Artist'] = '<img src=x onerror=alert(1)>'; $hostileRow['Artist URL'] = 'https://artist.example.test/hostile'; $hostileRow['Date'] = '2032-05-07';
$hostileImport = gigpress_csv_import_records(array($hostileRow));
ob_start(); gigpress_artists(); $artistAdminHtml = ob_get_clean();
$checks['hostile_artist_import_succeeded'] = ($hostileImport['counts']['imported'] ?? 0) === 1;
$checks['hostile_artist_name_is_escaped_in_admin'] = strpos($artistAdminHtml, esc_html(wptexturize($hostileRow['Artist']))) !== false;
$checks['hostile_artist_event_handler_is_not_rendered'] = strpos($artistAdminHtml, '<img src=x onerror=alert(1)>') === false;
```

Add the same-row exact storage readback beside these assertions. Keep the HTML assertion against the fully rendered Artists admin page, including the optional URL link behavior.

**Blank optional URLs and accepted URL preservation:** add a separately named check next to `blank_time_end_date_and_exact_literals` (`tests/compat/csv-import.php:26-27`) that confirms the base row prepares successfully with all four URL values still `''`. The existing exact-storage check at lines 113-120 demonstrates the pattern for accepted URLs: prepare the untouched submitted strings and compare stored artist, venue, ticket, and external URL fields with those exact inputs.

**Assertion/result pattern:** the case collects named booleans in `$checks` and fails if any value is false (`tests/compat/csv-import.php:187-191`). Keep new checks deterministic, give the blank-URL and hostile-name storage checks explicit names, and do not assert on values after sanitizing or rewriting them.

---

## Read-Only Integration Seams

These tracked files are behavior sources to inspect or verify; current research does not indicate production edits are needed.

### URL validation and prepared-row boundary

**Source:** `admin/csv.php` (tracked), `gigpress_csv_valid_optional_url()` at lines 48-54 and row validation at lines 145-192.

```php
function gigpress_csv_valid_optional_url(string $value): bool {
	if ($value === '') return true;
	if (preg_match('/[\x00-\x20\x7f\\\\]/', $value)) return false;
	$parts = wp_parse_url($value);
	if (!is_array($parts) || empty($parts['host']) || empty($parts['scheme'])) return false;
	if (!in_array(strtolower($parts['scheme']), array('http', 'https'), true)) return false;
	return esc_url_raw($value, array('http', 'https')) === $value;
}
```

The four URL columns are checked before the function returns a `prepared` record (`admin/csv.php:161-192`). `gigpress_csv_import_records()` only sends a `prepared` record to `gigpress_csv_persist_record()` (`admin/csv.php:265-275`). Preserve the original validated values; the sanitizer equality check rejects rewrites rather than storing them.

### Artists table output sink

**Source:** `admin/artists.php` (tracked), line 160.

```php
<td><?php if(!empty($artist->artist_url)) echo '<a href="'.esc_url($artist->artist_url).'">'; echo esc_html(wptexturize($artist->artist_name)); if(!empty($artist->artist_url)) echo '</a>';?></td>
```

Retain `esc_html()` on the name and `esc_url()` on the optional `href`; do not sanitize the stored name to make this test pass.

### Import authorization and request tests

**Sources:** `admin/csv.php:308-317` (tracked) and `tests/compat/csv-workflows.php:56-65` (tracked).

The import handler gates on the configured management capability, POST method, `gpaction=import`, then verifies the `gigpress-action` nonce before upload processing. The workflow test exercises unauthorized user, wrong method, and invalid nonce, and compares the DB snapshot before and after denied requests. Keep capability and nonce protections distinct; SEC-01 requires both to remain.

### CSV feedback rendering

**Source:** `admin/import-export.php` (tracked), lines 20-30.

```php
$html .= '<li><p>' . esc_html($detail) . '</p>';
if (!empty($item['next_step'])) $html .= '<p>' . esc_html((string) $item['next_step']) . '</p>';
```

The row's field name, reason, and correction guidance are assembled into `$detail` before this output sink. Preserve output escaping if any feedback path changes.

## Shared Patterns

### Row validation before persistence

**Sources:** `admin/csv.php:145-192,265-275`; `tests/compat/csv-import.php:62-92,98-112`.

Validate the complete CSV row first. A rejected URL outcome carries its field name and correction guidance; only prepared outcomes reach persistence. Test that the four invalid URL values produce the correct field details and the pre/post plugin-table snapshots are identical.

### Preserve values, encode at output

**Sources:** `admin/csv.php:48-54`; `admin/artists.php:160`; `tests/compat/csv-import.php:98-126`.

Keep accepted URL strings and artist names unchanged in storage. Use `esc_html()` for the artist label and `esc_url()` for its link at the HTML sink. Test stored-value equality and inert rendered output as separate assertions.

### Authorization has two checks

**Sources:** `admin/csv.php:308-317`; `tests/compat/csv-workflows.php:56-65`.

Keep the request-time capability gate and the nonce verification. A valid nonce is not authorization, and menu visibility does not replace handler checks. Use the existing denied-request test and unchanged snapshot assertion.

### Harness structure

**Source:** `tests/compat/csv-import.php:3-18,187-191`; orchestration is registered by `tests/compat/csv-workflows.php:4-13`.

Add named boolean assertions to the existing case. The runner expects each case to report `status`, `checks`, `assertion_count`, and zero warning/fatal/plugin-error counts; case registration and compatibility-matrix execution stay in the existing harness.

## No Analog Found

None. The existing row-contract test, source validation/persistence boundary, Artists output sink, and real-request authorization test cover the required patterns.

## Metadata

**Analog search scope:** `admin/`, `tests/compat/`, and `tests/compat/fixtures/csv/`.  
**Tracked-source gate:** all named analog paths were confirmed by `rtk git ls-files`; no ignored install/runtime mirror is referenced.  
**Pattern extraction date:** 2026-10-14
