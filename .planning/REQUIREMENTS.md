# Requirements: GigPress 2.6.0

Defined 2026-12-23 · Flexible Imports and Calendar Management

Site owners can manage show information and reliably publish it on their WordPress sites. Preserve WordPress 7.0+ and PHP 8.3+ support, existing records, theme overrides, calendar links and the manual ZIP fallback. The [research summary](research/SUMMARY.md) separates recommendations from agreed scope.

## v2.6.0 Requirements

### Release Workflow Improvements

- [x] **REL-06**: A maintainer can set the previous release and prepare a new candidate using one reusable release configuration without editing individual checks.
- [x] **REL-07**: Automated checks report inconsistent versions, asset metadata, baselines or upgrade evidence before a candidate can reach approval.
- [x] **REL-08**: Readers can reach the current stable installation ZIP from the primary README download link while older upgrade instructions remain accurate.
- [x] **REL-09**: A maintainer can use documented GitHub CLI steps to inspect the specific pending run, approve it explicitly and confirm publication of the reviewed artifacts.
- [x] **UPD-06**: An administrator can use WordPress to update the published 2.5.0 installation to the exact candidate ZIP on single-site and network-active installations without losing site data or calendar identities.

### Flexible CSV Imports

- [x] **CSV-03**: An importer can choose a supported common delimiter and inspect parsed headers and sample cells before mapping.
- [x] **CSV-04**: An importer can match source columns to GigPress fields in any order and explicitly ignore unused columns.
- [x] **CSV-05**: An importer can select a date format and see ambiguous or invalid values flagged before import.
- [x] **CSV-06**: An importer can review normalized values and row-specific problems before confirming a mapped file through the existing validation and import process.
- [x] **CSV-07**: Site owners can still import and export the original 23-column format without remapping or losing literal values and supported associations.

### Import Profiles and Conflict Management

- [x] **CSV-08**: An authorized user can save, reuse, rename and delete a named mapping profile without storing the uploaded shows in it.
- [x] **CSV-09**: An importer sees a warning and can repair a mapping if a new file does not match the saved profile.
- [x] **CSV-10**: An importer can distinguish existing shows, within-file duplicates, conflicting details and rejected rows by source row, with instructions for correction.
- [x] **CSV-11**: An importer can confirm a chosen subset of ready rows with a final eligibility check and no change to unselected or existing shows.
- [x] **CSV-12**: An importer can download a report of problem rows and use it to correct and retry the source file.

### Advanced Calendar Subscriptions

- [x] **ICAL-07**: Subscribers can follow an all-dates selection containing multiple artists, tours or venues, including combined filters, without repeated events.
- [x] **ICAL-08**: Existing subscription links and calendar identities survive the change, with history caps, ongoing shows and cancellation handling preserved.
- [x] **FEED-05**: An administrator can save, reopen, edit and remove named selection presets with clear behavior for links already shared.
- [x] **FEED-06**: An administrator can preview the matching selection and see counts consistent with the anonymous calendar download.
- [x] **FEED-07**: An administrator can copy a public URL and shortcode for the same selection, with a manual copy fallback.

## Future Requirements

The [previous register](milestones/v2.5.0-REQUIREMENTS.md#future-requirements) deferred third-party CSV mapping and reusable profiles as FUTURE-02. CSV-03 through CSV-12 now cover that work. ICAL-02 remains reserved.

- **ICAL-02** — Record additional calendar-client behavior if needed. Refresh schedules remain client controlled.
- **FUTURE-01** — Ticket sales, bookings, RSVPs, reminders and external synchronization need separate product decisions.

## Out of Scope

| Boundary | Reason |
| --- | --- |
| Unattended publication or changed WordPress update preferences | The maintainer approves each release and site owners control updates. |
| Automatic overwrites or merging conflicting shows | Review and selective import must preserve existing records. |
| XLSX editing or direct connection to external booking services | The agreed interchange format is CSV. |
| Redirecting subscriptions or replacing event identities | Existing subscribers must retain working links and stable IDs. |

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| REL-06 | Phase 13 | Complete |
| REL-07 | Phase 13 | Complete |
| REL-08 | Phase 13 | Complete |
| REL-09 | Phase 13 | Complete |
| UPD-06 | Phase 13 | Complete |
| CSV-03 | Phase 14 | Complete |
| CSV-04 | Phase 14 | Complete |
| CSV-05 | Phase 14 | Complete |
| CSV-06 | Phase 14 | Complete |
| CSV-07 | Phase 14 | Complete |
| CSV-08 | Phase 15 | Complete |
| CSV-09 | Phase 15 | Complete |
| CSV-10 | Phase 15 | Complete |
| CSV-11 | Phase 15 | Complete |
| CSV-12 | Phase 15 | Complete |
| ICAL-07 | Phase 16 | Complete |
| ICAL-08 | Phase 16 | Complete |
| FEED-05 | Phase 16 | Complete |
| FEED-06 | Phase 16 | Complete |
| FEED-07 | Phase 16 | Complete |

20 requirements mapped once each across four phases. None unmapped.
