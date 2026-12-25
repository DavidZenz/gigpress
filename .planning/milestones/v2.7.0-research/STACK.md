# Technology choices for GigPress 2.7.0

December 24, 2026 · Research for Phases 17–20 · Starting release [2.6.0](https://github.com/DavidZenz/gigpress/releases/tag/2.6.0)

## 17 · Public listings

Keep PHP 8.3+ and WordPress 7.0+. The existing [shortcode renderer](../../../output/gigpress_shows.php) and templates already cover the output formats. [WordPress shortcode defaults](https://developer.wordpress.org/reference/functions/shortcode_atts/) determine which keys reach a handler. Validate each supplied selector before treating omitted values as unrestricted. The [calendar parser](../../../lib/calendar-selection.php) already validates bounded lists, deduplicates them and puts IDs in numeric order. Keep the header and request handling specific to feeds.

Use the existing database tables. Build each list predicate with one integer placeholder per value and [wpdb::prepare](https://developer.wordpress.org/reference/classes/wpdb/prepare/). Scope, date boundaries and an optional row limit belong to the listing. Calendar history caps belong to feeds.

## 18 · Listing builder

Reuse the [PHP form and preview](../../../admin/calendar-builder.php), [script](../../../scripts/gigpress-admin.js) and [private user preferences](../../../admin/calendar-presets.php) patterns. Start with a form that works after a normal page reload. Enhance the same operation for live updates. Isolate listing presets from calendar presets and CSV profiles. Count matches on the server and bound preview work even if the published listing is unlimited.

## 19 · WordPress block

Recommend a dynamic block with a namespaced type, [block.json metadata](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-metadata/) and [registration in PHP](https://developer.wordpress.org/reference/functions/register_block_type/). Use WordPress editor components and its existing scripts. No additional public JavaScript framework or service is required. A small non-JSX editor script would fit this repository. If a build step is chosen, include its deterministic outputs and dependency metadata in the tested ZIP.

[Block API v3](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-api-versions/) supports the iframe editor. Exercise both supported WordPress lines and avoid assuming the canvas shares the parent document. [Dynamic rendering](https://developer.wordpress.org/block-editor/getting-started/fundamentals/static-dynamic-rendering/) keeps changing shows out of saved post HTML. The [editor preview guidance](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-server-side-render/) favors data-driven previews for new work. Compare a bounded preview from shared PHP selection logic with the public renderer. A server-rendered preview is an option if exact legacy template output is necessary. A custom [REST route](https://developer.wordpress.org/reference/functions/register_rest_route/) needs a permission callback and explicit argument handling.

## 20 · Visitor controls

Use a regular GET form with a visible submit button and reset link. Group related controls with [labels and legends](https://www.w3.org/WAI/tutorials/forms/grouping/). Preserve the current theme and custom templates. Test long translated labels, keyboard focus and [reflow at 320 CSS pixels](https://www.w3.org/WAI/WCAG22/Understanding/reflow.html) in a real browser. Reuse the public calendar URL helper for subscriptions.
