---
phase: 07-all-dates-subscription-contract
plan: "03"
subsystem: publishing
tags: [wordpress, icalendar, shortcode, discovery, escaping]
requires:
  - phase: 07-01
    provides: Canonical all-dates feed URL and route
  - phase: 07-02
    provides: Effective all-dates calendar title and admin subscription settings
provides:
  - rss_head-gated text/calendar discovery metadata using the canonical URL and effective title
  - Owner-placed gigpress_ical_all shortcode with escaped default or custom link text
  - Automated assertions that legacy footer links retain their visibility behavior and no all-dates link is inserted automatically
affects: [public-head, shortcodes, subscriptions, custom-templates]
actuals:
  tokens: 2558
  tasks: 2
  commits: 4
commits: 4
plan_head_before: a8f393f43b0f233de9cd0a2c470fbe909898ac08
plan_head_after: 5bb8671492f6fd63c3a87f260d3dffb7ad5f2ab5
tech-stack:
  added: []
  patterns: [canonical-feed-helper reuse, late HTML escaping, fail-closed compatibility matrix]
key-files:
  created: [.planning/phases/07-all-dates-subscription-contract/07-03-SUMMARY.md]
  modified: [gigpress.php, tests/compat/administration-settings.php, tests/compat/public-feeds.php]
key-decisions:
  - "All-dates metadata follows rss_head only; display_subscriptions continues to control legacy visible footer links."
  - "Visible all-dates placement remains owner-selected through a shortcode; bundled and custom footer templates are not modified."
patterns-established:
  - "Public feed discovery and shortcode output reuse the canonical all-dates URL helper."
  - "Calendar metadata attributes and shortcode text are escaped at their HTML output sinks."
requirements-completed: [CAL-01]
coverage:
  - id: D1
    description: "When rss_head is enabled, the page head advertises one all-dates text/calendar alternate with the canonical URL and effective title, independent of display_subscriptions; hostile titles remain inert and existing RSS metadata is preserved."
    requirement: CAL-01
    verification:
      - kind: integration
        ref: "tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections"
        status: pass
      - kind: integration
        ref: "tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL"
        status: pass
    human_judgment: false
  - id: D2
    description: "The gigpress_ical_all shortcode returns an escaped default or owner-supplied text/calendar link regardless of the legacy visibility setting, while the bundled show-list footer remains unchanged and contains no automatic all-dates link."
    requirement: CAL-01
    verification:
      - kind: integration
        ref: "tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract"
        status: pass
      - kind: integration
        ref: "tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL"
        status: pass
    human_judgment: true
    rationale: "A real-page browser check is still needed to confirm owner-placed shortcode visibility with public subscription links disabled and the default listing footer remains link-free."
---

# Phase 07 Plan 03: Discovery Metadata and Opt-In Shortcode Summary

**GigPress now advertises the all-dates calendar under the existing discovery setting and offers a safely escaped shortcode for owner-chosen visible placement.**

## Performance

- **Duration:** 12 minutes
- **Started:** 2026-10-14T09:22:15Z
- **Completed:** 2026-10-14T09:33:54Z
- **Tasks:** 2
- **Files modified:** 3

## Accomplishments

- Added one `text/calendar` alternate to `gigpress_head()` when `rss_head` is enabled. The link uses `gigpress_ical_all_url()` and `gigpress_ical_all_title()` with URL and attribute escaping.
- Added the registered `[gigpress_ical_all]` shortcode. It defaults to “Past and upcoming shows,” accepts the `text` attribute, and escapes the destination and visible text.
- Added the four-state `rss_head` × `display_subscriptions` matrix and shortcode/footer checks for both legacy checkbox states. The existing RSS discovery and footer links keep their prior behavior, and the bundled footer remains untouched.

## Task Commits

1. **Task 07-03-01 RED:** `01c8788` — add failing metadata discovery matrix.
2. **Task 07-03-01 GREEN:** `d67df0b` — advertise all-dates calendar metadata.
3. **Task 07-03-02 RED:** `4aa66c0` — add failing all-dates shortcode coverage.
4. **Task 07-03-02 GREEN:** `5bb8671` — add opt-in all-dates shortcode.

## Files Modified

- `gigpress.php` — emits safely escaped discovery metadata and registers the shortcode.
- `tests/compat/administration-settings.php` — checks metadata presence, canonical URL/title, hostile attribute safety, and unchanged RSS metadata across both setting axes.
- `tests/compat/public-feeds.php` — checks shortcode default/custom output, visibility independence, and the bundled footer's existing behavior.

## TDD Gate Compliance

- **Task 07-03-01 RED:** The settings contract reported the named metadata checks false only when `rss_head=1`; existing RSS metadata and all `rss_head=0` assertions passed. `gsd-tools check tdd-red-evidence` returned `RED_EVIDENCE_OK` for `administration-workflows.settings-sections`.
- **Task 07-03-01 GREEN:** Commit `d67df0b` made all four matrix combinations pass; 225 settings assertions passed with no warnings or errors.
- **Task 07-03-02 RED:** The compatibility harness emitted structured JSON rather than TAP, so an ephemeral adapter under `/private/tmp` exposed the missing canonical shortcode link as the named `public-publishing.ical-all-contract` failure. `gsd-tools check tdd-red-evidence` returned `RED_EVIDENCE_OK`.
- **Task 07-03-02 GREEN:** Commit `5bb8671` made all 20 focused all-dates checks pass, including hostile custom text and no automatic footer link.
- No separate refactor was needed.

## Verification

- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` — PASS, 225 assertions, zero warnings, fatals, or plugin errors.
- `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` — PASS, 20 checks, zero warnings, fatals, or plugin errors.
- `rtk proxy bash tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL` — PASS in all six cells: WordPress 7.0.7 and 7.1.3 with PHP 8.3.35, 8.4.26, and 8.5.11. Every public-publishing case passed, including the all-dates route and legacy feed contracts.
- `rtk proxy git diff --check a8f393f..HEAD` — PASS.

## Decisions Made

- Metadata remains discoverable when `rss_head` is on, even when visible subscription links are disabled.
- A visible all-dates link appears only when a site owner places the shortcode; the bundled footer and custom override contract remain owner-controlled.

## Deviations from Plan

No product or file-scope deviations. Because the compatibility runner reports JSON rather than TAP, an ephemeral Node test adapter in `/private/tmp` exposed the expected failing assertion for the mandatory RED-evidence check. It did not change repository scope.

## Issues Encountered

- OrbStack's Docker socket and Git metadata were not writable from the default sandbox. The required compatibility runs and scoped task commits succeeded through the approved local execution path; no push was performed.
- The interactive browser check for the Copy control remains in Phase 07's validation record. The real-page shortcode-placement check is also pending end-of-phase UAT.

## User Setup Required

None.

## Next Phase Readiness

Plan 07-03 is complete. The code and supported-runtime matrix are ready for phase-level verification; the two planned manual browser checks remain for end-of-phase UAT.

## Self-Check: PASSED

- Summary file exists at the required phase path.
- All four task commits are present in the current history.
- The summary's measured plan commit count is four (`a8f393f..5bb8671`).

---
*Phase: 07-all-dates-subscription-contract*
*Completed: 2026-10-14*
