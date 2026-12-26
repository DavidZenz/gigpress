# Phase 22 · Bulk Editing

Approved December 26, 2026.

<domain>
Apply a reviewed set of field changes to the exact performances checked in Phase 21. Preserve unrelated fields, site defaults and the existing status-aware Trash workflow. Cover BULK-01 through BULK-05.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Offer status, existing tour, existing venue, price, ticket URL and ticket phone. Default each to Keep unchanged. Permit explicit Set and Clear where appropriate. A venue stays required.
- **D-02:** Open Edit selected shows from Shows. Compare current and proposed values per performance and highlight differences. Require explicit confirmation within 15 minutes. Cancel returns to the same selection and filters. Keep keyboard and no-script operation.
- **D-03:** Apply valid changes. Skip shows changed since review. Report changed, unchanged, conflicting and failed rows individually. Allow a new review and retry of failures without repeating successful work.
- **D-04:** Keep a private 24-hour history for each bulk operation, separate from Trash Undo. Restore each verified show’s original values once. Skip shows edited subsequently.
</decisions>

<canonical_refs>
[Requirements](../../v2.8.0-REQUIREMENTS.md#bulk-editing) · [Roadmap](../../v2.8.0-ROADMAP.md#phase-22-bulk-editing) · [Handoff](22-HANDOFF.md) · [Prior decisions](../21-advanced-show-management/21-CONTEXT.md) · [Workflow research](../../v2.8.0-research/ARCHITECTURE.md) · [Pitfalls](../../v2.8.0-research/PITFALLS.md)

- [admin/handlers.php](../../../../admin/handlers.php)
- [admin/shows.php](../../../../admin/shows.php)
- [admin/show-selection.php](../../../../admin/show-selection.php)
- [admin/show-list.php](../../../../admin/show-list.php)
- [admin/new.php](../../../../admin/new.php)
- [admin/permanent-delete.php](../../../../admin/permanent-delete.php)
- [admin/db.php](../../../../admin/db.php)
- [lib/mutation-lock.php](../../../../lib/mutation-lock.php)
- [lib/calendar-state.php](../../../../lib/calendar-state.php)
- [tests/compat/administration-list.php](../../../../tests/compat/administration-list.php)
- [tests/compat/show-management.php](../../../../tests/compat/show-management.php)
- [tests/compat/hardening-uninstall.php](../../../../tests/compat/hardening-uninstall.php)
</canonical_refs>

<code_context>
Use the server-verified selection and the Shows screen's native forms. The single-show editor establishes which values are required. The Trash review and deletion flow provide models for explicit confirmation, stale record checks and permission checks. The site data lock and calendar identity checks apply to writes. Uninstall must clean up owned data.
</code_context>

<specifics>
An empty input alone never clears data. A retry or Undo can affect only its own reviewed rows. A show that leaves the active filter after a change still needs a result and a way to undo it.
</specifics>

<deferred>
Phase 23 creates dates. Phase 24 moves performances and verifies the integrated upgrade. No publication or supported runtime change in this phase.
</deferred>
