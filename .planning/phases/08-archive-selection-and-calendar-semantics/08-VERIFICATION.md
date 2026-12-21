---
phase: 08-archive-selection-and-calendar-semantics
verified: 2026-10-14T13:24:57Z
status: human_needed
score: 4/5 must-haves verified
covered_files:
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-01-PLAN.md
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-01-SUMMARY.md
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-02-PLAN.md
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-02-SUMMARY.md
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-03-PLAN.md
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-03-SUMMARY.md
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.json
  - .planning/phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.md
  - admin/db.php
  - admin/settings.php
  - gigpress.php
  - output/ical.php
  - tests/compat/administration-settings.php
  - tests/compat/public-feeds.php
  - tests/compat/public-publishing.php
  - tests/compat/run.sh
covered_digest: "v2:sha256:12c8fc1886528a07a74d2799dea09279dd54c7a732b225cc270ad2763fa33caa"
behavior_unverified: 0
overrides_applied: 0
decision_coverage:
  honored: 8
  total: 8
  not_honored: []
human_verification:
  - test: "Subscribe a real calendar client to the public all-dates URL, then observe a cancelled show."
    expected: "The client marks the show cancelled while retaining its original title, schedule, venue, and show-page URL."
    why_human: "The feed contract proves the emitted iCalendar fields, but a real subscription client's presentation must be observed and recorded with its client/version."
---

# Phase 08: Archive Selection and Calendar Semantics Verification Report

**Phase Goal:** Site owners can control how much past history the all-dates feed publishes, and calendar subscribers receive stable, meaningful events.
**Verified:** 2026-10-14T13:24:57Z
**Status:** human_needed
**Re-verification:** No — initial verification

## Goal Achievement

### Observable Truths

| # | Truth | Status | Evidence |
| --- | --- | --- | --- |
| 1 | The all-dates feed has its own optional past-history setting: missing, blank, or zero keeps all past shows, and it never reads or changes the existing RSS/iCalendar limit. | ✓ VERIFIED | `admin/db.php` defaults `ical_all_past_limit` to `''`; Settings API validation keeps it distinct from `rss_limit`; `gigpress_ical_all()` reads only the cap. The fresh `settings-sections` cell passed 270 assertions, and `ical-all-contract` passed missing/blank/zero membership and legacy-limit isolation checks. |
| 2 | With a positive past-history cap, the feed includes the most recent N past shows plus every ongoing and future show, in deterministic chronological order. | ✓ VERIFIED | `gigpress_ical_all_page_sql()` ranks past rows by end date descending, joins that cohort with all rows ending today or later, then orders by `(show_date, show_expire, show_time, show_id)`. The fresh HTTP contract passed cap, multi-day, tie, and chronology assertions. |
| 3 | Subscribers receive one stable event identity per included show even when editable show details change; sold-out shows remain included, cancelled shows are marked cancelled, and deleted shows are excluded. | ✓ VERIFIED | `gigpress_ical_all_uid()` derives `show-{id}@{host}`; the all-dates renderer conditionally emits `STATUS:CANCELLED` under `METHOD:PUBLISH`. The fresh contract passed editable-field, cancellation-reversal, sold-out, and deleted-row assertions. |
| 4 | Large all-dates subscriptions return their complete intended membership across bounded retrieval pages without duplicate or missing events at page boundaries. | ✓ VERIFIED | `gigpress_ical_all_rows()` advances the complete four-column keyset cursor over 100-row pages. The checked evidence fixture has 6,100 rows, 5,783 eligible rows, 57 page boundaries, and zero duplicates; its source revision matches the verified checkout. |
| 5 | A calendar user can subscribe with the public all-dates URL and observe the returned event and cancellation state, without GigPress claiming a client-specific refresh or history-display guarantee. | ? UNCERTAIN — human verification required | The public route and VEVENT content are runtime-tested, but no named real calendar client/version observation exists. The roadmap and validation contract explicitly reserve this external-client presentation check for human verification. |

**Score:** 4/5 truths verified (0 present, behavior-unverified)

### Required Artifacts

