---
phase: 22
slug: bulk-editing
status: draft
nyquist_compliant: false
wave_0_complete: false
---

# Phase 22 validation

Extend existing fixtures. Run the bulk case after each change and the combined administration case at the end of each server wave. Check PHP syntax in the supported image. Use the installed ZIP for final acceptance.

| Task | Requirements | Required observation | Status |
| --- | --- | --- | --- |
| 01-01 | BULK-01, BULK-02 | The list opens the checked IDs alone. Correct or cancel a review with no show, related record or settings writes. | Planned |
| 01-02 | BULK-01, BULK-02 | Six validated choices, distinct per-row differences, malformed or expired requests refused. | Planned |
| 02-01 | BULK-03, BULK-04 | Stale shows and destinations, loss of access, no-op, failed write, failed report and replay. | Planned |
| 02-02 | BULK-03, BULK-04 | Only unresolved failures can enter a second confirmation. | Planned |
| 03-01 | BULK-05 | Private history and exact-once restore of original values, preserving later edits. | Planned |
| 03-02 | BULK-05 | Expiry, deletion, opt-in cleanup and independent Trash Undo. | Planned |
| 04-01 | BULK-01 through BULK-05 | Installed keyboard, no-script, narrow browser and 301-row selection. | Planned |
| 04-02 | BULK-01 through BULK-05 | Negative evidence tests and complete 2.8.0 compatibility rehearsal from 2.7.1. | Planned |

Quick check with prepared fixtures

```sh
rtk proxy bash tests/compat/run.sh cell --wp 7.1.5 --php 8.3 --scenario administration-workflows --case list-bulk
```

The acceptance run will include administration, uninstall, calendar, public, archive, CSV, upgrade and browser coverage. Record counts, limitations and the tested revision before closure.
