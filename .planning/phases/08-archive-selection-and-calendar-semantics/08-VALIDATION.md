---
phase: "08"
slug: "archive-selection-and-calendar-semantics"
status: draft
nyquist_compliant: false
wave_0_complete: false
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
| **Estimated runtime** | Not measured; record during the first compatibility-harness run. |

---

## Sampling Rate

- **After every task commit:** Run the affected quick case: `ical-all-contract` for selector/serializer changes and `settings-sections` for option/UI changes.
- **After every plan wave:** Run both quick commands.
- **Before `$gsd-verify-work`:** Run the full public-publishing matrix and review recorded `EXPLAIN` and benchmark evidence.
- **Max feedback latency:** Establish from the first quick-case run; do not assume a duration before measurement.

---

## Per-Task Verification Map

Task IDs and wave assignments will be filled from the verified Phase 08 plans.

| Task ID | Plan | Wave | Requirement | Threat Ref | Secure Behavior | Test Type | Automated Command | File Exists | Status |
|---------|------|------|-------------|------------|-----------------|-----------|-------------------|-------------|--------|
| To be assigned | To be assigned | To be assigned | CAL-02 | — | Invalid cap input preserves the previous stored value; prepared query values are bounded integers. | integration + settings | Quick feed and settings commands above | Extend existing cases | pending |
| To be assigned | To be assigned | To be assigned | CAL-02 | — | Blank/missing/zero is unlimited; positive N selects latest past shows by end date and includes every ongoing/future show once across forced page boundaries. | integration | Quick feed command above | Extend `tests/compat/public-feeds.php` | pending |
| To be assigned | To be assigned | To be assigned | CAL-03 | — | Show-ID UID remains stable through editable-field changes and cancellation reversal; cancelled status is serialized without removing normal event details. | integration | Quick feed command above | Extend `tests/compat/public-feeds.php` | pending |
| To be assigned | To be assigned | To be assigned | CAL-03 | — | Sold-out shows remain included, deleted shows are excluded, and legacy route/filter/`rss_limit` behavior remains unchanged. | regression + integration | Quick feed command above | Extend existing cases | pending |

---

## Wave 0 Requirements

- [ ] Extend `tests/compat/public-feeds.php` with cap membership, end-date ranking, equal-rank ties, forced pagination, UID edit stability, cancellation reversal, and cancelled-field preservation assertions.
- [ ] Extend `tests/compat/administration-settings.php` with blank default, setting placement/order, exact helper copy, sanitizer, invalid-input, and storage-preservation assertions.
- [ ] Record `EXPLAIN` and benchmark evidence for unlimited, positive-cap, and multi-page query shapes before considering an index. No index is a Wave 0 deliverable.

---

## Manual-Only Verifications

| Behavior | Requirement | Why Manual | Test Instructions |
|----------|-------------|------------|-------------------|
| Observe a cancelled all-dates event in a calendar client | CAL-03 | Clients may present or refresh subscribed calendar state differently; automated feed assertions cannot establish each client's UI. | Subscribe a test calendar to the public all-dates URL, request a cancelled show, and confirm the client displays its cancellation state while retaining the original title, schedule, venue, and show-page link. Record client/version and observation; make no refresh-time or history-display guarantee. |

---

## Validation Sign-Off

- [ ] All tasks have an `<automated>` verify command or a Wave 0 dependency
- [ ] Sampling continuity: no 3 consecutive tasks without automated verify
- [ ] Wave 0 covers all missing test references
- [ ] No watch-mode flags
- [ ] Feedback latency is measured and under 30 seconds, or an explicit phase-specific limit is approved
- [ ] `nyquist_compliant: true` set in frontmatter after validation

**Approval:** pending
