---
phase: 10
slug: calendar-subscription-management
status: passed
nyquist_compliant: true
wave_0_complete: true
created: 2026-12-22
---

# Phase 10 validation strategy

Use [the existing runner](../../../../tests/compat/run.sh) with pinned images from [the release validation](../../../../docs/audits/2.4.5-validation.json). Run settings-sections after each change and check authenticated behavior in the disposable admin fixture.

| Task | Requirements | Checks |
| --- | --- | --- |
| 10-01-01 | FEED-01, FEED-02, FEED-04 | Compare site-wide and filtered counts, limits and shortcode targets with actual public downloads. Reject invalid selections. |
| 10-01-02 | FEED-01, FEED-02, FEED-04 | Render the form and preview without scripts. Confirm settings isolation, labels, native form association and eligible shortcode output. |
| 10-02-01 | FEED-01 through FEED-04 | Search, reset, immediately update, discard obsolete responses and support accessible copy for both fields. |
| 10-02-02 | FEED-01 through FEED-04 | Run browser, administration, public calendar and syntax checks. Record actual results and update both readmes. |

Pass only with matching calendar counts, correct links, unchanged saved settings and no failing assertions. Verify desktop and narrow layout using the [UI contract](10-UI-SPEC.md).

## Results on December 22, 2026

All four tasks passed on the [recorded revision](10-RESULTS.json). Each administration job contains 36 independent comparisons of event totals to HTTP downloads and 18 rendered shortcode checks. The [Chromium run](10-UI-REVIEW.md) covers both forms, live previews and copy interactions. The full public publishing cases and a separate archive job cover existing routes, event identities, pagination and limits.

| Check | Jobs | Assertions per job |
| --- | ---: | ---: |
| Administration workflows | 8 | 1,260 |
| Public publishing | 8 | 224 |
| Hardening | 2 | 278 |
| Large calendar archive | 1 | 7 |
| Settings save and read-back | 1 | 20 |

The 12,455 assertions count each case once per runtime and exclude aggregate runner flags. Browser interactions and syntax checks are additional. No plugin errors, fatal errors or menu warnings were recorded.
