# Technology choices for GigPress 2.8.0

December 26, 2026 · Show Management and Tour Scheduling · Based on GigPress 2.7.1

Keep the published WordPress 7.0+ and PHP 8.3+ requirements. The existing PHP, WordPress database API, native HTML forms and small JavaScript enhancements cover all four phases. No additional libraries, build tools, external services or schema change are needed for the proposed design. Revisit storage after measuring the largest selection and Undo record.

## 21 · Find and select shows

Extend the [Shows table](../../../admin/shows.php) and its [list state and query](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/handlers.php#L394). WordPress marks [WP_List_Table](https://developer.wordpress.org/reference/classes/wp_list_table/) as private. Keeping the current table also preserves its Edit, Copy, Trash and direct-show links. Use the existing joins, one set of conditions for both count and page queries, and a stable final show-ID sort.

For literal text, call [wpdb::esc_like](https://developer.wordpress.org/reference/classes/wpdb/esc_like/) before adding the surrounding wildcards and passing the value to `prepare`. Bind IDs as integers, dates and statuses as strings. Restrict sort direction and column names to known choices. Measure broad and selective searches with the [archive fixture](../../../tests/compat/hardening-archive-bench.php) before adding indexes or a search service.

Use the [Listing Builder](https://github.com/DavidZenz/gigpress/blob/da34881f2f42c1d503c91f4549eb507ebe6cc37e/admin/listing-builder.php#L60) for the name-picker pattern. Group related controls with [fieldsets and legends](https://www.w3.org/WAI/tutorials/forms/grouping/) and make the changing selection count a [status message](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html). A normal form submission must also show the resulting count. Send only the visible page's changes and a short reference to the saved choices. PHP's [input variable limit](https://www.php.net/manual/en/info.configuration.php#ini.max-input-vars) makes a hidden field per show across the entire archive unreliable.

## 22 · Review, change and undo

Use WordPress capability checks, action-specific nonces, a private expiring preview and a single-use claim inside the [data lock](../../../lib/mutation-lock.php). [WordPress nonces](https://developer.wordpress.org/apis/security/nonces/) can be reused and do not establish permission. A [transient](https://developer.wordpress.org/apis/transients/) can disappear before its stated expiry. Loss of a preview should require a new review. Loss of a cache entry should never remove the only copy of a completed change's Undo data.

Start with a bounded, non-autoloaded option per operation, scoped to the site and owner. Keep only the values needed for a safe restore and the state to compare before restoring. Follow the [existing cleanup patterns](../../../admin/db.php) for expiry, permanent deletion and uninstall. Measure serialized size, write failures and competing submissions before deciding whether more storage is justified.

## 23 · Generate independent dates

Use PHP's `DateTimeImmutable`, a finite loop and a set of excluded dates. Validate input, parser warnings and round trips because [date parsing accepts overflow](https://www.php.net/manual/en/datetimeimmutable.createfromformat.php). Feed each candidate into the existing [event date and time checks](../../../lib/event-time.php). Keep one normal GigPress show per accepted date. A recurring-series library would add a second editing and identity model for records that must remain independent.

## 24 · Move shows and refresh subscriptions

Use [wp_timezone](https://developer.wordpress.org/reference/functions/wp_timezone/) and local calendar arithmetic. PHP distinguishes [elapsed time from civil time](https://www.php.net/manual/en/datetime.examples-arithmetic.php) across clock changes. Keep the existing calendar renderer and [revision state](../../../lib/calendar-state.php). RFC 5545 defines a persistent [UID](https://www.rfc-editor.org/rfc/rfc5545#section-3.8.4.7), a revision [SEQUENCE](https://www.rfc-editor.org/rfc/rfc5545#section-3.8.7.4) and an exclusive [event end](https://www.rfc-editor.org/rfc/rfc5545#section-3.6.1).

Build on the existing [upgrade fixture](../../../tests/compat/updates/browser.cjs), [matrix](../../../tools/release/matrix.py) and [approval workflow](../../../docs/releasing.md). Use a temporary 2.8.0 rehearsal and a verified 2.7.1 installation. PHP 8.2 remains diagnostic only.
