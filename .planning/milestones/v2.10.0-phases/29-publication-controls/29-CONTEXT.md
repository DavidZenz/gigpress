# Phase 29 · Publication Controls

Approved December 29, 2026.

<domain>
Give shows their own publication state, independent of performance status, local time and articles. Protect every public query and mutation, preserve 2.9.0 data and cover DRAFT-01 through DRAFT-05, PUB-11 and UPD-10.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Default new shows to **Save draft**. Give publishers a distinct **Publish now** action. Use **Update public show** for live edits. Existing shows keep their original eligibility.
- **D-02:** Allow the configured GigPress management capability to access the shared workspace. Require both management access and `publish_posts` for public changes, including imports, restoration, retries, Undo and shared edits affecting public shows. Explain the change to contributors and administrators.
- **D-03:** Retain published visibility through edits, selling out and cancellation. Removal uses Trash. Authorized Undo restores the previous visibility, performance status and identity. A published show cannot return to draft.
- **D-04:** A new article requested while saving a private show is a WordPress draft. Publishing the show leaves that article and all existing articles untouched. Keep the permitted timing options when explicitly creating a new article alongside a public show.
</decisions>

<canonical_refs>
## Canonical References

- [Requirements](../../v2.10.0-REQUIREMENTS.md#publication-controls), [roadmap](../../v2.10.0-ROADMAP.md#phase-29-publication-controls), [installed observations](29-BASELINE.md) and [milestone research](../../../research/ARCHITECTURE.md).
- [Bootstrap](../../../../admin/db.php), [entry](../../../../admin/new.php), [handlers](../../../../admin/handlers.php), [settings](../../../../admin/settings.php) and [show selection](../../../../lib/listing-selection.php).
- [Listings](../../../../output/gigpress_shows.php), [sidebar](../../../../output/gigpress_sidebar.php), [related shows](../../../../output/gigpress_related.php), [RSS](../../../../output/feed.php) and [calendar](../../../../output/ical.php).
- [WordPress entry checks](../../../../tests/compat/administration-entry.php) and [feed tests](../../../../tests/compat/public-feeds.php).
</canonical_refs>

<code_context>
## Existing Code Insights

The current show reader excludes deleted rows. The linked post has its own lifecycle. Reuse the upgrade journal, management setting, mutation lock, verified writes, per-show calendar state and existing templates. Apply visibility before counting and limiting rows. Preserve the 23- and 24-column CSV contracts, native WordPress block, legacy URLs, shared site-time behavior and named timezones.
</code_context>

<specifics>
## Specific Ideas

A contributor on a default site can prepare a sold-out date. A publisher can release the same show ID without publishing the article. Its later cancellation reaches subscribers through the same URL. Undo after Trash restores that cancellation. An equally detailed draft must leave the entire public response unchanged.
</specifics>

<deferred>
## Deferred Ideas

Phase 30 adds draft filters, private previews, draft copying workflows, reviewed bulk publication and draft import options. Phase 31 adds common announcement times. Phase 32 qualifies the milestone and package. Guard existing alternate write paths in Phase 29.
</deferred>
