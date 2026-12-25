---
phase: 19
slug: native-wordpress-block
status: planned
nyquist_compliant: true
wave_0_complete: true
---

# Phase 19 validation

The existing layout test and private browser fixture supply the test harness. Baseline passed 57 layout checks on 7.1.5 at 0aabf40. Use focused tests at each step and run the full rehearsal on the final implementation.

| Task | Requirements | Required evidence |
| --- | --- | --- |
| 01-01 | BLOCK-01, BLOCK-03 | Register from a packaged block.json, render current rows, verify invalid settings and public defaults. |
| 01-02 | BLOCK-04 | Two block menus and a classic menu remain independent. Compare public IDs, schema, calendar and owner overrides. |
| 02-01 | BLOCK-01, BLOCK-02 | Post-scoped REST permission, bounded name results, deleted selections, empty and failed previews. |
| 02-02 | BLOCK-01, BLOCK-02 | Sidebar, keyboard selection, loading, counts, race handling, retry and recovery in WordPress. |
| 03-01 | BLOCK-01 through BLOCK-04 | Installed ZIP on both lines, real insert, save, reopen, change data and verify anonymous mixed output. |
| 03-02 | BLOCK-01 through BLOCK-04 | Negative report tests, repeatable builds, full rehearsal and user documentation. |

Keep synthetic site credentials and transient test files outside the repository. Close only after all roadmap criteria pass.
