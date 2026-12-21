---
phase: "07"
slug: "all-dates-subscription-contract"
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-10-14"
---

# Phase 07 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Repository-owned Bash + WordPress/PHP compatibility harness, with PHP case modules and `jq` contracts |
| **Config file** | `tests/compat/compose.yaml`, `tests/compat/run.sh` |
| **Quick run command** | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` |
| **Full suite command** | `rtk proxy bash tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL` |
| **Estimated runtime** | ~30 seconds for a focused cell; matrix duration depends on the supported upstream PHP cells |

---

## Sampling Rate

- **After every task commit:** Run the smallest affected single case (`ical-all-contract` or `settings-sections`).
- **After every plan wave:** Run both the quick feed command above and `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections`.
- **Before `$gsd-verify-work`:** Run the full supported WordPress/PHP public-publishing matrix and complete the manual browser checks below.
- **Max feedback latency:** 30 seconds for a focused cell.

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Threat Ref | Secure Behavior | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|------------|-----------------|-----------|-------------------|-------------|--------|
| 07-01-01 | 01 | 1 | CAL-01 | T-07-01, T-07-02 | Anonymous all-dates route returns encoded historical/ongoing/future membership, excludes deleted rows, and is registered fail-closed | integration | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` | ✅ | ✅ green |
| 07-01-02 | 01 | 1 | CAL-01 | T-07-02, T-07-03 | New feed ignores legacy selectors and `rss_limit`; legacy `ical-contract` preserves route, membership, filters, limit, and serialization | regression/integration | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` plus `--case ical-contract` | ✅ | ✅ green |
| 07-02-01 | 02 | 2 | CAL-01 | T-07-05, T-07-06 | Blank title follows site-title changes until customized; invalid settings retain prior values through the real Settings API | integration | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` | ✅ | ✅ green |
| 07-02-02 | 02 | 2 | CAL-01 | T-07-07, T-07-08 | Admin URL/Copy/status DOM is safe, selectable, independent of `display_subscriptions`, and progressively enhanced | DOM/integration + manual browser | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` | ✅ | ✅ green |
| 07-03-01 | 03 | 3 | CAL-01 | T-07-09, T-07-11 | All-dates metadata follows only `rss_head`, uses canonical URL/effective title, and escapes hostile attributes | DOM/integration | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` | ✅ | ✅ green |
| 07-03-02 | 03 | 3 | CAL-01 | T-07-10, T-07-12 | Shortcode safely renders default/custom text regardless of `display_subscriptions`; bundled footer remains free of the link | integration + manual browser | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` | ✅ | ✅ green |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [x] Task 07-01-01 adds `ical-all-contract` to `tests/compat/public-publishing.php` and every `tests/compat/run.sh` allowlist/required-case contract before production route work.
- [x] Tasks 07-01-01/02 extend `tests/compat/public-feeds.php` with membership, response, title, selector/limit independence, deterministic order, state snapshots, and legacy-regression assertions.
- [x] Tasks 07-02-01/02 and 07-03-01 extend `tests/compat/administration-settings.php` with title lifecycle, URL/Copy controls, `rss_head`/`display_subscriptions` matrix, sanitization, and context-safe output assertions.
- [x] Task 07-03-02 adds shortcode output and untouched-default-footer assertions to `ical-all-contract`.
- [x] Manual browser acceptance steps are defined below for URL selection, clipboard success/fallback, keyboard use, visible copy status, and opt-in shortcode placement.
- [x] No framework install is needed; existing infrastructure covers the phase requirement.

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Admin URL selection and Copy control | CAL-01 | Clipboard permission and fallback selection behavior are browser-dependent | In the local WordPress fixture, turn off “Show RSS and iCalendar subscription links”; confirm the all-dates URL remains selectable in GigPress subscription settings. Test Copy with clipboard access available, then test the fallback by denying clipboard access if the browser permits it. Confirm the URL remains selected/copyable and success or fallback status is visible. Verify keyboard focus and activation. **Result:** Pass — keyboard copy success was observed, and the user confirmed the clipboard-rejection fallback behavior. |
| Opt-in link placement | CAL-01 | Confirms owner-controlled placement in an actual page and absence from the default listing | Place the shortcode on a test page with public subscription links disabled. Confirm the chosen page shows the all-dates link and the bundled show-list footer does not show it automatically. **Result:** Pass — the user confirmed the manually placed link appeared and the default footer remained link-free. |

---

## Validation Sign-Off

- [x] All tasks have `<automated>` verify or Wave 0 dependencies
- [x] Sampling continuity: no 3 consecutive tasks without automated verify
- [x] Wave 0 covers all MISSING references
- [x] No watch-mode flags
- [x] Feedback latency < 30s for focused cells
- [x] `nyquist_compliant: true` set in frontmatter

**Approval:** execution, automated checks, and manual browser checks complete; no validation gaps remain.

## Validation Audit 2026-10-14

| Metric | Count |
|--------|-------|
| Gaps found | 0 |
| Resolved | 0 |
| Escalated | 0 |

## December 21 milestone verification

All nine runtime combinations passed 185 publishing and 1,171 administration assertions each. The settings case contributed 277, all-dates 38 and the legacy calendar 19. Browser checks covered Copy success, rejection, selection and repeat activation. See the [milestone results](../../../../docs/audits/v1.0-milestone-validation.json).
