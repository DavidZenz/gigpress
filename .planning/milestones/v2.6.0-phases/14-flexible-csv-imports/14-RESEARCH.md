# Phase 14 · Import research

The [milestone research](../../v2.6.0-research/ARCHITECTURE.md) and [handoff](14-HANDOFF.md) identify two independent paths into one review. Inspection of the current code confirmed the following.

- `admin/csv.php` combines tokenization with native header validation. Extract the former, preserving its quote, newline, BOM, UTF-8 and row behavior. Keep the 24-cell sentinel for native parsing. Cap custom inputs at 100 source columns with an explicit error on overflow. Detect the separator by comparing header width and consistent sample records under the three allowed dialects.
- Represent a source column by its position, with a displayed label and samples. Exact, case-insensitive matches and a short alias list can suggest destinations. Duplicate matches require manual disambiguation. All 23 destinations come from the native schema. Avoid silent truncation and implicit conversion of text.
- The validator expects ISO dates and 24-hour times with seconds. Parse the selected calendar format strictly before validation. Keep the distinction between blank and midnight. The existing validator checks calendar ordering and site-local times. Use the existing country codes and related post checks.
- Use the existing site-scoped review key and expiry schedule. A mapping session holds the bounded UTF-8 input privately until remapping, cancellation, confirmation, replacement or expiry. Keep raw cells out of form fields. Bind each transition to the current review, distinguish mapping from a confirmable review and invalidate old confirmations on remap. A 2.5.0 review has no mapping state and must remain usable.
- Native forms and the existing import feedback focus support JavaScript-disabled WordPress administration. Keep the familiar native action and add an explicit custom action. Present one source column per row, sample text and a destination control. Preserve the existing export panel.

## Validation architecture

Use fast PHP parser checks, the existing WordPress CSV workflow cells, disposable browser sites with Playwright, the two-site Calc round trip and native updater fixtures. Compare normalized records and exported rows. Cover strict and malformed source formats, unmapped data, row numbers, no writes before confirmation, ownership, expiry and remapping. No third-party parser or new dependency is required.
