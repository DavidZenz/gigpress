---
phase: "18"
slug: show-listing-builder
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-25"
---

# Phase 18 control verification

The three planned controls were checked against 9d7b62b using implementation review and the project's functional fixtures.

| Plan | Implemented control | Evidence |
| --- | --- | --- |
| [T-18-01](18-01-PLAN.md) | Validate complete ID groups and display choices before serialization. Resolve every selected entity. Use the existing parameterized membership logic, fixed sort expressions and a bounded sample. Surface a failed query as an unavailable preview. | [Preview tests](../../../../tests/compat/listing-preview.php) cover malformed, excessive, unavailable and empty selections, a failed count and shortcode parity. [Installed checks](18-ZIP-ACCEPTANCE.md) cover the 25-selection limit for each group. |
| [T-18-02](18-02-PLAN.md) | Use the configured Shows capability on the submenu, page and authenticated preview. Require POST, nonce, required fields and a completion marker. Escape server output and populate browser labels as text. Clear stale results immediately. | [Admin checks](../../../../tests/compat/administration-listing.php) cover changed permission, incorrect request tokens, incomplete requests and read-only previews. [Browser checks](../../../../tests/compat/listing-builder.cjs) cover an editor without Settings, a denied subscriber, a delayed success, a failed response and recovery. |
| [T-18-03](18-03-PLAN.md) | Use a site-specific current-user key, an explicit action, POST, capability, nonce and the shared data lock. Save and update revalidate the reviewed choices. Verify the resulting metadata and require confirmation for deletion. | [Preset checks](../../../../tests/compat/administration-listing.php) cover user isolation, collisions, changed settings, deleted tours and separate CSV and calendar data. [Uninstall checks](../../../../tests/compat/hardening-uninstall.php) cover retention by default and cleanup limited to the current site. |

Only synthetic loopback sites were used. Verification artifacts exclude credentials, cookies and private session files. Published shortcodes contain their own choices and carry no private preset key.
