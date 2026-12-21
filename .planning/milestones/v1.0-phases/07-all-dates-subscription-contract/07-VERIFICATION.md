---
phase: 07-all-dates-subscription-contract
verified: 2026-12-21T12:31:58Z
status: passed
score: 10/10 must-haves verified
covered_files:
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-01-PLAN.md
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-01-SUMMARY.md
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-02-PLAN.md
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-02-SUMMARY.md
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-03-PLAN.md
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-03-SUMMARY.md
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-UAT.md
  - .planning/milestones/v1.0-phases/07-all-dates-subscription-contract/07-VALIDATION.md
  - admin/db.php
  - admin/settings.php
  - docs/audits/v1.0-milestone-validation.json
  - gigpress.php
  - lib/calendar-state.php
  - output/ical.php
  - scripts/gigpress-admin.js
  - templates/shows-list-footer.php
  - tests/compat/administration-settings.php
  - tests/compat/hardening-calendar-identities.php
  - tests/compat/public-feeds.php
  - tests/compat/public-publishing.php
  - tests/compat/run.sh
covered_digest: "v2:sha256:beb986d5937ef0dac633194f812761c786865a6f1b5d1c683057e2f9984e928a"
behavior_unverified: 0
overrides_applied: 0
human_verification: []
---

# Phase 07: All-Dates Subscription Contract Verification Report

**Phase Goal:** Site owners can publish and share a distinct all-dates iCalendar subscription while current upcoming subscriptions keep their established behavior.
**Verified:** 2026-12-21T12:31:58Z
**Status:** passed
**Re-verification** completed against the milestone checkout based on GigPress 2.4.4.

## Verification on the milestone branch

All ten acceptance checks for CAL-01 passed. The [validation results](../../../../docs/audits/v1.0-milestone-validation.json) identify the tested inputs. Each of nine runtime combinations passed 185 publishing checks and 1,171 administration checks. Those totals include 38 all-dates checks, 19 legacy iCalendar checks and 277 settings checks.

- The `gigpress-ical-all` route registered in `gigpress.php` reaches `gigpress_ical_all_selection()` in `output/ical.php`. With the independent cap unset, every non-deleted show is eligible. A positive history cap follows Phase 08. Legacy selectors and the shared limit continue to apply to the existing upcoming route.
- The settings field, discovery metadata and owner-placed shortcode use the canonical URL. Tests covered all four combinations of discovery and public link visibility, default and custom titles, and both footer visibility states.
- [Clipboard acceptance](07-UAT.md) passed. In a new Chrome 159.0.8154.113 run, Enter activated Copy. A repeated click while the simulated clipboard operation was pending made no extra call. Resolution produced a visible success message. Rejection with the legacy copy fallback returning false kept the URL focused and fully selected and showed manual instructions.

### Reproduce

Run `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case all` and repeat with `--scenario administration-workflows`. The same two scenarios ran on WordPress 7.0.9 and 7.1.5 with PHP 8.3 through 8.6. The clipboard exercise used the rendered settings page in a disposable WordPress 7.1.2 fixture with PHP 8.3.38.

## October 2026 verification record

The source locations and focused test counts below describe the original checkout. The later clipboard result above closes the outstanding manual test.

### Goal Achievement

### Observable Truths

