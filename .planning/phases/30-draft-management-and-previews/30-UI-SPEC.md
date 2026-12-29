# Phase 30 interface contract

December 29, 2026 · WordPress administration · [Decisions](30-CONTEXT.md)

## Design system

Use native WordPress controls and the existing Shows, bulk review, CSV and entry layouts. Use the system font, inherited heading sizes and 400/600 weights. Use the admin color scheme, a single primary action per form and visible focus. Use existing 4, 8, 12 and 16 pixel gaps and the existing narrow-screen breakpoint. Keep explanatory text with its controls. Use the public show template and responsive classes inside the marked preview. No new UI library, images, animation or external service.

## Surfaces

- E1 · Shows table with publication dropdown, filters for search, status and dates, selected checkboxes and pagination. Report an empty list, invalid filters, stale selection or save error.
- E2 · Copy as draft form with local time and timezone inputs, a Save draft button and a return link. Keep corrections private on validation errors and suppress post controls.
- E3 · Preview selected drafts button and private listing table with mobile labels, skipped count and return link. Explain an empty result or lost permission. Disable calendar actions.
- E4 · Publish selected drafts button and review table with exact local dates, artist, venue, zone, count and exclusions. Allow a publisher to confirm once or cancel. Explain expiry or lost access.
- E5 · Publication history list and result table with counts, expiry, partial failures and a retry button for failed rows. Show an empty state and recheck access.
- E6 · CSV upload form with draft radio selected by default and publisher-only immediate option. Mapping profile dropdown, review table and checkboxes keep intent across pagination and errors. Offer correction download and new upload.
- E7 · Export filter form and summary with published count, excluded drafts, timezone warning and download button. Report empty or failed requests. Refresh on filter changes.

## Copywriting Contract

| Surface | Normal state | Empty, error and recovery |
| --- | --- | --- |
| Shows | Label the new filter **Publication** with All, Drafts and Published. Keep status choices independent. | Retain invalid input feedback. Changing membership warns before clearing a selection. |
| Copy | **Copy as draft** opens a private entry. Explain that this creates a separate show without an article. | Return field-level errors and allow correction without changing the source. |
| Preview | **Preview selected drafts** opens **Private preview** in the same window. Offer a route back to Shows. | Explain when nothing is selected or eligible. Identify the number skipped. |
| Publish | **Publish selected drafts** opens a review. Label confirmation with the exact count and explain the 15-minute window. | Show exclusions and omit confirmation if nothing can be published. Explain how to restart after expiry. |
| Results | Separate published, skipped and failed rows. Explain 24-hour history and how to review failed dates again. | Show an empty history message. Ask the publisher to check history if a write cannot be verified. |
| Import | **Import as drafts** starts checked. Show **Publish immediately** only to publishers. Repeat the intent on the review, confirmation and result. | Correct the source file by row number. A new review starts private unless a publisher explicitly chooses immediate publication. |
| Export | Show matching public rows, excluded drafts and any timezone loss before download. | Update counts for an empty selection. Retain the server-rendered Apply filters fallback. |

## UI Considerations

- Check zero, one and several matches for the list, review and CSV forms. A partial selection keeps its checked rows on paging. An empty set cannot trigger publication.
- Show a stale selection or failed review separately from success. Preserve recoverable input and point to a safe next action. Counts and text must convey partial results without color.
- Native navigation submits each form with JavaScript off. During a request the current page stays visible. Only a response may announce success. The enhanced export preview must ignore older responses and handle failure.
- At 320 CSS pixels, long artist and venue names, local times, IDs and error text wrap within their section. Retain table headers or equivalent mobile labels. No control requires a pointer, hover or a timed animation.
- Test keyboard submission, focus, accessible names and live feedback with an authorized manager and a publisher. Inspect the separate visitor response. Use a narrow viewport and the installed browser harness.

The seven surfaces cover the 51 applicable state checks identified by the UI probe. Verification uses the [validation plan](30-VALIDATION.md).
