# Phase 26 interface contract

December 27, 2026 · [Decisions](26-CONTEXT.md)

| Surface | Required behavior |
| --- | --- |
| Multiple dates | Offer venue default, WordPress site time and named choices. Correct one occurrence without changing others. Show the effective timezone and each timed boundary’s offset and UTC date and clock. Keep an untimed show date-only. |
| Bulk edit | Default to keeping each show’s saved timezone. Distinguish applying each destination’s default, selecting site time and choosing one named zone. Explain that the advertised time stays fixed. Review the current and proposed effect for each show. |
| Reschedule | Show both local dates with their respective offsets and UTC results. Explain missing, repeated and occupied times and linked rows. Give a clear action for changed data and Undo conflicts. |
| Import | Keep the 23 fields and mapping profiles. Expose an optional **Show timezone** destination. Explain `site` and named zones. Preserve row selection, correction downloads and source-row references. |
| Export | Label the 23- and 24-column options. Count shows that lose a named choice and offer the preserving format before downloading. Provide matching templates and a script-free path. |

Use native controls and notices, descriptive labels, associated errors, meaningful focus order and explicit actions. Preserve unsaved input, support keyboard use and script-free confirmation, keep long names and results readable at 320 CSS pixels and contain wide tables. No device timezone inference.
