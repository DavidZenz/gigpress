# GigPress audit — 1 November 2026

Reviewed working tree at `111c00472127bd8a3ff11165156e82a0517470ca`, including the existing README edits. Scope: the plugin bootstrap, all administration and public-output PHP, templates, JavaScript, CSS, legacy libraries, release metadata, and relevant compatibility tests and prior decisions. The GSD code-review method was adapted to a whole-plugin audit; historical phase reports and phase completion state were preserved.

OrbStack runtime re-check completed on the same date. Results, image identities, source hashes, and test limitations are saved in [runtime evidence](/Users/davidzenz/gigpress/docs/audits/2026-11-01-runtime-evidence.json).

## Assessment

The recent work provides a useful foundation: explicit import/export permissions and nonces, structured import outcomes, database readbacks, recoverable tour conversion, deliberate XML/iCalendar escaping, and bounded all-dates retrieval. The older public shortcode entry points remain the highest-priority weakness. Fix those boundaries, lifecycle recovery, and validation consistency before expanding the public API.

This audit found **two P1 security defects and six P2 correctness/permission defects**, plus an inherited CSV matching risk and improvement opportunities. P1 means fix before distributing this build; P2 means schedule in the next hardening delivery. These are source findings, not CVSS scores or claims of a completed penetration test.

## Findings

### A01 — P1: shortcode ordering accepts SQL expressions

**Evidence:** [listing queries](/Users/davidzenz/gigpress/output/gigpress_shows.php:170), [ungrouped query](/Users/davidzenz/gigpress/output/gigpress_shows.php:237), [menu query](/Users/davidzenz/gigpress/output/gigpress_shows.php:353), and [related-show query](/Users/davidzenz/gigpress/output/gigpress_related.php:33).

`sort` enters through `shortcode_atts()` and is concatenated into `ORDER BY`. `menu_sort` also reaches the menu's sort value. Preparing the numeric filters or the related-post ID does not protect that separate SQL fragment. An author-controlled shortcode can insert SQL expressions into a query executed when a visitor views the page. Expression-based database extraction or expensive queries are possible without stacked statements.

**Fix:** one shared allow-list for `ASC` and `DESC`, applied to every public shortcode/function and widget boundary. Validate `scope`, `type`, numeric IDs, and limits at the same boundary. Preserve the established default direction for each scope.

**Exposure:** requires control of shortcode-bearing content that is rendered, such as an Author's post or content preview. It is not an unauthenticated arbitrary-post-write issue. Confidence: high from the complete input-to-query path. Runtime probes captured unrestricted expressions under PHP 8.3.35, 8.4.26, and 8.5.11. WordPress 7.1.3's actual KSES and shortcode parser also retained the expressions through rendering. Queries were captured with a database double, not executed against a real database.

### A02 — P1: the date-menu shortcode can inject HTML attributes

**Evidence:** [menu output](/Users/davidzenz/gigpress/output/gigpress_shows.php:359) and [navigation handler](/Users/davidzenz/gigpress/scripts/gigpress.js:11).

The `id` value is echoed into a quoted HTML attribute without escaping. `base` is echoed into option values without URL validation or escaping. Quote-bearing shortcode attributes can create additional HTML attributes, including event handlers. This lets an author without unrestricted HTML permissions produce stored script execution when the menu renders. A usable menu requires matching show dates.

