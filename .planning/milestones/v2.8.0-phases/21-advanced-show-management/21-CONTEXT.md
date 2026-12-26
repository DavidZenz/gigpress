# Phase 21 · Advanced Show Management

Approved December 26, 2026.

<domain>
Give administrators a reliable way to find and select exactly the shows they need. Cover FIND-01 through FIND-04, SEL-01 and SEL-02 in the existing Shows screen. Preserve individual actions, reviewed Trash, 2.7.1 Undo and the current permission boundary.
</domain>

<decisions>
## Implementation Decisions

- **D-01:** Match literal text in artist name, venue name, city and tour name. Recognize an exact show number such as `#123`. Keep notes out of the default search.
- **D-02:** Accept either date bound or both. Include a multi-day show when its inclusive dates overlap the range. Combine existing All, Upcoming and Past scopes with any subset of active, sold-out and cancelled statuses. Exclude Trash.
- **D-03:** Use the Listing Builder's searchable checkboxes, with up to 25 choices per artist, tour and venue group. Match any within each group and require every populated group. Keep unavailable choices correctable and never widen an invalid selection.
- **D-04:** Preserve checked shows across paging, page-size changes and sorting. “Select this page” applies only to visible rows. Provide the exact count, review and clear actions. Warn before a new filter or scope clears selected rows and let the administrator cancel. Support keyboard use and normal form submissions without JavaScript.
</decisions>

<canonical_refs>
[Baseline](21-BASELINE.md) · [Requirements](../../v2.8.0-REQUIREMENTS.md#advanced-show-management) · [Roadmap](../../v2.8.0-ROADMAP.md#phase-21-advanced-show-management) · [Integration notes](../../v2.8.0-research/ARCHITECTURE.md) · [Test cases](../../v2.8.0-research/PITFALLS.md)
</canonical_refs>

<code_context>
Build on the Shows renderer and list helpers, the Listing Builder's name filters, the shared calendar selection parser, CSV page validation and the existing administration tests. The baseline reproduces a 25-row fallback for a 24-row selection on both supported WordPress lines.
</code_context>

<specifics>
Keep a selected show distinct from a search match. Row commands act on their row. A filtered page must never imply that every matching show has been checked.
</specifics>

<deferred>
Phase 22 introduces bulk field changes and their Undo. Date generation, moving performances and integrated upgrade qualification remain in Phases 23–24. Keep the published version at 2.7.1.
</deferred>
