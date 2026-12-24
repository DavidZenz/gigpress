---
phase: "16"
slug: advanced-calendar-subscriptions
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-24"
---

# Phase 16 control verification

| Plan | Implemented control | Evidence |
| --- | --- | --- |
| T-16-01 | Accept positive decimal IDs in a single list per parameter, bound each list before normalization, and require every selected entity to resolve. Prepare values separately from fixed query identifiers. | [Anonymous response tests](../../../../tests/compat/public-filtered-calendar.php) cover malformed, oversized, unavailable, empty and combined selections. |
| T-16-02 | Keep the preview independent of the options submission. Clear old copy targets and disable saving until a current response succeeds. Render names as text. | [Browser checks](../../../../tests/compat/calendar-builder.cjs) cover a delayed response, retry, keyboard controls, hidden stale outputs and unsaved site settings. |
| T-16-03 | Require administrator capability, POST and a site-specific WordPress nonce. Read current-user metadata, revalidate selections before storage and require confirmation to delete. Only public IDs appear in shared URLs. | [Settings checks](../../../../tests/compat/administration-calendar.php) inspect stored keys, isolation, incomplete input, deletion and stale tours. [Uninstall checks](../../../../tests/compat/hardening-uninstall.php) cover retention and deliberate cleanup. |

This record covers the three planned controls. Public calendars remain public even when the editor preset is private.
