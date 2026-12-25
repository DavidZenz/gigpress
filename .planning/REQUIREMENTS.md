# Requirements: GigPress 2.7.0

Defined 2026-12-24 · Public Show Listings and WordPress Integration

Site owners can manage show information and reliably publish it on their WordPress sites. Preserve WordPress 7.0+ and PHP 8.3+ support. The [research summary](research/SUMMARY.md) describes the evidence and implementation options that informed this milestone.

## v2.7.0 Requirements

### Multi-selection Show Listings

- [x] **PUB-03**: An author can combine multiple artists, tours and venues in `[gigpress_shows]` using the selection rules of the all-dates calendar and see each matching show once.
- [x] **PUB-04**: A visitor sees no unrelated dates if a supplied selection is invalid or unavailable. A valid selection with no matching shows has a clear empty result.
- [x] **PUB-05**: A visitor can use monthly and yearly menus whose choices and counts reflect the same eligible shows as the listing, including ongoing events.
- [x] **PUB-06**: Site owners can rely on existing valid shortcodes, ordering, grouping, limits and template overrides when adopting multi-selection listings.
- [x] **UPD-07**: An administrator can update a verified 2.6.0 installation on a single site or network and reuse saved CSV mappings and calendar presets alongside existing records and calendar identities.
- [x] **REL-10**: A maintainer gets Linux browser fixture results for relevant changes before starting release validation.

### Show Listing Builder

- [x] **BUILD-01**: An authorized user can search for artists, tours and venues by name and select several without losing earlier choices.
- [x] **BUILD-02**: An author can set upcoming, past, today or all dates, sorting, grouping, display limits and a date menu in the builder.
- [x] **BUILD-03**: An author can preview matching shows and counts, recognize stale or failed results and correct the selection before copying.
- [x] **BUILD-04**: An author can copy a `[gigpress_shows]` shortcode that reproduces the preview, including by manual selection when clipboard access is unavailable.
- [x] **BUILD-05**: An authorized user can save, reopen, change, rename and delete named listing presets independently of published pages.

### Native WordPress Block

- [x] **BLOCK-01**: An editor can insert the GigPress Shows block from a ZIP installation and configure its listing from the editor sidebar.
- [x] **BLOCK-02**: An editor can preview the selected shows and recover from an empty or unavailable selection before publishing.
- [x] **BLOCK-03**: An editor can save and reopen the block with its choices intact. Visitors see current show data after changes without a post edit.
- [x] **BLOCK-04**: A site owner can use blocks and classic shortcodes together with consistent server-rendered output and existing theme overrides.

### Visitor Experience and Accessibility

- [x] **VISIT-01**: A site owner can enable optional artist, tour, venue and date controls that let visitors narrow the published selection.
- [x] **VISIT-02**: A visitor can share or reload a filtered view and reset it to the publisher’s choices without changing another listing on the page.
- [x] **VISIT-03**: A visitor can read statuses, operate listing actions by keyboard and recover from no matches on desktop and narrow screens, including with JavaScript disabled.
- [x] **FEED-08**: A visitor can subscribe to the selected artists, tours and venues from a listing and understand which dates the calendar includes.
- [x] **REL-11**: A maintainer can verify the integrated 2.7.0 rehearsal against the full compatibility suite before requesting publication approval.

## Future Requirements

- **ICAL-02** — The [Phase 20 client check](phases/20-visitor-experience-and-accessibility/20-ZIP-ACCEPTANCE.md#subscription-refresh-in-a-calendar-client) confirmed explicit refresh in khal with vdirsyncer. Broader client certification remains optional. Apps determine refresh timing.
- **FUTURE-01** — Ticket sales, bookings, RSVPs, reminders and external synchronization need separate product decisions.

## Out of Scope

| Boundary | Reason |
| --- | --- |
| Replacing shortcodes or automatically rewriting existing posts and theme templates | The native block adds a publishing option. Existing sites must keep working. |
| Changing the existing subscription routes, event identities or history policy | The listing can link to the current all-dates selection. Existing subscribers retain their settings. |
| Changing records through visitor controls or automatically merging CSV conflicts | This milestone concerns public display. Existing import review remains explicit. |
| Unattended publication or new minimum runtime versions | Keep the supported WordPress and PHP versions and the [reviewed release process](../docs/releasing.md). |

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| PUB-03 | Phase 17 | Complete |
| PUB-04 | Phase 17 | Complete |
| PUB-05 | Phase 17 | Complete |
| PUB-06 | Phase 17 | Complete |
| UPD-07 | Phase 17 | Complete |
| REL-10 | Phase 17 | Complete |
| BUILD-01 | Phase 18 | Complete |
| BUILD-02 | Phase 18 | Complete |
| BUILD-03 | Phase 18 | Complete |
| BUILD-04 | Phase 18 | Complete |
| BUILD-05 | Phase 18 | Complete |
| BLOCK-01 | Phase 19 | Complete |
| BLOCK-02 | Phase 19 | Complete |
| BLOCK-03 | Phase 19 | Complete |
| BLOCK-04 | Phase 19 | Complete |
| VISIT-01 | Phase 20 | Complete |
| VISIT-02 | Phase 20 | Complete |
| VISIT-03 | Phase 20 | Complete |
| FEED-08 | Phase 20 | Complete |
| REL-11 | Phase 20 | Complete |

All 20 requirements are mapped once each and verified across four phases. The milestone audit is next.
