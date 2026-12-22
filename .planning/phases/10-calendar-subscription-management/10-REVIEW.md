---
phase: 10-calendar-subscription-management
reviewed: 2026-12-22T08:30:59Z
depth: standard
files_reviewed: 9
files_reviewed_list:
  - admin/calendar-builder.php
  - admin/settings.php
  - css/gigpress-admin.css
  - gigpress.php
  - output/ical.php
  - scripts/gigpress-admin.js
  - tests/compat/administration-calendar.php
  - tests/compat/administration-settings.php
  - tests/compat/calendar-builder.cjs
findings:
  critical: 0
  warning: 0
  info: 0
  total: 0
status: clean
---

# Phase 10 code review

Reviewed the changes from `cd40774` through `786c639` in the same session as implementation. Checked the user instructions in both readmes and the browser fixture guide against the controls.

## Resolved during review

A bookmark with a removed artist initially hid both output groups. Resetting the filters could restore a valid calendar with its URL still hidden. A new Chromium assertion reproduced this. The parent now hides unavailable results and only the shortcode has separate scope-dependent visibility. Reset revealed both fields in the regression run.

## Review results

- The Settings page and the authenticated preview handler require `manage_options`. The latter checks a WordPress nonce. The GET form only reads a selection. Every named builder input belongs to that form, leaving the normal settings submission independent.
- Both previews share the positive-ID parser and name resolver. The SQL aggregate uses the same show status, artist and venue membership, expiration boundary and saved limits as the public calendars. It avoids event construction. Empty calendars remain distinct from unavailable records.
- Initial HTML uses escaped attributes and text. Dynamic results use text content and field values. Old requests and copy acknowledgements cannot replace a newer selection. Failed requests clear the targets and reveal a retry action.
- Styles are confined to the builder. The selector search retains the current option and reuses the entry screen threshold. The test runner confines browser changes to the loopback fixture. The database test restores the original settings and removes its fixture rows.

The six changed PHP files parsed on all four pinned PHP versions. Node parsed both JavaScript files. No outstanding findings in the reviewed scope.
