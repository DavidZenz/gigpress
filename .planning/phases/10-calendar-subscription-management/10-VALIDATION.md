---
phase: 10
slug: calendar-subscription-management
status: planned
nyquist_compliant: false
wave_0_complete: true
created: 2026-12-22
---

# Phase 10 validation strategy

Use [the existing runner](../../../tests/compat/run.sh) with pinned images from [the release validation](../../../docs/audits/2.4.5-validation.json). Run settings-sections after each change and check authenticated behavior in the disposable admin fixture.

| Task | Requirements | Checks |
| --- | --- | --- |
| 10-01-01 | FEED-01, FEED-02, FEED-04 | Compare site-wide and filtered counts, limits and shortcode targets with actual public downloads. Reject invalid selections. |
| 10-01-02 | FEED-01, FEED-02, FEED-04 | Render the form and preview without scripts. Confirm settings isolation, labels, native form association and eligible shortcode output. |
| 10-02-01 | FEED-01 through FEED-04 | Search, reset, immediately update, discard obsolete responses and support accessible copy for both fields. |
| 10-02-02 | FEED-01 through FEED-04 | Run browser, administration, public calendar and syntax checks. Record actual results and update both readmes. |

Pass only with matching calendar counts, correct links, unchanged saved settings and no failing assertions. Verify desktop and narrow layout using the [UI contract](10-UI-SPEC.md).