| # | Truth | Status | Evidence |
| --- | --- | --- | --- |
| 1 | A stable public site-wide URL returns every non-deleted historical, ongoing, and future show once in deterministic chronological order. | ✓ VERIFIED | `gigpress.php` registers `gigpress-ical-all`; `output/ical.php` selects `show_status != 'deleted'` ordered by date, expire, time, then ID. The focused real HTTP contract passed 21 assertions, including exact membership and selector/limit independence. |
| 2 | The all-dates route is separate from the legacy feed and ignores legacy selectors and `rss_limit`. | ✓ VERIFIED | `gigpress_ical_all()` has an independent query without request filters or `rss_limit`; the same contract exercised five URL variants and confirmed equal membership. |
| 3 | The legacy `gigpress-ical` route stays upcoming-only with show, artist, tour, venue filters and the shared limit. | ✓ VERIFIED | `gigpress_ical()` retains its original request clauses, `show_expire >= GIGPRESS_NOW`, and `rss_limit`; the all-dates contract includes the legacy-regression case. |
| 4 | All-dates calendar serialization uses the existing RFC 5545 encoder and handles hostile text. | ✓ VERIFIED | Both controllers call `gigpress_ical_render()` and the focused HTTP check passed CRLF folding, UTF-8, and hostile-value assertions. |
| 5 | Settings always expose a selectable all-dates URL, Copy control, and separate title control without persisting a derived URL. | ✓ VERIFIED | The settings row is outside the option map and uses `gigpress_ical_all_url()`; the 225-assertion settings case proved both `display_subscriptions` states, field associations, and absent URL persistence. Successful Space activation was also observed in the local fixture. |
| 6 | A blank title follows the current WordPress site title until a nonblank owner override is saved, independently of `rss_title`. | ✓ VERIFIED | `ical_all_title` defaults to blank in `admin/db.php`; `gigpress_ical_all_title()` derives the fallback at read time. The focused Settings API case passed missing, blank, custom, reset, invalid-input, and legacy-title-independence checks. |
| 7 | Metadata advertises the all-dates calendar only under `rss_head`, independently of visible subscription links. | ✓ VERIFIED | `gigpress_head()` emits the `text/calendar` alternate only inside the `rss_head` branch; the runtime matrix passed all four `rss_head × display_subscriptions` cases with canonical URL and effective-title checks. |
| 8 | `[gigpress_ical_all]` renders a safe owner-placed link with default or custom text, regardless of visible subscription links. | ✓ VERIFIED | The shortcode is registered through WordPress and returns escaped canonical URL/text. The 21-assertion feed contract passed default/custom hostile-text and both visibility states; the browser page observation confirmed one manually placed link with public links disabled. |
| 9 | No all-dates link is automatically added to bundled or custom show-list footers. | ✓ VERIFIED | `templates/shows-list-footer.php` was not modified; the focused contract verifies the resolved bundled footer has no all-dates URL, class, or label in either visibility state. The observed test page also left the default footer without the link. |
| 10 | Admin, metadata, shortcode, and route use the same canonical URL and effective title where exposed. | ✓ VERIFIED | `gigpress_ical_all_url()` is consumed by all three rendering surfaces; `gigpress_ical_all_title()` feeds calendar output and metadata. Focused runtime checks asserted the canonical values. |

**Score:** 10/10 truths verified (0 present, behavior-unverified)

### Required Artifacts

| Artifact | Expected | Status | Details |
| --- | --- | --- | --- |
| `gigpress.php` | Feed registration, canonical helpers, Settings API support, metadata, shortcode | ✓ VERIFIED | Substantive functions are registered on `init`, `wp_head`, and the Shortcode API. |
| `output/ical.php` | Independent all-dates selector plus shared renderer | ✓ VERIFIED | Reads real database rows via `$wpdb->get_results()` and passes them to the established serializer. |
| `admin/db.php` | Blank persisted title sentinel | ✓ VERIFIED | `gigpress_db_merge_settings()` fills only missing defaults. |
| `admin/settings.php` | Readonly URL, title input, Copy/status markup | ✓ VERIFIED | Uses the canonical helper, labelled readonly field, and non-submitting `type="button"`. |
| `scripts/gigpress-admin.js` | Progressive Clipboard API enhancement and fallback | ✓ VERIFIED | Focuses/selects first, catches sync and rejected async clipboard paths, uses `execCommand` compatibility fallback, and retains a manual-copy state. |
| `tests/compat/public-feeds.php` | End-to-end membership, serialization, URL, shortcode, and footer contract | ✓ VERIFIED | Executed through the real WordPress HTTP fixture; 21 boolean assertions passed. |
| `tests/compat/administration-settings.php` | Settings, DOM, metadata, sanitizer, and visibility matrix contract | ✓ VERIFIED | Executed through the registered Settings API path; 225 boolean assertions passed. |
| `tests/compat/public-publishing.php`, `tests/compat/run.sh` | Fail-closed registration and execution of the public test case | ✓ VERIFIED | Registry and allowlist both name `ical-all-contract`; the runner rejected unknown/malformed cases and executed the named contract. |

### Key Link Verification

| From | To | Via | Status | Details |
| --- | --- | --- | --- | --- |
| `gigpress.php` | `output/ical.php` | `add_feed('gigpress-ical-all', 'gigpress_ical_all')` | ✓ WIRED | Registration is attached to WordPress `init`; the focused HTTP request returned the new calendar. |
| `output/ical.php` | WordPress database and helpers | `$wpdb->get_results()` → `gigpress_ical_render()` → canonical title | ✓ WIRED | Real fixture result contained the expected five non-deleted seeded IDs. |
| `admin/settings.php` | `gigpress.php` | URL/title helpers and existing settings form | ✓ WIRED | Runtime Settings API and DOM assertions passed. |
| `scripts/gigpress-admin.js` | Settings URL/button/status elements | Stable IDs and scoped click handler | ✓ WIRED | Exact hooks occur in markup and script; successful keyboard Copy was observed. |
| `gigpress_head()` | all-dates URL/title helpers | `rss_head`-gated alternate metadata | ✓ WIRED | Direct code trace and all four runtime setting combinations passed. |
| `public-publishing.php` / `run.sh` | `public-feeds.php` | Exact `ical-all-contract` dispatch | ✓ WIRED | The named case ran in the real fixture and failed closed on non-boolean checks. |

