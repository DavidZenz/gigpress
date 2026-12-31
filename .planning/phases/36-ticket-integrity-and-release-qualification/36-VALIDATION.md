---
phase: 36
slug: ticket-integrity-and-release-qualification
status: planned
nyquist_compliant: false
wave_0_complete: false
---
# Phase 36 validation

- 36-01 · TOUR-03 · Resolve venue and UTC clocks against independent summer offsets. Verify every saved destination and show time. Run `node --check tests/compat/ticket-tour.cjs`.
- 36-02 · PUB-15, TOUR-03 · Advance and postpone openings, move a show and change statuses during a sale. Compare unchanged controls. Run `node --check tests/compat/publication-origin.cjs`.
- 36-03 · FEED-15 · Check individual downloads, conditional requests and event changes on existing subscriptions. Run `node --check tests/compat/publication-tour.cjs`.
- 36-04 · UPD-13 · Assert the same public and private data before rejection, after rejection and after retry on both single-site and network installs. Run `node --check tests/compat/updates/browser.cjs`.
- 36-05 · REL-15, TOUR-03, FEED-15, PUB-15, UPD-13 · Reject missing, stale and altered records and keep the existing inventory. Run `python3 -B -m unittest discover -s tools/release`.
- 36-06 · REL-15 · Build twice, run the complete matrix and independently compare ZIP contents and both SHA-256 values. Run `git diff --check`.

Acceptance requires the installed publication and upgrade workflows on both WordPress lines and one complete candidate rehearsal. No live provider, production site or publication action.
