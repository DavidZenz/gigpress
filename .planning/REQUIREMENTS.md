# Requirements: GigPress

**Milestone** — v2.5.0 Calendar Subscriptions, Updates and Releases

Defined December 21, 2026 against [GigPress 2.4.5](../docs/audits/2.4.5-validation.json). Site owners can manage show information and reliably publish it on their WordPress sites.

## v2.5.0 Requirements

### Filtered All-Dates Subscriptions

- [x] **ICAL-01**: Subscribers can follow the past, ongoing and future shows of a selected artist, tour or venue. A rejected selection never returns the full catalog.
- [x] **ICAL-03**: Subscribers get up to the configured number of most recently ended matching shows and all matching ongoing and future shows. Blank or zero keeps the full matching history.
- [x] **ICAL-04**: Subscribers retain event IDs across edits, cancellations and reinstatement. Sold-out shows remain present, cancellations keep their details and deleted shows are excluded.
- [x] **ICAL-05**: Existing subscribers and site owners keep the behavior of current feed URLs, event ID formats, discovery settings, limits, shortcodes and theme overrides.
- [x] **ICAL-06**: Site owners can place a filtered subscription link in WordPress content with a shortcode and optional link text. The link opens the requested calendar.

### Calendar Subscription Management

- [x] **FEED-01**: Administrators can distinguish upcoming and all-dates subscriptions and generate a public URL for their chosen artist, tour or venue without changing saved settings.
- [x] **FEED-02**: Administrators can preview the number of events the selected URL will return, including zero and the applicable history or upcoming limit.
- [x] **FEED-03**: Administrators can copy the generated URL by keyboard or pointer, receive accessible feedback and select the URL manually if clipboard access fails.
- [x] **FEED-04**: Administrators can generate, select and copy an all-dates shortcode that opens the same subscription as the URL. Upcoming shows offers only a URL.

### GitHub Updates in WordPress

- [x] **UPD-01**: Administrators see a WordPress plugin update notice for an eligible newer stable GigPress release from DavidZenz/gigpress. Versions already installed, older versions, drafts and prereleases do not trigger it.
- [x] **UPD-02**: Authorized administrators can install the published GigPress ZIP from the WordPress Plugins screen using the normal update action.
- [x] **UPD-03**: An update stops before replacement when the repository, release, ZIP identity, version or checksum cannot be verified. The administrator receives a useful error and can retry.
- [x] **UPD-04**: Updating preserves plugin activation, settings, show records, relationships, pending CSV reviews and existing subscription identities.
- [x] **UPD-05**: Site owners can follow documented steps for the first manual ZIP upgrade from 2.4.5 and for recovery when the update service is unavailable.

### Release Automation and Compatibility Testing

- [x] **REL-01**: Maintainers can run the complete compatibility matrix for a specific commit and see the expected jobs, resolved runtime versions, failures and missing results.
- [x] **REL-02**: Maintainers can reproduce the installation ZIP from the same commit and verify its contents, manifest and SHA-256 checksum.
- [x] **REL-03**: Maintainers can verify the candidate ZIP through a WordPress upgrade from the previous release, including a check that saved data and calendars survive.
- [x] **REL-04**: Maintainers can review generated release notes, compatibility results, upgrade evidence and the exact ZIP checksum before approving publication.
- [x] **REL-05**: Only an approved candidate with passing checks can be published by automation. The release tag must identify the tested commit and the downloaded installation ZIP must match the approved package.

## Future Requirements

The [previous requirements](milestones/v1.0-REQUIREMENTS.md#v2-requirements) assigned ICAL-01 to filtered feeds. It moves into this milestone. ICAL-02 keeps its original meaning.

- **ICAL-02** — Record client-specific behavior if needed. Refresh schedules and display guarantees remain outside GigPress control.
- **FUTURE-01** — Ticket sales, bookings, RSVPs, reminders and external synchronization need separate product decisions.
- **FUTURE-02** — Third-party CSV mapping and reusable import profiles remain candidates for a later milestone.

## Out of Scope

| Boundary | Reason |
| --- | --- |
| Redirecting existing subscribers or automatically changing their identity format | Existing calendars must remain stable through the update. |
| Changing the legacy feed limit or injecting links into theme templates | Current subscriptions and site-owned presentation must remain compatible. |
| Unattended release publication or changing a site's automatic-update preferences | The agreed flows keep publication under maintainer approval and let administrators initiate updates. |

## Traceability

| Requirement | Phase | Status |
| --- | --- | --- |
| ICAL-01 | Phase 9 | Complete |
| ICAL-03 | Phase 9 | Complete |
| ICAL-04 | Phase 9 | Complete |
| ICAL-05 | Phase 9 | Complete |
| ICAL-06 | Phase 9 | Complete |
| FEED-01 | Phase 10 | Complete |
| FEED-02 | Phase 10 | Complete |
| FEED-03 | Phase 10 | Complete |
| FEED-04 | Phase 10 | Complete |
| UPD-01 | Phase 11 | Complete |
| UPD-02 | Phase 11 | Complete |
| UPD-03 | Phase 11 | Complete |
| UPD-04 | Phase 11 | Complete |
| UPD-05 | Phase 11 | Complete |
| REL-01 | Phase 12 | Complete |
| REL-02 | Phase 12 | Complete |
| REL-03 | Phase 12 | Complete |
| REL-04 | Phase 12 | Complete |
| REL-05 | Phase 12 | Complete |

All 19 requirements map to one phase each. Verification must cover the selected behavior before a requirement can be marked complete.