### Data-Flow Trace (Level 4)

| Artifact | Data Variable | Source | Produces Real Data | Status |
| --- | --- | --- | --- | --- |
| `output/ical.php` | `$shows` | `$wpdb->get_results()` over GigPress show, artist, venue, and tour tables | Calendar events from actual persisted rows | ✓ FLOWING |
| `gigpress.php` | all-dates URL | `home_url('/')` plus WordPress `add_query_arg()` | Current site configuration | ✓ FLOWING |
| `gigpress.php` / `admin/db.php` | effective title | WordPress `gigpress_settings` option and current `blogname` | Stored override or live WordPress title | ✓ FLOWING |
| `admin/settings.php`, metadata, shortcode | displayed URL/title | Canonical helpers | Same current values on each surface | ✓ FLOWING |

### Behavioral Spot-Checks

| Behavior | Command | Result | Status |
| --- | --- | --- | --- |
| All-dates route, membership, legacy separation, serialization, shortcode, footer | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` | 21/21 assertions; no warnings, fatals, or plugin errors | ✓ PASS |
| Settings lifecycle, admin controls, metadata discovery matrix | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` | 225/225 assertions; no warnings, fatals, or plugin errors | ✓ PASS |
| Successful keyboard Copy | Local OrbStack fixture observation | Space activation showed “All-dates URL copied.” and focused the selected URL field | ✓ PASS |
| Owner-placed shortcode with public footer links disabled | Local OrbStack fixture observation | Temporary page showed exactly one “Past and upcoming shows” link; default show-list footer showed none; setting and page were restored afterward | ✓ PASS |

### Probe Execution

No phase-declared or conventional `probe-*.sh` files were present. The runnable compatibility cases above are the phase’s declared executable evidence.

### Requirements Coverage

| Requirement | Source Plan | Description | Status | Evidence |
| --- | --- | --- | --- | --- |
| CAL-01 | 07-01, 07-02, 07-03 | Separate site-wide historical/future non-deleted iCalendar feed and subscription link; existing upcoming feed unchanged | ✓ SATISFIED | All ten observable truths above are proven by production wiring, focused WordPress/PHP integration checks, and observed UAT. |

No orphaned Phase 07 requirements were found. CAL-02 and CAL-03 remain explicitly assigned to Phase 8 and were not treated as gaps.

### Test Quality Audit

| Test File | Linked Req | Active | Skipped | Circular | Assertion Level | Verdict |
| --- | --- | --- | --- | --- | --- | --- |
| `tests/compat/public-feeds.php` | CAL-01 | 21 named boolean assertions | 0 | No | Behavioral/integration | ✓ Valid |
| `tests/compat/administration-settings.php` | CAL-01 | 225 named boolean assertions | 0 | No | Value and behavioral integration | ✓ Valid |
| `tests/compat/public-publishing.php` / `run.sh` | CAL-01 | Exact named-case dispatch | 0 | No | Fail-closed execution contract | ✓ Valid |

The tests derive expected membership independently from a real fixture SQL query, request the public HTTP route, and parse the response. They do not generate expected calendar output by calling the route under test. No disabled requirement-linked tests were found.

### Anti-Patterns Found

No unreferenced `TBD`, `FIXME`, or `XXX` markers were found in Phase 07 implementation files. The modified runtime files have no placeholder return paths or hardcoded empty display data. `git diff --check` found no whitespace errors in Phase 07 implementation changes.

### Decision Coverage

All 8 trackable `CONTEXT.md` decisions are honored by shipped artifacts. The decision-coverage gate is non-blocking and reported no omissions.

### Scope Note

The plan keeps `CAL-01-unclassified-edge` visible without inventing semantics. The concrete open concerns it names — history cap, bounded retrieval, stable IDs, and cancellation state — are explicitly contracted to Phase 8. This is not a failed Phase 07 truth.

### Browser acceptance and gaps

The [acceptance record](07-UAT.md) confirms the fallback. The December rerun above independently reproduced it on the rendered page. All ten checks passed and no gaps remain.

---

_Verified: 2026-12-21T12:31:58Z_
_Rechecked by Codex using the repository fixtures._
