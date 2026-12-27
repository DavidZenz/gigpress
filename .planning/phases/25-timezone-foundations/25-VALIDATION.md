---
phase: 25
slug: timezone-foundations
status: planned
nyquist_compliant: true
wave_0_complete: false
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
