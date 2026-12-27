---
phase: 26
slug: international-tour-management
status: planned
nyquist_compliant: true
wave_0_complete: false
---

# Phase 26 validation

| Tasks | Requirements | Independent observations | Verification |
| --- | --- | --- | --- |
| 01-01, 01-02 | DATE-06 | Local instants, date correction, copied defaults, stale review, retry, limits and duplicates | administration-workflows / entry-create |
| 02-01, 02-02 | BULK-06, BULK-07 | Original and destination choices, explicit resets, intervening edits, private Undo | administration-workflows / list-bulk |
| 03-01, 03-02 | MOVE-03, BULK-07 | Local dates at either boundary, offsets, interdependent moves, protected restore | administration-workflows / list-bulk |
| 04-01, 04-02 | CSV-13, CSV-14 | Both file widths, mapping, typed clocks, per-row conflicts, warnings and correction reports | csv-workflows / all and hardening / import-preview |
| 05-01, 05-02 | All six | Installed keyboard operation, spreadsheet reimport and supported-version compatibility | browser fixtures, Calc and full matrix |

## Feedback loop

Start each change with failing evidence from the existing interfaces. Run focused cases after each fix and the complete 129 jobs against the integrated commit. Preserve all earlier assertions including the 2.8.0 upgrade and saved reviews. Treat previously known core notices separately. Never commit private fixture credentials.
