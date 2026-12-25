# Phase 19 research · December 25, 2026

## Registration and rendering

Register `gigpress/shows` on init from [block metadata](https://developer.wordpress.org/block-editor/reference-guides/block-api/block-metadata/) with API version 3. Use a WordPress script handle with explicit WordPress dependencies and a scoped editor stylesheet. The plugin needs no JavaScript build tool or public editor dependencies. Both the [packager](../../../../tools/package-release.py) and [independent verifier](../../../../tools/release/candidate.py) need exact paths for the shipped files.

Use a [dynamic block](https://developer.wordpress.org/block-editor/getting-started/fundamentals/static-dynamic-rendering/). Store the listing object, with decimal IDs for selected entities. Omit unrestricted groups. On render, validate the original settings before defaults can widen the scope. Call the shared public renderer directly. Existing shortcuts and owner templates need their normal variables, date ordering, subscriptions, cancellation text and JSON-LD.

The old menu reads one shared date. Give a block its own form ID and query parameter scoped to the post and occurrence. Duplicate blocks must be independent. Pass the date explicitly to the renderer. Preserve the existing classic parameter and sibling dates on local submissions. Do not copy arbitrary incoming query fields into cross-site forms.

## Editing and permissions

Use [WordPress editor components](https://developer.wordpress.org/block-editor/getting-started/fundamentals/block-wrapper/) and [data-driven preview](https://developer.wordpress.org/block-editor/reference-guides/packages/packages-server-side-render/). Keep saved configuration separate from transient labels, searches and preview responses. Discard out-of-order results and stop showing stale rows immediately. Keep valid empty listings publishable.

WordPress [cookie authentication](https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/) supplies the REST nonce through wp.apiFetch. A [permission callback](https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/) must additionally check [edit_post](https://developer.wordpress.org/reference/functions/current_user_can/) against the route’s post ID. The Listing Builder AJAX handler checks a different capability and includes a private preset token. Use dedicated read-only endpoints and the underlying PHP preview functions. Return bounded names and listing data. No preset or show mutation endpoint is needed.

## Validation Architecture

Use the existing public layout fixtures to compare actual IDs, grouped limits, template selection, calendar links and schema. Verify independent forms and invalid input in the same request. Test the real WordPress editor and anonymous output on both lines, with an author lacking show management. Install only the verified contents of the candidate ZIP. Require evidence in the matrix and test that incomplete reports fail validation.

The unmodified layout test passed 57 assertions on WordPress 7.1.5 with PHP 8.3 at 0aabf40. See [validation](19-VALIDATION.md) for the planned checks.
