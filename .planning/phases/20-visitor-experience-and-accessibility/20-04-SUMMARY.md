---
phase: 20-visitor-experience-and-accessibility
plan: "04"
subsystem: publishing
tags: [wordpress, listings, accessibility, calendar]
provides: ["Installed visitor checks and release rehearsal"]
key-files:
  modified: [README.md, docs/releasing.md, docs/public-template-adoption.md, tests/compat/visitor-filters.cjs, tests/compat/visitor-filters.php, tests/compat/browser-bootstrap.php, tests/compat/run.sh, tests/compat/PUBLIC-BROWSER.md, lib/visitor-filters.php, tools/release/matrix.py, tools/release/test_release.py]
requirements-completed: [VISIT-01, VISIT-02, VISIT-03, FEED-08, REL-11]
completed: 2026-12-25
---

# Phase 20 plan 04 · Installed visitor checks and release rehearsal

Commits be22b25 and 2094168 added the two required installed visitor jobs, negative tests and documentation. Commit 08ddb03 preserves repeated and dotted query arguments across Apply and Reset. Both visitor jobs passed again from the exact clean snapshot. Commits a26da87 and 77041cc record the implementation and interface reviews, the installed comparisons and a live refresh with a separate calendar client.

All four decisions were verified on WordPress 7.0.9 and 7.1.5. The [installed results](20-ZIP-ACCEPTANCE.md) cover 2,736 independent comparisons, the history limit and the moved and cancelled show. The [interface review](20-UI-REVIEW.md) covers keyboard and layout behavior. The [control review](20-SECURITY.md) has no open items.

The [full rehearsal](20-RESULTS.json) passed all 129 jobs. The 127 earlier jobs remain in place. All eight standalone fixtures and 32 offline release tests passed. Four builds produced identical archives and manifests. Each of four installation paths preserved 52 calendar identities and the saved CSV mapping and calendar preset. Both Calc workflows covered three sites, retained 23 fields, found zero formulas and imported 5,000 selected rows.

The repository version and upgrade baseline stay at 2.6.0. This run used temporary 2.7.0 metadata and produced no publication bundle. The [validation notes](20-VALIDATION.md) describe corrections and retests.
