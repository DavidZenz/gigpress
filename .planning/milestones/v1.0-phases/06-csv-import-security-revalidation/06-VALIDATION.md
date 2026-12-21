---
phase: "06"
slug: "csv-import-security-revalidation"
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-10-14"
---

# Phase 6 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Repository compatibility harness: PHP assertions under WordPress + MariaDB containers |
| **Config file** | `tests/compat/compose.yaml`; browser HTTP fixture also uses `tests/compat/compose.browser.yaml` |
| **Quick run command** | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.1 --wp-versions '7.1=7.1.3' --php-branches 8.3 --scenario csv-workflows --case import-rows` |
| **Full suite command** | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.0,7.1 --wp-versions '7.0=7.0.7;7.1=7.1.3' --php-supported upstream --php-min 8.3 --error-reporting E_ALL --scenario csv-workflows --case all` |
| **Estimated runtime** | ~2–5 minutes for the targeted case; full supported-runtime matrix varies with upstream PHP branches and image availability |

---

## Sampling Rate

- **After every task commit:** Run the targeted `import-rows` matrix command above.
- **After every plan wave:** Run the full supported-runtime CSV workflow matrix above.
- **Before `$gsd-verify-work`:** Full suite must be green, then run the owned browser CSV smoke below against the same source revision.
- **Browser smoke command:** `rtk proxy bash tests/compat/run.sh browser-fixture --action smoke --wp 7.1.3 --php 8.3 --case csv`
- **Max feedback latency:** 300 seconds for the targeted case; the full matrix may take longer because it includes multiple runtime cells.

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Threat Ref | Secure Behavior | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|------------|-----------------|-----------|-------------------|-------------|--------|
| 06-01-01 | 01 | 1 | SEC-01 | T-06-01 / T-06-02 | Same hostile artist name remains byte-for-byte stored, renders as inert text, and direct import/admin routes retain capability and nonce checks | Integration + HTTP | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.1 --wp-versions '7.1=7.1.3' --php-branches 8.3 --scenario csv-workflows --case import-rows` | ✅ W0 | ✅ green |
| 06-01-02 | 01 | 1 | SEC-02 | T-06-03 | Each invalid nonblank optional URL rejects before writes with its column identified; blanks pass and accepted absolute HTTP(S) values remain exact | Integration | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.1 --wp-versions '7.1=7.1.3' --php-branches 8.3 --scenario csv-workflows --case import-rows` | ✅ W0 | ✅ green |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [x] Extend `tests/compat/csv-import.php` so the hostile-name import reads the same artist back from the database and asserts the exact submitted name, in addition to the existing inert-output assertion.
- [x] Name and assert the prepared-row check for blank optional URL columns, including that blank values remain blank. Existing fixture data already has the four URL cells empty; no new fixture or framework is needed.
- Existing `import-rows` and CSV browser fixture cover the remaining URL validation, per-column rejection, no-write snapshots, exact accepted URL values, and capability/nonce behavior.

---

## Manual-Only Verifications

All phase behaviors have automated verification. No manual-only verification is required.

---

## Validation Sign-Off

- [x] All tasks have `<automated>` verify or Wave 0 dependencies
- [x] Sampling continuity: no 3 consecutive tasks without automated verify
- [x] Wave 0 covers all MISSING references
- [x] No watch-mode flags
- [x] Feedback latency is within the targeted-case budget
- [x] `nyquist_compliant: true` set in frontmatter

**Approval:** validated 2026-10-14

## Validation Audit 2026-10-14

| Metric | Count |
|--------|-------|
| Gaps found | 0 |
| Resolved | 0 |
| Escalated | 0 |

## Validation Evidence

- Targeted `import-rows` matrix passed on WordPress 7.1.3/PHP 8.3.35 with both Phase 06 named assertions true and zero warnings, fatals, or plugin errors.
- Full `csv-workflows --case all` matrix passed on WordPress 7.0.7 and 7.1.3 across PHP 8.3.35, 8.4.26, and 8.5.11: 6 runtime cells, 126 assertions per cell, zero warnings, fatals, or plugin errors.
- Owned CSV browser smoke passed on WordPress 7.1.3/PHP 8.3.35: all 16 multipart HTTP checks passed, including invalid nonce/subscriber denials without writes and fixture cleanup.

## December 21 milestone verification

All nine runtime combinations passed 131 CSV checks each. The 23 row-import assertions now exercise strict readback of a decomposed Unicode artist name. The 18-check real multipart fixture covered confirmation and the refreshed export controls. See the [milestone results](../../../../docs/audits/v1.0-milestone-validation.json).
