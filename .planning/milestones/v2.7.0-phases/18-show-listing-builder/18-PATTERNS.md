# Phase 18 implementation patterns

| Responsibility | Existing example | Application |
| --- | --- | --- |
| Menu and assets | `add_submenu_page(..., $gpo['user_level'], "gigpress-shows", ...)` in [gigpress.php](../../../../gigpress.php) | Follow Shows with a sibling page. Use its registered screen for scripts. |
| Selection and ordering | `gigpress_listing_source($filters, $scope)` in [gigpress_shows.php](../../../../output/gigpress_shows.php) | Share the same rows, stable order and grouping with the PHP preview. |
| Filter values | `gigpress_ical_filter_values($filters)` in [calendar-selection.php](../../../../lib/calendar-selection.php) | Produce canonical lists, including in the shortcode and preset. |
| Forms and live requests | [calendar-builder.php](../../../../admin/calendar-builder.php) and [gigpress-admin.js](../../../../scripts/gigpress-admin.js) | Native labeled controls and preview first, then enhance search, copy and request ordering. |
| User preferences | `get_user_meta(get_current_user_id(), ...)` in [calendar-presets.php](../../../../admin/calendar-presets.php) | A new site key, verified writes under the shared lock, opt-in cleanup. |
| Browser evidence | [calendar-builder.cjs](../../../../tests/compat/calendar-builder.cjs) and [matrix.py](../../../../tools/release/matrix.py) | Reuse the private loopback session and check successful evidence from the source commit. |
