---
phase: "06"
slug: "csv-import-security-revalidation"
status: draft
nyquist_compliant: false
wave_0_complete: false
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
| **Quick run command** | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.1 --php-branches 8.3 --scenario csv-workflows --case import-rows` |
| **Full suite command** | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.0,7.1 --php-supported upstream --php-min 8.3 --error-reporting E_ALL --scenario csv-workflows --case all` |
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
| 06-01-01 | 01 | 1 | SEC-01 | T-06-01 / T-06-02 | Same hostile artist name remains byte-for-byte stored, renders as inert text, and direct import/admin routes retain capability and nonce checks | Integration + HTTP | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.1 --php-branches 8.3 --scenario csv-workflows --case import-rows` | ✅ W0 | ⬜ pending |
| 06-01-02 | 01 | 1 | SEC-02 | T-06-03 | Each invalid nonblank optional URL rejects before writes with its column identified; blanks pass and accepted absolute HTTP(S) values remain exact | Integration | `rtk proxy bash tests/compat/run.sh matrix --wp-lines 7.1 --php-branches 8.3 --scenario csv-workflows --case import-rows` | ✅ W0 | ⬜ pending |

*Status: ⬜ pending · ✅ green · ❌ red · ⚠️ flaky*

---

## Wave 0 Requirements

- [ ] Extend `tests/compat/csv-import.php` so the hostile-name import reads the same artist back from the database and asserts the exact submitted name, in addition to the existing inert-output assertion.
- [ ] Name and assert the prepared-row check for blank optional URL columns, including that blank values remain blank. Existing fixture data already has the four URL cells empty; no new fixture or framework is needed.
- Existing `import-rows` and CSV browser fixture cover the remaining URL validation, per-column rejection, no-write snapshots, exact accepted URL values, and capability/nonce behavior.

---

## Manual-Only Verifications

All phase behaviors have automated verification. No manual-only verification is required.

---

## Validation Sign-Off

- [ ] All tasks have `<automated>` verify or Wave 0 dependencies
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all MISSING references
- [ ] No watch-mode flags
- [ ] Feedback latency is within the targeted-case budget
- [ ] `nyquist_compliant: true` set in frontmatter

**Approval:** pending
