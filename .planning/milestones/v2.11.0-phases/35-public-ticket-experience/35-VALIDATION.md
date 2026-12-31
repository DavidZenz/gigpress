---
phase: 35
slug: public-ticket-experience
status: validated
nyquist_compliant: true
wave_0_complete: true
---
# Phase 35 validation

| Plan | Evidence | Result |
| --- | --- | --- |
| 35-01 | Two distinct URLs per sale, price, presale gap, sold-out and cancelled controls in five views and JSON-LD | Passed |
| 35-02 | Browser clock, keyboard focus, 320 and 1280 pixel viewports, site-day and Vienna rollover, failed refresh and scripts off | Passed |
| 35-03 | RSS, regular and filtered subscriptions and single download. Changed content returned 200 with a new validator, unchanged content returned 304. Stable UIDs and untimed revision behavior | Passed |
| 35-04 | Two layouts and a saved profile, five persisted shows per path, four restricted contacts omitted per path, public filter count | Passed |
| 35-05 | Installed Chromium workflow on both WordPress lines. Release tests reject missing public ticket evidence | Passed |
| 35-06 | 53 release tests, 131 compatibility jobs, four native upgrade paths and independent manifest comparison | Passed |

See [browser checks](../../../../tests/compat/public-tickets.cjs), [fixture](../../../../tests/compat/fixtures/public-tickets.php), [rehearsal](35-ZIP-ACCEPTANCE.md) and [resolved findings](35-REVIEW.md).
