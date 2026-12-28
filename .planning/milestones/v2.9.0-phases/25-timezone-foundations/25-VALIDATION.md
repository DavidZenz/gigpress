---
phase: 25
slug: timezone-foundations
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 25 validation

| Task | Coverage | Observable result | Verification |
| --- | --- | --- | --- |
| 01-01 | ZONE-04, ZONE-05 | Three correct UTC starts, seconds, midnight, unknown and both DST spans. | hardening / time-calendar |
| 01-02 | ZONE-04 | Reject one-hour and half-hour gaps and overlaps including dates after 2038. Preserve legacy reads. | hardening / time-calendar and administration / list-bulk |
| 02-01 | ZONE-06 | Fresh, 1.0–1.6, interrupted and repeated installs retain data. | upgrade-preservation / all |
| 02-02 | ZONE-06 | Schema and recovery are verified before writes resume. Old metadata remains safe. | hardening / uninstall and upgrade-preservation |
| 03-01 | ZONE-01, ZONE-02, ZONE-03 | Standalone and inline venue defaults, show overrides, saved choices and explicit reset. | administration-workflows / entry-create |
| 03-02 | ZONE-02, ZONE-04, ZONE-05 | Accurate preview, field correction, retained state, related post and retry. | administration-workflows / all |
| 04-01 | ZONE-01, ZONE-02, ZONE-03, ZONE-04 | Keyboard and script-free entry, edit, copy and visible preview on both WordPress lines. | Isolated browser checks |
| 04-02 | ZONE-05, ZONE-06 | Actual 2.8.0 data upgrades without losing identities, settings or time interpretation. | Installed upgrade and regression sets |

## Feedback loop

Start with failing assertions in existing WordPress cases. Execute the affected case after each change. Exercise the integrated change on both supported WordPress lines and PHP 8.3–8.6. Verify installed behavior separately. Fix failures and rerun affected checks. Treat PHP 8.2 as diagnostic only. Keep native controls and public readers backwards compatible.

## Boundaries for review

Use the existing site and user capabilities and nonce on every administrative action. Test invalid scalar and array input, stale previews, unauthorized requests, a failed write and retry. Test actual UTC and site dates across midnight and verify no side effects on preview. No live calendars or production data are required.

## Measured results

| Scope | Outcome | Evidence |
| --- | --- | --- |
| Resolve and validate clocks | The focused calendar case passed all 76 checks. All 568,720 transition probes agreed across PHP 8.3–8.6. | [Plan 01](25-01-SUMMARY.md) · [Transition sweep](25-TRANSITIONS.md) |
| Upgrade or recover | Eleven preservation cases passed on each supported WordPress line. Recovery included partial fields, a marker written before journal removal and conflicting settings. | [Plan 02](25-02-SUMMARY.md) · [Upgrade fixtures](../../../../tests/compat/upgrade-preservation-migrations.php) |
| Submit, preview and retry | Each of the nine administration jobs passed 1,674 checks, including 136 on entry and 310 on the list. A failed final insert reused the related venue and post on retry. | [Plan 03](25-03-SUMMARY.md) · [Editor tests](../../../../tests/compat/administration-timezones.php) |
| Verify the installed plugin | All four native upgrade paths preserved the old records, settings, review comparisons and 52 calendar IDs per site. Both WordPress lines passed scripted and keyboard-only editor checks. | [Plan 04](25-04-SUMMARY.md) · [Installed results](25-ZIP-ACCEPTANCE.md) · [Interface review](25-UI-REVIEW.md) |

At `11b9ca6`, the [compatibility report](25-RESULTS.json) passed all 129 jobs and the 38 offline release tests passed. Each of the 16 hardening runs now requires 31 clock assertions. Each of the nine administration runs requires 46 entry and six list assertions. The upgrade fixture separately verifies the 26 show comparisons, the bulk destination and the scheduled venue. The [code review](25-REVIEW.md) and [control review](25-SECURITY.md) have no open findings.

## Validation audit 2026-12-27

| Metric | Count |
| --- | ---: |
| Requirements covered | 6 of 6 |
| Tasks covered | 8 of 8 |
| Remaining Phase 25 gaps | 0 |
| Pending manual checks | 0 |

The scope and limits of automated keyboard and accessibility checks are recorded in [the interface review](25-UI-REVIEW.md). The [handoff](25-HANDOFF.md) identifies the later tour, output and client requirements.
