# Reusable patterns

| Source | Application |
| --- | --- |
| `lib/calendar-selection.php`, `output/ical.php` | Validate canonical IDs, resolve active names, share ID predicates, status, date and limit rules. |
| `gigpress.php`, `admin/settings.php` | Generate existing public URLs. Reuse the Feeds row and WordPress localization. |
| `scripts/gigpress-admin.js` | Reuse search for long native lists, ignore stale preview responses and retain clipboard fallback. |
| `tests/compat/administration-settings.php`, `tests/compat/public-feeds.php` | DOM assertions and anonymous ICS membership checks. |
| `tests/compat/ADMIN-BROWSER.md` | Disposable synthetic site and keyboard, narrow layout and clipboard checks. |
