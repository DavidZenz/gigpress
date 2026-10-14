---
phase: "08"
slug: "archive-selection-and-calendar-semantics"
status: validated
nyquist_compliant: true
wave_0_complete: true
created: "2026-10-14"
---

# Phase 08 — Validation Strategy

> Per-phase validation contract for feedback sampling during execution.

---

## Test Infrastructure

| Property | Value |
|----------|-------|
| **Framework** | Repository-owned Bash, Docker, WordPress/PHP compatibility harness with PHP contract modules and `jq`. |
| **Config file** | `tests/compat/compose.yaml`, `tests/compat/run.sh` |
| **Quick feed run command** | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` |
| **Quick settings run command** | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` |
| **Full suite command** | `rtk proxy bash tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL` |
| **Estimated runtime** | Focused cells take about 11–12 seconds; the six-cell matrix takes about 2 minutes; the optional benchmark case takes about 45 seconds. |

---

## Sampling Rate

- **After every task commit:** Run the affected quick case: `ical-all-contract` for selector/serializer changes and `settings-sections` for option/UI changes.
- **After every plan wave:** Run both quick commands.
- **Before `$gsd-verify-work`:** Run the full public-publishing matrix and review recorded `EXPLAIN` and benchmark evidence.
- **Max feedback latency:** Measured at about 12 seconds per focused compatibility cell, below the 30-second target.

---

## Per-Task Verification Map

| Task ID | Plan | Wave | Requirement | Threat Ref | Secure Behavior | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|------------|-----------------|-----------|-------------------|-------------|--------|
| 08-01-01 | 08-01 | 1 | CAL-02 | T-08-01, T-08-02 | Missing key merges to blank; valid blank/zero/positive values save; the exact accessible control is isolated from `rss_limit`. | integration + settings (Wave 0 RED first) | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` | tests/compat/administration-settings.php | ✅ green |
| 08-01-02 | 08-01 | 1 | CAL-02 | T-08-01, T-08-03 | Invalid cap input preserves the previous complete settings value and reports exactly one error. | integration + settings | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` | tests/compat/administration-settings.php | ✅ green |
| 08-02-01 | 08-02 | 1 | CAL-03 | T-08-05, T-08-06, T-08-07 | One cancelled event has a show-ID/canonical-host UID, native status, publication method, and unchanged ordinary fields. | integration (Wave 0 RED first) | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` | tests/compat/public-feeds.php | ✅ green |
| 08-02-02 | 08-02 | 1 | CAL-03 | T-08-06, T-08-07, T-08-08 | UID remains stable through every editable field and cancellation reversal; sold-out/deleted and legacy isolation remain exact. | regression + integration | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract`; `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-contract` | tests/compat/public-feeds.php | ✅ green |
| 08-03-01 | 08-03 | 2 | CAL-02, CAL-03 | T-08-09, T-08-11, T-08-12 | Positive N selects end-date-ranked past membership, unions every ongoing/future row, and preserves stable event semantics without legacy inputs. | integration (Wave 0 RED first) | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` | tests/compat/public-feeds.php | ✅ green |
| 08-03-02 | 08-03 | 2 | CAL-02, CAL-03 | T-08-10, T-08-11, T-08-12, T-08-13 | Sentinel modes, ties, multi-day dates, forced boundaries, exact-once ordering, query evidence, and legacy isolation all hold; an unacceptable evidence verdict blocks completion. | regression + integration + measured query evidence | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract`; `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-contract`; `rtk proxy node -e 'const d=require("./.planning/phases/08-archive-selection-and-calendar-semantics/08-QUERY-EVIDENCE.json");if(d.verdict!=="acceptable"||!(d.fixture.total_rows>=5000)||d.page_size!==100)process.exit(1)'` | `tests/compat/public-feeds.php`; `08-QUERY-EVIDENCE.md`; `08-QUERY-EVIDENCE.json` | ✅ green |

---

## Wave 0 Requirements

- [x] Task 08-01-01 starts RED by extending `tests/compat/administration-settings.php` with blank default, setting placement/order, exact helper copy, and valid-save assertions.
- [x] Task 08-01-02 extends the settings case with invalid-input, error-count, idempotence, and exact storage-preservation assertions.
- [x] Task 08-02-01 starts RED by extending `tests/compat/public-feeds.php` with one stable UID/native cancellation/retained-fields path.
- [x] Task 08-02-02 expands the feed case with editable-field stability, cancellation reversal, sold-out/deleted, and legacy-isolation assertions.
- [x] Task 08-03-01 starts RED with positive-cap end-date membership plus ongoing/future and status coverage.
- [x] Task 08-03-02 adds missing/blank/zero, equal-rank ties, multi-day dates, forced pagination, full-tuple ordering, exact-once membership, and measured `EXPLAIN`/benchmark evidence for at least 5,000 shows and fixed 100-row pages. Machine-readable evidence must report acceptable bounds before completion; no index is a Wave 0 deliverable.

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Observe a cancelled all-dates event in a calendar client | CAL-03 | Clients may present or refresh subscribed calendar state differently; automated feed assertions cannot establish each client's UI. | Subscribe a test calendar to the public all-dates URL, request a cancelled show, and confirm the client displays its cancellation state while retaining the original title, schedule, venue, and show-page link. **Result: Pending user observation.** Record client/version and observation; make no refresh-time or history-display guarantee. |

---

## Validation Sign-Off

- [x] All tasks have an `<automated>` verify command or a Wave 0 dependency
- [x] Sampling continuity: no 3 consecutive tasks without automated verify
- [x] Wave 0 covers all missing test references
- [x] No watch-mode flags
- [x] Feedback latency is measured and under 30 seconds, or an explicit phase-specific limit is approved
- [x] `nyquist_compliant: true` set in frontmatter after validation

**Approval:** Automated validation passed; calendar-client cancellation UAT remains pending.

## Validation Audit 2026-10-14

| Metric | Count |
|--------|-------|
| Gaps found | 0 |
| Resolved | 0 |
| Escalated | 0 |

- All six plan tasks have passing automated evidence.
- The six-cell WordPress 7.0/7.1 × PHP 8.3/8.4/8.5 matrix passed 184 assertions per cell with zero plugin errors.
- Prior Phase 06 CSV import and Phase 07 settings regression contracts passed 18 and 270 assertions respectively.
- Calendar-client cancellation observation remains a separate human-only UAT item.