| Artifact | Expected | Status | Details |
| --- | --- | --- | --- |
| `admin/db.php` | Migration-safe blank cap default | ✓ VERIFIED | `ical_all_past_limit => ''` is merged only for a missing key by `gigpress_db_merge_settings()`. |
| `admin/settings.php` | Accessible Feeds cap control | ✓ VERIFIED | The control follows the all-dates title and URL row, with the locked label, help text, `number`, `min=0`, and `step=1` contract. |
| `gigpress.php` | Registered sanitizer and route integration | ✓ VERIFIED | `register_gigpress_settings()` is attached to `admin_init`; feed registration is attached to `init`; the sanitizer separately validates the cap and preserves the prior value on invalid input. |
| `output/ical.php` | Cap selector, stable UID, cancellation status, bounded renderer | ✓ VERIFIED | Contains real `$wpdb` queries, database-ranked membership, a 100-row keyset generator, and the all-dates-only serializer semantics. |
| `tests/compat/administration-settings.php` | Settings lifecycle coverage | ✓ VERIFIED | Exercises default merge, DOM order/copy/accessibility, valid values, invalid values, error count, idempotence, and preservation of `rss_limit` and unrelated values. |
| `tests/compat/public-feeds.php` | Feed membership and event-semantics coverage | ✓ VERIFIED | Uses real WordPress HTTP reads, an independent iCalendar parser, direct fixture queries, and state transitions through cancelled, sold-out, and active statuses. |
| `tests/compat/public-publishing.php`, `tests/compat/run.sh` | Fail-closed named-case dispatch | ✓ VERIFIED | Register and allowlist `ical-all-contract`, `ical-contract`, and `ical-query-evidence` before the runner accepts a cell. |
| `08-QUERY-EVIDENCE.md`, `08-QUERY-EVIDENCE.json` | Production-shaped query evidence | ✓ VERIFIED | Machine-readable evidence has `verdict: acceptable`, page size 100, at least 5,000 fixture rows, page boundaries, zero duplicates, and an explicit no-index decision. |

### Key Link Verification

| From | To | Via | Status | Details |
| --- | --- | --- | --- | --- |
| `admin/db.php` | `admin/settings.php` | merged `ical_all_past_limit` enters the Feeds renderer | ✓ WIRED | Bootstrap merges defaults into global `$gpo`; the rendered input reads its field value from `$gpo`. |
| `admin/settings.php` | `gigpress.php` | `settings_fields('gigpress')` and registered sanitizer | ✓ WIRED | The real options form posts the `gigpress_settings[ical_all_past_limit]` field to the `gigpress` Settings API group, whose registered callback is `gigpress_sanitize_settings()`. |
| stored cap | `gigpress_ical_all()` | global `$gpo['ical_all_past_limit']` | ✓ WIRED | The controller normalizes the stored cap and passes it to `gigpress_ical_all_rows()`; it does not read `rss_limit`. |
| `gigpress_ical_all_page_sql()` | `gigpress_ical_all_rows()` | full keyset cursor and `$wpdb->get_results()` | ✓ WIRED | Each page supplies the final `(date, expire, time, id)` tuple to the next query and yields the actual selected rows. |
| `gigpress_ical_all()` | `gigpress_ical_render()` | explicit all-dates renderer flags | ✓ WIRED | The controller calls the shared renderer with `true, true`; the legacy caller keeps default flags. |
| all-dates UID/status helpers | VEVENT properties | `gigpress_ical_render()` | ✓ WIRED | The renderer emits host-scoped UID and conditional native cancellation status while preserving ordinary fields and `METHOD:PUBLISH`. |
| test registry/runner | real WordPress HTTP fixture | named publishing cases | ✓ WIRED | All three fresh named cells executed successfully against WordPress 7.1.3/PHP 8.3.35. |

### Data-Flow Trace (Level 4)

| Artifact | Data Variable | Source | Produces Real Data | Status |
| --- | --- | --- | --- | --- |
| `output/ical.php` | `$cap` | merged and sanitized `gigpress_settings.ical_all_past_limit` in global `$gpo` | Controls unlimited versus ranked past membership | ✓ FLOWING |
| `output/ical.php` | yielded `$show` rows | `$wpdb->get_results()` over persisted show, artist, venue, and tour tables | Real joined show data reaches the calendar renderer | ✓ FLOWING |
| `gigpress_ical_render()` | VEVENT fields | `gigpress_prepare($show, 'ical')`, row status, WordPress host, and permalink helper | Summary, details, venue, URL, dates, UID, and cancellation status are serialized from current data | ✓ FLOWING |

