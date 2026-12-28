# Phase 27 code patterns

| Work | Existing path | Pattern to keep |
| --- | --- | --- |
| Local scope | [Listing selection](../../../../lib/listing-selection.php) and [public input](../../../../lib/public-input.php) | Restrict scope and sort choices. Use prepared parameters. Constrain the source before counts and date menus. |
| Zone labels | [Prepared values](../../../../gigpress.php) and [template adoption](../../../../docs/public-template-adoption.md) | Plain data for feeds, escaped fragments for templates. Keep owner partials independent. |
| Calendar selection | [iCalendar](../../../../output/ical.php), [builder](../../../../admin/calendar-builder.php) | Same route, filters, sample and count. Limit pages to 100. Preserve the cursor fields. |
| Refresh | [Calendar state](../../../../lib/calendar-state.php), [HTTP response](../../../../lib/feed-response.php) | Stored identities per route, fingerprint of the published event, conditional responses and unchanged reads. |
| Validation | [Hardening driver](../../../../tests/compat/hardening.php), [visitor browser](../../../../tests/compat/visitor-filters.cjs), [release tools](../../../../tools/release/matrix.py) | Named assertions, a disposable fixture, real HTTP, independent expectations and fail-closed package checks. |
