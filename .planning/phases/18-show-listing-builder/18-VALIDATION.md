---
phase: 18
slug: show-listing-builder
status: planned
nyquist_compliant: false
wave_0_complete: false
---

# Phase 18 validation

The Phase 17 baseline on cf3f307 passed all 41 layout-main checks on WordPress 7.1.5 and PHP 8.3 before changes.

| Task | Requirements | Independent check |
| --- | --- | --- |
| 01.1 | BUILD-02, BUILD-04 | Parse generated attributes with WordPress. Reject invalid or unavailable selections and retain canonical IDs. |
| 01.2 | BUILD-03, BUILD-04 | Compare counts, exact public IDs, order, grouping and five-row bound on the 26-show fixture. |
| 02.1 | BUILD-01, BUILD-02 | Exercise the native editor form and configured capability. Verify accessible labels, keyboard selection, narrow layout and no-script operation. |
| 02.2 | BUILD-03, BUILD-04 | Race two requests, fail and retry, simulate clipboard rejection and compare a real anonymous page with the preview. |
| 03.1 | BUILD-05 | Exercise user, site and preference isolation, revalidation, explicit writes and opt-in uninstall. |
| 03.2 | BUILD-01 through BUILD-05 | Reopen, update, rename and delete from a browser. Revisit the published page. Require runtime and browser evidence in the release checks. |

## Commands

Use the automated command in each plan after the corresponding task. Run the existing public, administration and uninstall cells first. The disposable browser fixture runs on loopback with a private session file. Finish with the offline release contracts, then the full [rehearsal](../../../docs/releasing.md) on committed source. Compare the package inventory before closing.
