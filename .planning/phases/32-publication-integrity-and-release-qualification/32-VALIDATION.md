---
phase: 32
slug: publication-integrity-and-release-qualification
status: draft
nyquist_compliant: false
wave_0_complete: true
created: "2026-12-30"
---

# Phase 32 validation

## Test infrastructure

The 45 offline tests pass on the starting revision. All five core archives and the pinned plugin pair match the expected digests. The disposable calendar environment has Playwright, Chromium, a local Thunderbird image, khal, vdirsyncer, icalendar and LibreOffice Calc. Use an owned browser session and a new private observations directory for a fresh run.

## Sampling rate

Run focused checks after each task. Recreate the disposable site before each full journey. Run each upgrade topology and both reader pairs in the final rehearsal. Replay client reports and validate mutation tests before sign-off. Fail the phase if any required job is missing.

## Per-task verification map

| Task | Requirements | Check | Pass condition | Status |
| --- | --- | --- | --- | --- |
| 32-01-1 | TOUR-02 PUB-12 | `node --check tests/compat/tour-reference.cjs` | Controls are distinct from the thirty imported dates. Show clocks stay independent of the common reveal. | Pending |
| 32-01-2 | TOUR-02 PUB-12 | `node tests/compat/publication-tour.cjs` | Zero early shows, one reviewed control cancellation and thirty exact selected IDs survive the handoff in order. | Pending |
| 32-02-1 | PUB-12 TOUR-02 FEED-13 | `node --check tests/compat/publication-origin.cjs` | The single control remains visible before release and all 30 dates appear together at equality. Filtered results, metadata and times agree. | Pending |
| 32-02-2 | PUB-12 TOUR-02 FEED-13 | `node tests/compat/publication-tour.cjs` | Tied controls are stable and never repeated. The in-flight request stays private and the first fresh request returns every intended date once. | Pending |
| 32-03-1 | FEED-13 TOUR-02 PUB-12 | `node tests/compat/publication-tour.cjs` | Only the moved and cancelled shows advance revisions. Each client displays exactly the expected events twice per stage with no duplicates. | Pending |
| 32-03-2 | FEED-13 TOUR-02 PUB-12 | `python3 -B tests/compat/calendar/verify_publication.py --help` | Both readers and both zones on both WordPress lines have matching, reproducible observations. Wrong times or missing stages fail. | Pending |
| 32-04-1 | UPD-11 | `bash tests/compat/updates/run.sh 7.1.5 8.3 both` | All baseline performances stay public. The recovered draft stays out of public calendars and listings on single-site and network installations. | Pending |
| 32-04-2 | UPD-11 | `python3 -B -m unittest discover -s tools/release` | Missing evidence on any of four upgraded sites fails validation. | Pending |
| 32-05-1 | REL-14 PUB-12 FEED-13 TOUR-02 | `python3 -B -m unittest discover -s tools/release` | The 129 existing jobs and two new ones are all required. The report matches the installed ZIP, manifest, WordPress and commit. | Pending |
| 32-05-2 | REL-14 PUB-12 FEED-13 TOUR-02 | `python3 -B -m unittest discover -s tools/release -p test_publication_proof.py` | A stale report, mismatched hash, failed job or duplicate client cannot qualify the candidate. | Pending |
| 32-06-1 | TOUR-02 PUB-12 FEED-13 UPD-11 REL-14 | `python3 -B -m unittest discover -s tools/release` | An operator can distinguish origin errors from stale cache or client observations and safely recover using documented steps. | Pending |
| 32-06-2 | TOUR-02 PUB-12 FEED-13 UPD-11 REL-14 | `python3 -B tools/release/candidate.py --output` | Two builds agree and the complete matrix, native paths, client replays and both spreadsheets pass on the same candidate. | Pending |

## Edge coverage

- **TOUR-02** — Check equal clocks as separate shows, empty public tour results, an unrelated public control and stable three-page selection.
- **PUB-12** — Test exact equality, absent private downloads, and tied ordering across a history cap and a 100-row page.
- **FEED-13** — Check growing membership, a repeated read, a moved row and an updated cancellation with stable route-specific identities.
- **UPD-11** — Compare the failed update, successful retry and a review that predates the new publication model.
- **REL-14** — Reject incomplete, ambiguous or stale observations.

## Manual checks and limits

Real disposable reader profiles supply displayed values. The checks cannot establish third-party cache expiry or automatic polling frequency. A separate milestone audit and release decision follow qualification.
