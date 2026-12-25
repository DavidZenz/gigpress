# Phase 20 · Implementation patterns

| Concern | Existing pattern | Extension |
| --- | --- | --- |
| Identity and URL state | [Public input](../../../../lib/public-input.php) and [block instances](../../../../lib/shows-block.php) | Use per-listing GET fields, a separate opt-in path and a persisted key independent of placement. |
| Eligibility | [Calendar predicates](../../../../lib/calendar-selection.php) and [listing source](../../../../lib/listing-selection.php) | Keep prepared values, one set of membership rules and explicit invalid state. |
| Builder and inspector | [Listing settings](../../../../lib/listing-preview.php), [native builder](../../../../admin/listing-builder.php), [inspector](../../../../blocks/shows/editor.js) | Submit configuration only. Let the existing validation, preview and preset flow serialize the new settings. |
| Public presentation | [Renderer](../../../../output/gigpress_shows.php), [template policy](../../../../docs/public-template-adoption.md), [styles](../../../../css/gigpress.css) | Preserve the template lookup order. Scope styles and accessible markup to their respective elements. |
| Calendar | [iCalendar helpers](../../../../gigpress.php) and [calendar source](../../../../output/ical.php) | Reuse both all-dates routes. Exercise the real URL over HTTP. |
| Verification | [Browser instructions](../../../../tests/compat/PUBLIC-BROWSER.md), [release validation](../../../../tools/release/matrix.py) | Keep the prior 127 jobs. Require signed-out visitor checks on each WordPress line from the installed ZIP. |

The historical codebase map predates the block and release tooling. These references use the current checkout.
