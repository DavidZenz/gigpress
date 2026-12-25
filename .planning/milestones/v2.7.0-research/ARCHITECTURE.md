# Integration points for GigPress 2.7.0

December 24, 2026 · Recommendations for discussion

## 17 · Resolve the selection once

[The public renderer](../../../output/gigpress_shows.php) has separate paths for grouped and flat results, a standalone menu and an upcoming check. The legacy upcoming and archive wrappers delegate to the primary shortcode. The [sidebar](../../../output/gigpress_sidebar.php) already accepts several IDs using a more permissive parser. Preserve its behavior unless explicitly changed.

1. Accept the established shortcode keys. Normalize populated artist, tour and venue groups before rendering. Keep distinct outcomes for no restriction, a valid selection with zero matches, and an unavailable selection. Share bounded ID parsing with the [calendar](../../../lib/calendar-selection.php) while retaining calendar-specific URL rules.
2. Share eligibility across list rows, menu totals and previews. Include the same artist and venue joins and exclude deleted shows. Classify ongoing shows with the existing expiry boundary. Build month and year options over matching start dates before applying the selected date. Preserve [legacy date parameters](../../../lib/public-input.php).
3. Apply grouping, sort and limit after filtering. Add a stable tie breaker for equal date and time values. Restrict grouped work to matching artists. Measure query count with many unselected artists before adopting an alternative to the existing per-artist query.
4. Keep template-facing scalar variables compatible for existing pages. Supply normalized arrays separately. The [header](../../../templates/shows-list-start.php) and [row](../../../templates/shows-list.php) interpret a truthy artist as one artist. A multi-artist flat result needs an artist column. The [footer](../../../templates/shows-list-footer.php) takes IDs from the final row. Construct combined subscription targets from the full selection. Preserve the template lookup order in [gigpress.php](../../../gigpress.php).

## 18 · Reuse the query for previews

Translate form input into the same validated settings as the shortcode. Share the selection and counts across scripted and ordinary submissions. Distinguish total matches, displayed rows and the preview sample. Show the user which count is which. Invalidate outdated previews while edits are pending. Serialize only supported values. Parse the generated shortcode through WordPress in tests and compare ordered show IDs.

Model named configurations on [calendar presets](../../../admin/calendar-presets.php) with a separate site-specific key. Published text carries explicit settings. A preset name, user ID or lookup token should never be needed to render it. Include the new preference in the existing [opt-in cleanup](../../../admin/db.php).

## 19 · Integrate one dynamic block

Register the editor script and metadata with the plugin. Map block attributes into the existing PHP renderer so a visitor sees the same templates, status labels and optional JSON-LD as a shortcode. Separate the editor preview context from public query parameters. Check that post editors can preview without access to site settings or another user's presets.

The [packager](../../../tools/package-release.py) and [independent verifier](../../../tools/release/candidate.py) both enumerate allowed files. Neither currently includes block metadata. Explicitly include the chosen metadata, script, styles and any dependency file in both inventories. Build twice and insert the block from an installed ZIP. A development checkout alone cannot confirm distribution.

## 20 · Keep visitor state local to one listing

Make visitor filters opt-in. Combine each request with the publisher’s fixed choices by intersection. Use distinct control IDs and link parameters when two listings share a page. Preserve other query arguments on submit, reset and navigation. Use the existing filtered all-dates helper for entity groups. Keep month, limit and ordering out of subscription URLs. Public feeds retain their own history policy and event IDs.

## Release path across phases

In Phase 17, advance [the previous release](../../../tools/release/baseline.json) using the verified 2.6.0 assets. [The update browser](../../../tests/compat/updates/browser.cjs) currently takes its snapshot on 2.4.5. Preserve that comparison, then add a second checkpoint after the manual upload when CSV profiles and calendar presets first exist. Check the same preferences after a failed update and successful retry, including actual reuse. Update [site readback](../../../tests/compat/updates/site.php) and [matrix validation](../../../tools/release/matrix.py) together.

Move focused Linux browser feedback earlier in [compatibility CI](../../../.github/workflows/compatibility.yml). Keep the existing manual fixture run. In Phase 20, validate the integrated rehearsal on the supported matrix. The [release workflow](../../../.github/workflows/release.yml) still requires a separate versioned commit, fresh validation and explicit approval.
