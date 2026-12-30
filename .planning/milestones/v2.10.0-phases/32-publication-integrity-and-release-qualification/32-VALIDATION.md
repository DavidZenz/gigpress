---
phase: 32
slug: publication-integrity-and-release-qualification
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-12-30"
validated: "2026-12-30"
---

# Phase 32 validation

## Test infrastructure

The starting revision passed 45 release tests. The final revision `5e010ca` passed 53, including negative checks on each upgraded site, the installed publication history, the three calendar exercises and the candidate review summary. Use the [local prerequisites](../../../../docs/releasing.md#rehearse-locally) with the [calendar environment](../../../../tests/compat/README-calendar-acceptance.md#run-both-subscribed-clients).

| Run | Command |
| --- | --- |
| Offline | `python3 -B -m unittest discover -s tools/release -v` |
| One origin | [Run a fresh owned WordPress session](../../../../tests/compat/README-publication-tour.md#reproduce-a-single-failure) |
| Full installed rehearsal | `python3 -B tools/release/candidate.py --output "$work/candidate" --cache "$cache" --rehearse 2.10.0 --jobs 3` |
| Retained reader evidence | [Replay the checked files](32-CLIENTS.md#replay) |

## Sampling rate

Focused checks ran after each change. The final run required all 131 jobs. The reader checks ran on both WordPress lines with persistent profiles. Each stage required two refreshes. The [compatibility report](32-RESULTS.json), the [client observations](32-CLIENTS.md) and offline negative tests are all necessary for sign-off.

## Per-task verification map

| Task | Requirements | Executed check and observed result | Result |
| --- | --- | --- | --- |
| 32-01-1 | TOUR-02 PUB-12 | [Fixed controls](../../../../tests/compat/fixtures/publication-tour.php) and [time reference](../../../../tests/compat/tour-reference.cjs) separated the three controls from 30 imported IDs. | Passed |
| 32-01-2 | TOUR-02 PUB-12 | [Organizer and publisher](../../../../tests/compat/publication-tour.cjs) selected three pages of drafts, reviewed the same IDs and cancelled a separate pending date on both sites. | Passed |
| 32-02-1 | PUB-12 TOUR-02 FEED-13 | [Signed-out checks](../../../../tests/compat/publication-origin.cjs) matched listings, filters, structured data, RSS, clocks, four feeds and individual events. | Passed |
| 32-02-2 | PUB-12 TOUR-02 FEED-13 | A paginated read crossing the cutoff stayed unchanged. The next request saw 31 shows. GET and HEAD revalidation, private previews and the two-entry history limit passed. | Passed |
| 32-03-1 | FEED-13 TOUR-02 PUB-12 | [Persistent profiles](../../../../tests/compat/calendar/clients.cjs) retained the public control and gained exactly 30 entries. Only one event changed per public edit. | Passed |
| 32-03-2 | FEED-13 TOUR-02 PUB-12 | [Replay](../../../../tests/compat/calendar/verify_publication.py) matched all 160 refreshes to venue times, statuses and installed stages. Negative tests rejected wrong starts and incorrect counts. | Passed |
| 32-04-1 | UPD-11 | Both [upgrade jobs](../../../../tests/compat/updates/browser.cjs) checked failed ZIP, retry, four subscriptions, 26 published shows and two private confirmations on both topologies. | Passed |
| 32-04-2 | UPD-11 | [Release tests](../../../../tools/release/test_release.py) rejected missing, partial and mistyped recovery observations on every upgraded site. | Passed |
| 32-05-1 | REL-14 PUB-12 FEED-13 TOUR-02 | [Inventory](../../../../tools/release/matrix.py) preserved all 129 previous names and required two new installation results. Both had the exact ten stages. | Passed |
| 32-05-2 | REL-14 PUB-12 FEED-13 TOUR-02 | [Mutation tests](../../../../tools/release/test_publication_proof.py) rejected stale builds, early disclosure, duplicate profiles and identical wrong results on both sites. | Passed |
| 32-06-1 | TOUR-02 PUB-12 FEED-13 UPD-11 REL-14 | [Operations guide](../../../../tests/compat/README-publication-tour.md) and [review output](../../../../tools/release/candidate.py) distinguish origin, cache and reader observations. Rehearsal supplies no approval data. | Passed |
| 32-06-2 | TOUR-02 PUB-12 FEED-13 UPD-11 REL-14 | [Two matching builds](32-ZIP-ACCEPTANCE.md), four native updates, all 131 jobs, both spreadsheet formats and all three [client replays](32-CLIENTS.md) passed. | Passed |

## Manual checks and limits

No outstanding manual acceptance items. Disposable profiles exercised real applications. They cannot establish automatic refresh timing or behavior of an unrelated cache, reader or site. Milestone audit and release approval are separate decisions.

## Validation audit 2026-12-30

Twelve tasks mapped to five requirements. Six plan artifacts and six integration links verified. All six negative conditions have executable checks. No outstanding gaps, skips or waivers.
