# Acceptance risks for GigPress 2.7.0

December 24, 2026 · Each row describes a check to add or retain. The current [2.6.0 audit](../milestones/v2.6.0-MILESTONE-AUDIT.md) covers the previous scope.

| Phase | Risk | Evidence to collect |
| --- | --- | --- |
| 17 | A comma-separated argument expands a listing to every artist. | Seed three artists. Request two and compare exact ordered show IDs with the expected subset. Repeat with overlapping venues, tours, repeated IDs and an unavailable member. |
| 17 | A menu counts an ongoing event as past. | Start a show in the previous month and end it tomorrow. Check upcoming, today, past and all, including counts for its start month and year. Compare standalone and embedded menus. |
| 17 | Limiting or grouping silently changes an older page. | Compare single-ID and unfiltered HTML with 2.6.0, exercise per-artist and flat limits, tied times and a selected month. Check custom ordering, headings, row widths and corresponding JSON-LD events. |
| 17 | A combined footer subscribes to the final row only. | Reverse sort order and change the limit. The subscription target must retain every selected entity. Test the subscription visibility setting and existing single-entity links. |
| 17 | An upgrade comparison starts too early to include 2.6.0 preferences. | Create and reuse a saved CSV mapping and calendar preset on the installed 2.6.0 site. Check both again after update failure and recovery in both installation modes. Retain the original pending review and UID comparisons. |
| 17 | Local browser success hides a Linux-only failure. | Run the affected browser cases on Linux before release dispatch. Exercise actual controls by keyboard and keep the result assertions. The [first 2.6.0 run](https://github.com/DavidZenz/gigpress/actions/runs/51569497822) stopped at the confirmation checkbox. |
| 18 | A late response or failed preview leaves an obsolete shortcode available. | Change the selection during a pending preview, force a failed response, then recover. Verify the copied code, manual copy and no-script form select the expected records. |
| 18 | A renamed or removed preset breaks a page. | Reopen and edit a saved selection, publish it, remove it and revisit the page anonymously. Check isolation across users and sites. |
| 19 | The block works only in the checkout or only outside the editor iframe. | Install the ZIP. Insert, preview, publish and reopen a real post on both WordPress lines. Check asset loading and rendering after editing a show. |
| 19 | The block and classic pages diverge. | Compare the same settings through the builder, shortcode, editor and anonymous page, including empty results, partial and complete overrides and structured data where enabled. |
| 20 | A visitor filter broadens a curated selection or changes a neighboring listing. | Load two listings. Submit, share, revisit and reset one by keyboard with scripts disabled. Verify the other selection and unrelated page arguments remain intact. |
| 20 | Visitors confuse a month view with a permanent calendar. | Confirm visible all-dates wording and independent feed membership. Check ongoing dates, caps, rescheduling and cancellation. Record client/version and observations separately if a real client is available. |
| 20 | Long labels or actions become inaccessible. | Exercise 320px and desktop layouts, visible focus, meaningful labels, reset after zero matches and clear sold-out and cancelled states. Check bundled and customized layouts. |

## Evidence discipline

Use synthetic data and a fixed fixture date or dates relative to the plugin clock. Assert exact membership as well as counts. Keep before-and-after observations separate. Browser checks establish rendered interactions. Feed parsing establishes the served calendar. Only a client observation establishes what a particular app displayed.

Retain the [full inventory](../../tools/release/matrix.py) and its report validation. Extend it for new checks without replacing older upgrade, import or calendar scenarios. Discard failed runs as release candidates and preserve their diagnostics. Follow the [release guide](../../docs/releasing.md) for a fresh review.