**Fix:** escape the ID with `esc_attr()`, validate the base destination, construct query arguments with WordPress URL helpers, and escape the final URL. URL validation matters in addition to quote escaping because JavaScript navigates to the chosen value. WordPress explicitly requires shortcode input sanitization and output escaping in its [shortcode guidance](https://developer.wordpress.org/plugins/shortcodes/).

Confidence: high. The runtime re-check passed harmless marker values through WordPress 7.1.3's actual KSES and shortcode parser, rendered the real menu function, and parsed extra attributes in the resulting DOM. No event-handler JavaScript or live browser exploit was executed.

### A03 — P2: Contributors can create published related posts

**Evidence:** [default permission](/Users/davidzenz/gigpress/admin/db.php:121), [show-save authorization](/Users/davidzenz/gigpress/admin/handlers.php:191), and [related-post creation](/Users/davidzenz/gigpress/admin/handlers.php:166).

The default GigPress capability is `edit_posts`, which includes Contributors. Show saving checks that capability and the nonce, then the related-post branch calls `wp_insert_post()` with `post_status = publish` without checking publishing rights. A Contributor allowed to manage GigPress can therefore publish or schedule a related WordPress post with a supplied title. The created post has empty content; this finding does not assert arbitrary editing of other users' post content.

**Fix:** check the post type's creation and publishing capabilities separately. Offer a draft/pending related post when the user cannot publish. Existing post associations should use the same `edit_post` boundary already enforced by CSV import. Core's [insertion function](https://developer.wordpress.org/reference/functions/wp_insert_post/) is a data API; callers still need the appropriate [capability checks](https://developer.wordpress.org/apis/security/user-roles-and-capabilities/).

Confidence: high from the capability and creation paths. A runtime probe of the actual save handler with simulated Contributor rights recorded only an `edit_posts` capability check, followed by a `publish` insertion request and a successful in-memory save. WordPress insertion and permissions were doubled; no real Contributor account or post was created.

### A04 — P2: month filtering still contains a PHP 8 incompatibility

**Evidence:** [month parsing](/Users/davidzenz/gigpress/output/gigpress_shows.php:101).

The code calls `round($month)` before deciding whether the value is a month name. A nonnumeric name such as `October` causes a `TypeError` on the supported PHP 8 branches. A public request such as `gpy=2032&gpm[]=10` also supplies an array to `round()`. This can make an otherwise valid show-listing page fail for that request.

**Fix:** reject nonscalar query values, distinguish decimal months from supported month names before numeric operations, and enforce 1–12. Handle invalid scopes and menu types with explicit defaults as part of the same public-input normalizer. PHP documents the numeric [round() contract](https://www.php.net/manual/en/function.round.php) and stricter [PHP 8 input/type handling](https://www.php.net/manual/en/migration80.incompatible.php).

Confidence: high. Both the named-month string and array-shaped request value reproduced `TypeError` failures in the actual listing function under PHP 8.3.35, 8.4.26, and 8.5.11.

### A05 — P2: uninstall can leave the plugin unable to reinstall

**Evidence:** [uninstall](/Users/davidzenz/gigpress/admin/db.php:498) and [bootstrap metadata guard](/Users/davidzenz/gigpress/admin/db.php:310).

Uninstall deletes `gigpress_settings`, then executes `DROP TABLE IF EXISTS . ...`. The stray dot makes the SQL invalid, so tables remain without their metadata. The next bootstrap correctly refuses that state as `unsafe_metadata`, leaving a blocked reinstall. The cleanup result is not checked.

**Fix:** define an explicit data-retention policy for uninstall, correct the cleanup statement, check its outcome, and preserve recoverability when cleanup fails. Include plugin-owned upgrade/conversion/recovery options in the policy. Add an uninstall → reinstall test against a disposable database. The actual uninstall function was exercised with an in-memory option store and a failing query double: settings deletion preceded the malformed DROP request and the deleted settings were not restored. No real tables or options were changed, and a full uninstall/reinstall cycle remains untested.

### A06 — P2: the admin form accepts an end date before the start date

**Evidence:** [admin date validation](/Users/davidzenz/gigpress/admin/handlers.php:91), [saved expiry date](/Users/davidzenz/gigpress/admin/handlers.php:134), and [CSV's stronger validation](/Users/davidzenz/gigpress/admin/csv.php:176).

Both admin dates are checked independently for calendar validity, but their ordering is not checked. An inverted range can be stored and classified as past even when its start is in the future, because listings and capped calendar membership use `show_expire`.

**Fix:** use one date-range validator in both admin and CSV paths, reject an end date earlier than the start, and focus the error on End date. Confidence: high. The actual admin validator returned no errors for a start date of 2032-05-10 and an end date of 2032-05-09 in the isolated PHP 8.3 probe.

### A07 — P2: a database error can look like a successfully shortened calendar

**Evidence:** [paged generator](/Users/davidzenz/gigpress/output/ical.php:173) and [response emission](/Users/davidzenz/gigpress/output/ical.php:187).

The all-dates generator treats a failed/non-array query result like normal exhaustion. If a later page fails, the renderer emits the earlier events and closes the calendar under a successful response. A subscriber cannot distinguish a partial snapshot from a legitimately smaller calendar. How a particular client reconciles missing events depends on that client.

**Fix:** distinguish query failure from an empty final page. Spool serialized output to temporary storage with bounded memory, then send success headers only after all queries finish. On failure, return an error response and log diagnostic details server-side. Confidence: high. With 100 first-page rows and an injected page-two failure, the actual generator and renderer completed normally, emitted those 100 events, and closed with `END:VCALENDAR`. This was a CLI probe with a database double, not an observed live HTTP response or calendar-client reconciliation.

### A08 — P2: fractional timezone offsets produce invalid RSS date offsets

**Evidence:** [offset helper](/Users/davidzenz/gigpress/gigpress.php:211) and [RSS timestamp construction](/Users/davidzenz/gigpress/gigpress.php:327).

The helper derives an offset by inspecting string length and appending `00`. A WordPress `gmt_offset` of `5.5` produces `+05.500`, rather than `+0530`. Sites in half-hour or quarter-hour timezones therefore emit malformed RSS publication-date offsets.

**Fix:** build the timestamp using WordPress's timezone object and a standard date formatter, preserving the existing event-date semantics. Add fractional-offset and daylight-saving cases. Confidence: high. Executing the exact source helper under PHP 8.3 reproduced `+05.500` for 5.5, `+05.7500` for 5.75, and `-03.00` for -3.5. A feed reader was not exercised.

## Inherited CSV matching risk requiring a policy decision

**Evidence:** [artist and venue lookups](/Users/davidzenz/gigpress/admin/csv.php:225) and [venue creation](/Users/davidzenz/gigpress/admin/csv.php:248).

Import reuses a venue based on name, city, and country. Incoming address, state, postal code, phone, and URL are then ignored. Artist reuse similarly matches by name and keeps the existing URL. Two distinct physical venues with the same name in the same city can be merged silently, or a transfer can retain destination details without telling the user.

This is established reuse behavior that Phase 05 was instructed to preserve, rather than a new regression against its approved matching contract. The improvement is to expose conflicts explicitly: show which destination record will be reused and which incoming fields differ, then apply a documented skip/reject/create-new policy. Do not silently overwrite existing venue details. This is a medium-size change because retry and duplicate behavior must remain predictable.

## Improvements with the best return

| Improvement | User or operational benefit | Relative effort |
| --- | --- | --- |
| Link each imported/duplicate result directly to its show | The importer already returns `show_id`; the [result renderer](/Users/davidzenz/gigpress/admin/import-export.php:25) currently provides only a general View shows action. A direct Edit/View link makes a past imported show easy to find. | Small |
| Make the public month/year menu labelled and usable without JavaScript | The bundled `<select>` has no accessible label and navigation depends on the change handler. Use a labelled form and submit button, with JavaScript as an enhancement. Preserve existing template integration. | Small–medium |
| Consolidate public argument and data validation | Shared sort/scope/date/URL validators address the inconsistencies above and make later features safer. Keep existing shortcodes, theme overrides, and stored data compatible. | Medium |
| Add CI around the existing compatibility harness | Run supported-runtime checks on changes, add WPCS/Plugin Check and incremental static analysis, and cover hostile shortcode attributes, Contributor permissions, uninstall/reinstall, bad date ranges, and later-page query failures. No `.github` CI workflow or Composer analysis configuration is present in this tree. | Medium |
| Reduce grouped-listing queries and add feed revalidation | Grouped public output queries every artist and then queries their shows individually. Profile batching first. Add cache invalidation plus HTTP conditional responses for feeds; the existing 6,100-row benchmark is useful evidence, so do not add indexes speculatively. | Medium–large |
| Prepare an identifiable, clean release | The build still identifies as 2.3.12, and the changelog describes the old release. Choose a release version, changelog, update source, and ZIP contents. For a GitHub-distributed fork, an appropriate [Update URI](https://developer.wordpress.org/plugins/plugin-basics/header-requirements/) protects against accidental replacement by a directory plugin. Exclude planning/browser/test artifacts from the package; WordPress's [packaging guidance](https://developer.wordpress.org/plugins/wordpress-org/plugin-developer-faq/) calls out unused development files. | Small–medium |
| Improve owner-facing documentation | Document the all-dates feed's public URL, title, history cap, optional shortcode, cancellation semantics, and CSV reuse rules. Add verified examples for common listing configurations. Refresh translation sources for new strings. | Small–medium |

Later product options: a native editor block with a live listing preview; searchable show history; and artist/tour/venue-filtered all-dates feeds for label integrations. The filtered feeds were already deliberately deferred to v2, so treat them as a future feature choice.

## Performance and maintenance notes

- [Upgrade journaling](/Users/davidzenz/gigpress/admin/db.php:328) collects every ID into `pre_mutation_ids`, but production code never reads that field. Review whether it is needed; an unused full-ID snapshot increases memory and option size during upgrades.
- Front-end assets are enqueued globally through `template_redirect` and `wp_head`, including pages without a listing. The small front-end script is a candidate for native JavaScript and more selective loading, with tests for widgets and theme function calls.
- Test old theme overrides as well as the bundled templates. The [grouped artist data](/Users/davidzenz/gigpress/output/gigpress_shows.php:179) still assembles its `artist` HTML value from an unescaped name; the bundled heading is safe because it separately escapes `artist_plain`. A legacy override that echoes the prepared `artist` value may lack that protection. Make prepared-value safety consistent, and exercise an unchanged legacy override with imported names. This is a conditional integration risk; no installed third-party theme was inspected.
- Remove unused legacy libraries from the distributed runtime after checking external integration compatibility. `lib/upgrade.php` contains historical `eval()`/shell calls but is not loaded by current production code; their existence alone is not a confirmed reachable vulnerability.
- Clarify and test the date-boundary policy: `GIGPRESS_NOW` uses UTC minus eleven hours, rather than the WordPress site date. Changing this would alter established upcoming/past membership, so it needs an explicit product decision.
- Explicit `rel="noopener"` and parsed-host comparison would improve link hardening. This audit does **not** retain reverse tabnabbing as a confirmed modern-browser vulnerability: current browsers give `_blank` anchors [implicit opener protection](https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/a).

## Recommended delivery order

1. Close A01–A04 with focused permission and public-input regressions; add A06's shared date validator while those boundaries are being centralized.
2. Fix uninstall/reinstall recovery, complete-feed error handling, timezone formatting, and define CSV conflict reporting. Finish the outstanding real calendar-client UAT from Phase 08.
3. Package and version the build, automate checks, and deliver the small import-result/menu usability improvements. Optimize grouped queries and consider new blocks/filtered feeds after profiling and product prioritization.

## Verification limits

The review combines source tracing and focused runtime probes in disposable OrbStack containers. Source mounts were read-only, networking was disabled, and no real database or existing WordPress site was loaded. The cached PHP versions were 8.3.35, 8.4.26, and 8.5.11. All 40 plugin PHP files passed syntax checks on each branch, including the inactive legacy libraries.

| Runtime check | Scope | Observed result |
| --- | --- | --- |
| Named and array-shaped month values | Actual listing function, PHP 8.3/8.4/8.5 | Both fail with `TypeError` on every branch |
| SQL construction and raw menu attributes | Actual plugin functions, PHP 8.3/8.4/8.5; database doubles | Expressions retained in queries; extra attributes retained in markup |
| KSES → shortcode parser → menu DOM | Actual WordPress 7.1.3 core functions, PHP 8.3; database double | Filtering retained the shortcode; rendering produced extra DOM attributes and unrestricted SQL expressions |
| Related-post creation rights | Actual save handler, PHP 8.3; simulated rights and insertion | Only `edit_posts` checked; `publish` requested |
| Inverted date range | Actual admin validator, PHP 8.3; lookup double | No validation error |
| Failure on calendar query page two | Actual generator and renderer, PHP 8.3; query double | 100 events and a complete closing marker emitted despite the failure |
| Uninstall query failure | Actual uninstall function, PHP 8.3; option/query doubles | Settings removed before the malformed DROP; no recovery |
| Fractional RSS offsets | Exact source helper, PHP 8.3 | Malformed offsets reproduced |

Relevant prior runtime matrices remain historical evidence. A fresh full integration matrix, a live database exploit, a real-account publishing test, uninstall/reinstall against a real database, and a visual/browser audit were not performed. No production code or database was modified, and no historical acceptance result was advanced. Phase 08's real calendar-client cancellation UAT is still pending.
