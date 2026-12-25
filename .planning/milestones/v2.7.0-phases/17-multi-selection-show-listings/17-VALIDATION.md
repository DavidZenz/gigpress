---
phase: 17
slug: multi-selection-show-listings
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 17 validation

All six tasks passed. The [verification report](17-VERIFICATION.md) links each roadmap criterion to the [complete results](17-RESULTS.json) and corresponding tests.

| Task | Requirement | Verified behavior |
| --- | --- | --- |
| 01-01 | PUB-03, PUB-04 | Two of three artists returned 25 show IDs. Two additional category filters narrowed the result to 23. Invalid or unavailable selections stopped the request. A valid selection with zero matches showed the empty state. |
| 01-02 | PUB-06 | Tied dates, custom and alphabetical ordering, grouped and flat limits, helper parity, labels, legacy aliases, cancellations, sold-out status and structured events matched the fixture. |
| 02-01 | PUB-05 | Embedded and standalone month and year counts agreed for upcoming, past, today and all. Ongoing dates, the expiry boundary, deleted shows, explicit dates, legacy links and reset passed. |
| 02-02 | PUB-06 | Single-ID and multi-selection destinations, hidden subscriptions, copied templates, keyboard submission, recovery and an anonymous calendar download passed. |
| 03-01 | UPD-07 | All four sites preserved the original records and 52 event IDs. After rejecting an invalid ZIP and again after retry, the profile interpreted the date as May 4, 2036 and the calendar preset selected 26 events. |
| 03-02 | REL-10 | The Ubuntu job covers pull requests, default branch pushes and manual dispatch. The browser exercise passed on Linux and macOS. A simulated browser failure stopped the fixture job. Both workflows passed actionlint. |

## Validation record

- On December 24, 2026, 29 offline tests passed. Each PHP branch from 8.3 through 8.6 linted all 116 PHP files and passed 61 CSV mapping checks. Each of nine public publishing jobs passed 263 assertions, including the 27 new listing checks and two new override checks. Eleven jobs exercised the 87-assertion calendar contract.
- Direct inspection of the per-site results confirmed 1,272 assertions in each of nine administration jobs and 131 in each of nine CSV workflow jobs. Each of the nine database upgrade jobs passed all eleven preservation cases without warnings, fatal errors or plugin errors.
- The [integrated rehearsal](../../../../docs/releasing.md) ran from a clean checkout of `ee345a6` with three workers. Browser tasks ran separately after the parallel jobs. All 125 jobs passed. Two builds matched the independent sample. The report and both file digests passed a separate inventory, package and source check.
- The spreadsheet exercise compared 23 fields from three sites, found zero formulas and verified identical exports. A separate script-disabled browser imported all 5,000 selected records.
- WordPress 7.0.7 and 7.0.9 on PHP 8.6 recorded known core deprecations in the POMO stream constructor and spl_object_hash. The report retains the counts from three affected jobs. The [review](17-REVIEW.md) documents a WordPress JavaScript exception after the deliberately rejected ZIP. The error notice was visible and retry succeeded on every site.

## Earlier attempts

The first two runs overlapped and failed validation. The first, on c8b17ca, timed out during network login on WordPress 7.0.9 and failed at the final 5,000-row confirmation. Its error summary lost the initial spreadsheet failure in the stack trace. The second, on 593639f, passed that full spreadsheet exercise but timed out during the single-site subscriber login on 7.0.9. Its WordPress 7.1.5 and PHP 8.3 administration job also returned an unparsable result. The raw response was unavailable. The same pinned job passed all 1,272 assertions on each of two new sites.

Commits c9b2354 and 8300847 improved diagnostics, profile navigation and visible error checks. An isolated run at 8300847 passed 124 of 125 jobs. Its WordPress 7.0.9 network subscriber login timed out. A separate reproduction recorded a complete login page, an invalid required field and no form submission. The [browser investigation](17-REVIEW.md) confirmed that WordPress autofocus can run after page load. Commit ee345a6 waits for that focus in script-enabled tests and checks form validity in both modes. The earlier unparseable administration response did not recur and its cause remains unconfirmed.

The attached report is a fresh run with no results copied from earlier attempts and no timeout increases.
