---
phase: 36
slug: ticket-integrity-and-release-qualification
status: passed
nyquist_compliant: true
wave_0_complete: true
---
# Phase 36 validation

- 36-01 · TOUR-03 · Resolve venue and UTC clocks against independent summer offsets. Verify every saved destination and show time. Run `node --check tests/compat/ticket-tour.cjs`.
- 36-02 · PUB-15, TOUR-03 · Advance and postpone openings, move a show and change statuses during a sale. Compare unchanged controls. Run `node --check tests/compat/publication-origin.cjs`.
- 36-03 · FEED-15 · Check individual downloads, conditional requests and event changes on existing subscriptions. Run `node --check tests/compat/publication-tour.cjs`.
- 36-04 · UPD-13 · Assert the same public and private data before rejection, after rejection and after retry on both single-site and network installs. Run `node --check tests/compat/updates/browser.cjs`.
- 36-05 · REL-15, TOUR-03, FEED-15, PUB-15, UPD-13 · Reject missing, stale and altered records and keep the existing inventory. Run `python3 -B -m unittest discover -s tools/release`.
- 36-06 · REL-15 · Build twice, run the complete matrix and independently compare ZIP contents and both SHA-256 values. Run `git diff --check`.

Acceptance requires the installed publication and upgrade workflows on both WordPress lines and one complete candidate rehearsal. No live provider, production site or publication action.

## Results on December 31, 2026

All five JavaScript syntax checks, 55 offline release-tool tests, the direct WordPress 7.1.5 tour and the installed 7.1.5 upgrade job passed. The first complete rehearsal passed 130 jobs. The 7.1.3 / PHP 8.6 full-workflows probe produced input that jq could not parse at column 10. The log did not retain the input, so the cause is unknown. The same pinned job passed in isolation. No code change or relaxed assertion was needed.

Re-ran the entire suite from clean commit `6df20ca93a320c9aa97c101166a15236a16dedff` with three workers. All 131 jobs passed in [one report](36-RESULTS.json), including the spreadsheet round-trip. Both rehearsal runs produced byte-identical assets. Independently tested ZIP integrity, compared all 159 entry digests with the [manifest](36-MANIFEST.json) and revalidated the complete report against the two SHA-256 values.

| Asset | Bytes | SHA-256 |
| --- | ---: | --- |
| ZIP | 685096 | `6afb183075013384bd95956aa6062e61c5069d7cd8fbd6c726ce9a7843ca9b1c` |
| Manifest | 16036 | `e044dc98fb9a9b3ce2a83dfa9bd17b72c87c0963a286d309e4e3ce415f1f9608` |

Reproduction uses `python3 -B tools/release/candidate.py --rehearse 2.11.0 --output <new-directory> --cache <pinned-archives> --jobs 3` with the [release prerequisites](../../../../docs/releasing.md#rehearse-locally). Keep rehearsal assets private. The live workflow builds and validates its own assets.
