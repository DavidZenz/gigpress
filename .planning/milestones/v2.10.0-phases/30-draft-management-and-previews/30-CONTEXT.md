# Phase 30 · Draft Management and Previews

Approved December 29, 2026.

<domain>
Organizers prepare, find, copy and privately preview draft shows across pages. Publishers release only reviewed dates. Native and mapped CSV imports preserve the chosen intent. Cover FIND-05, DRAFT-06, DRAFT-07, BULK-08, CSV-15 and CSV-16.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Add All, Drafts and Published to Shows, independently of status, search and dates, preserving selection across pages. Replace Copy with Copy as draft. Keep performance details and local time including the timezone. Open an unsaved entry. Its first save must create a private show with its own identity and no linked or automatic article, inherited subscription identity or announcement.
- **D-02:** Preview selected drafts in the public listing layout. Mark the result Private preview. Restrict it to the authorized login and site, prevent shared caching and omit feeds, calendar actions and discoverable structured data. Leave every public query unchanged.
- **D-03:** Publishers review the count, exact dates, artists, venues, local times, timezones and exclusions. Consume a 15-minute review once. Recheck access and snapshots under the mutation lock. Record outcomes privately for 24 hours. Retry failed writes only after a fresh review. Skip changed, missing and already published dates. No Undo.
- **D-04:** Default native and mapped CSV to Import as drafts. Allow only publishers to choose Publish immediately. Bind that choice across review, correction and retry. Keep saved mappings independent of permission and intent. Preserve both 23- and 24-column public exports and report the number of drafts excluded.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.10.0-REQUIREMENTS.md#draft-management-and-previews), [roadmap](../../v2.10.0-ROADMAP.md#phase-30-draft-management-and-previews), [prior handoff](../29-publication-controls/29-HANDOFF.md) and [milestone research](../../../research/ARCHITECTURE.md).
- [List](../../../../admin/show-list.php), [selection](../../../../admin/show-selection.php), [entry](../../../../admin/new.php), [reviews](../../../../admin/bulk-store.php) and [writes](../../../../admin/bulk-apply.php).
- [CSV review](../../../../admin/csv-preview.php), [export](../../../../admin/csv-export.php), [listing preview](../../../../lib/listing-preview.php), [block](../../../../lib/shows-block.php) and [public shows](../../../../output/gigpress_shows.php).
- [Bulk browser checks](../../../../tests/compat/bulk-editing.cjs) and [CSV browser checks](../../../../tests/compat/selection-csv.cjs).
</canonical_refs>

<code_context>
## Existing Code Insights

Reuse the site management setting, publisher check, private selection, entry tickets, staged entities, verified transactions, reports and CSV mapping pipeline. Keep show_publication separate from show_status and WordPress articles. Preserve legacy site times and named zones, stable calendars and Trash rules.
</code_context>

<specifics>
## Specific Ideas

A contributor prepares a tour spanning multiple pages, previews the selected drafts privately and checks the public page as a visitor. A publisher reviews the dates. A concurrent change is excluded. A failed write gets a new review limited to the failed rows. Keyboard and server-rendered workflows must remain usable with scripting disabled.
</specifics>

<deferred>
## Deferred Ideas

Scheduled announcements belong to Phase 31. Release qualification belongs to Phase 32. No public preview URL, automatic article publication, new CSV columns or change to the plugin version.
</deferred>
