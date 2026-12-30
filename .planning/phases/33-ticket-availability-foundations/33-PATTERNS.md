# Existing patterns

[Publication](../../../lib/publication.php) owns the single request clock. [Announcement time](../../../admin/announcement-time.php) resolves wall minutes including overlaps. [Entry tickets](../../../admin/entry-publication.php) bind each editor to a saved row. [Show clock](../../../admin/timezones.php) already provides a read-only AJAX and form preview. [CSV](../../../admin/csv-export.php) uses its own SQL and needs explicit field handling. [Bulk review](../../../admin/bulk-apply.php) compares the original row under a lock. Keep these paths authoritative.
