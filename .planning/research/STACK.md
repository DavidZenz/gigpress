# Ticket timing · stack

GigPress 2.11.0 · December 30, 2026 · Phases 33–36

Keep WordPress 7.0+, PHP 8.3+ and the current procedural plugin. The released [show schema](../../admin/db.php) already owns the ticket URL, phone, free-text price, performance zone, publication state and announcement instant. A vendor SDK, queue, new service or front-end dependency would add moving parts without helping a fresh request decide which link is available.

## Time

- Reuse the [request cutoff](../../lib/publication.php) across all rows and representations. WordPress [checks WP-Cron on page loads](https://developer.wordpress.org/plugins/cron/). A job can be late on a quiet site. No ticket release depends on a job, visitor browser clock or write during rendering.
- Factor the wall-minute resolution in [announcement-time.php](../../admin/announcement-time.php) into a shared helper. The [PHP transitions API](https://www.php.net/manual/en/datetimezone.gettransitions.php) can return false for fixed offsets. Preserve the existing fallback, enumerate actual offsets and round-trip each candidate. Keep announcement-specific future time constraints separate from editing a sale already in progress.
- Use explicit zone names and UTC instants for scheduling. Keep a deliberate choice of occurrence for a repeated hour. Compare integer timestamps once per request. Preserve current date-only and multi-day performance handling.

## Storage and test tooling

Use the plugin's [existing upgrade path](../../admin/db.php). Distinguish a legacy unconfigured row from an incomplete scheduled row. Verify required fields on both new and resumed migrations before enabling edits. Do not copy a provider URL into another public field as a fallback.

Use the current [compatibility runner](../../tests/compat/run.sh), Chromium with scripts on and off, installed ZIP fixtures and [release validator](../../tools/release/matrix.py). Test clocks belong in disposable fixtures only. Keep the approved runtime pins, manual approval process and ZIP format.
