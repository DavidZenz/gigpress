---
status: complete
phase: 06-csv-import-security-revalidation
source: [06-VERIFICATION.md]
started: 2026-12-21
updated: 2026-12-21
---

# Phase 06 acceptance

Codex ran these scenarios with automated browser and WordPress fixtures. The browser test used Chrome with JavaScript disabled. The database and request checks used the repository compatibility runner.

## Current Test

[testing complete]

## Tests

### 1. Review, confirm and export on two sites

expected: Preview leaves the show count alone. After confirmation the new shows, artist and tour are available immediately. Exporting with both filters returns the two imported shows.
result: pass
evidence: Each site began with 26 shows. The corrected confirmation page showed 28 on the destination site, and the two filtered downloads matched byte for byte after the Calc round trip. The [CSV acceptance record](../../archived-20261013-phases/05-csv-import-export/05-CSV-ACCEPTANCE.md) includes the original failure, correction and retest.

### 2. Preserve accepted text and reject invalid submissions

expected: The stored artist name and valid URL values retain their spelling. Artist markup displays as text. Rejected URLs, a failed nonce check and insufficient permissions leave the database unchanged.
result: pass
evidence: Nine runtime combinations passed the CSV checks, including the decomposed Unicode artist name and all four optional URL columns. The multipart fixture passed all 18 checks. See the [validation results](../../../../docs/audits/v1.0-milestone-validation.json) and [verification report](06-VERIFICATION.md).

## Summary

total: 2
passed: 2
issues: 0
pending: 0
skipped: 0
blocked: 0

## Gaps

None.