### Behavioral Spot-Checks

| Behavior | Command | Result | Status |
| --- | --- | --- | --- |
| Settings default, validation, isolation, and UI contract | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` | 270/270 assertions; zero warnings, fatals, and plugin errors | ✓ PASS |
| All-dates membership, cap, pagination, identity, status, and state transitions | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` | 38/38 assertions; zero warnings, fatals, and plugin errors | ✓ PASS |
| Legacy iCalendar compatibility | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-contract` | 19/19 assertions; zero warnings, fatals, and plugin errors | ✓ PASS |
| Query evidence shape | `node -e 'const d=require("./.planning/phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.json"); if(d.verdict!=="acceptable"||!(d.fixture.total_rows>=5000)||d.page_size!==100||d.scenarios.multi_page.page_boundaries<1||d.bounds.duplicate_rows!==0)process.exit(1)'` | `acceptable`; 6,100 fixture rows; 100-row pages; 57 boundaries; zero duplicates | ✓ PASS |

### Probe Execution

No phase-declared or conventional `probe-*.sh` files were present. The named compatibility cells are the runnable phase evidence.

### Requirements Coverage

| Requirement | Source Plan | Description | Status | Evidence |
| --- | --- | --- | --- | --- |
| CAL-02 | 08-01, 08-03 | Unlimited-by-default, independent optional cap; positive cap retains current rows and the latest N past rows without using the legacy limit | ✓ SATISFIED | Runtime settings and HTTP tests prove defaults, validation, end-date ranking, current-row inclusion, deterministic order, and legacy-limit isolation. |
| CAL-03 | 08-02, 08-03 | Stable identities; sold-out included; cancelled marked; deleted excluded | ✓ SATISFIED | Runtime HTTP state-transition test proves stable UID across mutable edits and cancellation reversal, native cancellation status, sold-out presence, and deleted exclusion. |

No orphaned Phase 08 requirements were found: both CAL-02 and CAL-03 are claimed by the plans and map to source and runnable evidence.

### Test Quality Audit

| Test File | Linked Req | Active | Skipped | Circular | Assertion Level | Verdict |
| --- | --- | --- | --- | --- | --- | --- |
| `tests/compat/administration-settings.php` | CAL-02 | 270 named boolean assertions in the fresh selected cell | 0 | No | Value and behavioral integration | ✓ Valid |
| `tests/compat/public-feeds.php` | CAL-02, CAL-03 | 38 named boolean assertions in the fresh selected cell | 0 | No | Behavioral HTTP integration | ✓ Valid |
| `tests/compat/public-publishing.php`, `tests/compat/run.sh` | CAL-02, CAL-03 | Exact named-case registration and dispatch | 0 | No | Fail-closed execution contract | ✓ Valid |

Expected feed membership is computed from direct fixture queries and independent sorting, then compared with the anonymous HTTP response parsed by a separate parser. The tests do not produce expected calendar output by invoking the serializer under test. No disabled requirement-linked tests were found.

### Anti-Patterns Found

No `TBD`, `FIXME`, or `XXX` markers were found in Phase 08 implementation or evidence files. No user-visible placeholder, empty implementation, or hardcoded empty data path was found. The affected generator’s `return` values are its normal exhaustion behavior, and test parser initial `null` state is populated from actual parsed events. `git diff --check` passed.

### Decision Coverage

All 8 trackable Phase 08 `CONTEXT.md` decisions are honored by shipped artifacts. The decision-coverage gate returned `honored: 8`, `total: 8`, and no omissions. This is non-blocking evidence.

### Human Verification Required

### 1. Calendar-client cancellation presentation

**Test:** Subscribe a real calendar client to the public all-dates URL. Create or select a show marked cancelled, then refresh or otherwise obtain the subscription update in that client.

**Expected:** The client presents the show as cancelled while retaining the original title, schedule, venue, and show-page URL. Record the calendar client and its version with the observation. Do not make a refresh-time or historical-display guarantee.

**Why human:** The implementation and isolated WordPress HTTP tests prove the VEVENT payload and state transitions. They cannot prove how a particular subscription client presents a received cancellation update.

## Gaps Summary

No implementation gaps were found. The phase is `human_needed` solely for the required real calendar-client observation.

---

_Verified: 2026-10-14T13:24:57Z_
_Verifier: the agent (gsd-verifier)_
