---
phase: 20
slug: visitor-experience-and-accessibility
status: draft
nyquist_compliant: false
wave_0_complete: false
---

# Phase 20 · Validation strategy

Use the repository’s isolated WordPress and MariaDB fixtures, PHP 8.3–8.6 images, Playwright and Python release tests. Exercise each change with its focused fixture and repeat the integrated checks at a clean source revision.

| Task | Requirements | Required result |
| --- | --- | --- |
| 01-01 | VISIT-01, VISIT-02 | A real shortcode filters artists by a saved key and resets a single listing. Unchanged classic output and malformed inputs have explicit checks. |
| 01-02 | VISIT-01, VISIT-02 | Entity intersections, fixed dates, period limits, stale values, repeated fields and sibling state are covered. |
| 02-01 | VISIT-01, VISIT-02 | Builder and private presets round-trip the exact settings, including without JavaScript. |
| 02-02 | VISIT-01, VISIT-02 | Block authoring, repeat editing, duplication and reordering retain distinct identities. |
| 03-01 | VISIT-03 | Readable controls, long names, visible focus, statuses and empty result recovery fit at 320 px and desktop. |
| 03-02 | FEED-08 | Exact combined and unrestricted feed destinations, disabled settings, history, event IDs and cancellation behavior agree. |
| 04-01 | VISIT-01, VISIT-02, VISIT-03, FEED-08 | Both installed packages pass mixed-page submission, reload, history, independent reset and actual downloads. |
| 04-02 | REL-11 | Runtime and report checks require new evidence alongside the prior 127 jobs. Two clean builds agree and the full rehearsal passes. |

Extend the public layout fixture before expanding authoring. Run `tests/compat/run.sh` after each server change, syntax checks and installed browsers after UI changes and the release unit suite before the full matrix. Inspect the rendered narrow and wide layouts. Additional calendar clients are optional. No credentials, real visitor data or production deployment are required.
