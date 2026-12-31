# Existing extension points

- lib/sale.php and gigpress_prepare in gigpress.php project raw, display and plain values. output/gigpress_shows.php consumes the plain fields for JSON-LD.
- scripts/gigpress.js honors the plugin script preference. Enhance timed actions without a new dependency.
- lib/calendar-state.php builds calendar descriptions. lib/feed-response.php handles conditional requests and output spooling.
- admin/csv-export.php shares selection predicates and returns exclusion text to both preview paths.
- tests/compat/fixtures/presales.php and tests/compat/presales.cjs exercise installed code through a disposable clock.
