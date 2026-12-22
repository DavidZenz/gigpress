# Phase 09 patterns

| Responsibility | Existing source | Reuse |
| --- | --- | --- |
| Registration and link placement | `gigpress.php` | `add_gigpress_feeds`, shortcode and query URL helpers |
| Positive numeric IDs | `lib/public-input.php` | `gigpress_public_id` for one scalar, reject the complete selection if any ID fails |
| Read and response errors | `lib/feed-response.php` | `gigpress_feed_rows`, no-store error response, complete response spool |
| Selection and serialization | `output/ical.php` | `gigpress_ical_all_page_sql`, `gigpress_ical_all_rows`, `gigpress_ical_render` |
| Identity | `lib/calendar-state.php` | `gigpress_calendar_revision` returns the persisted all-dates UID |
| Test isolation | `tests/compat/public-feeds.php`, `tests/compat/hardening-feeds.php` | Independent parser, loopback HTTP, restore fixture data and settings in finally |
