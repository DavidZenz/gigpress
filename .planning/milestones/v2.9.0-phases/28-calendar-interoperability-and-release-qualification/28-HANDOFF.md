# Phase 28 handoff · v2.9.0 milestone audit

The four Phase 28 criteria passed on the 2.9.0 rehearsal built from `2095b8e3c867ed2a54b7d909d0e47235fbd9ecdb`. All 22 requirements have phase evidence. The next step is a separate milestone audit. The repository still declares 2.8.0 as the published version.

## Audit inputs

| Requirement | Evidence |
| --- | --- |
| TOUR-01 | [Entry, publication, changes and transfer](28-02-SUMMARY.md) and the [observed revision history](28-CLIENTS.md#revisions-per-profile) |
| ICAL-02 | [khal and Thunderbird results](28-CLIENTS.md), [checked JSON](28-CLIENTS.json) and [earlier subscription histories](28-MEASUREMENTS.json) |
| UPD-09 | [Upgrade coverage](28-ZIP-ACCEPTANCE.md#upgrade-and-tour) on WordPress 7.0.9 and 7.1.5 in both installation modes |
| REL-13 | [129 passing jobs](28-RESULTS.json), the [exact manifest](28-MANIFEST.json), [digests](28-ZIP-ACCEPTANCE.md#build-and-installation) and [reproduction guide](../../../../tests/compat/README-calendar-acceptance.md) |

Use the [task map](28-VALIDATION.md), [implementation review](28-REVIEW.md) and [five security controls](28-SECURITY.md) alongside the feature evidence. The [foundation](../25-timezone-foundations/25-VERIFICATION.md), [tour management](../26-international-tour-management/26-VERIFICATION.md) and [public output](../27-public-listings-and-calendar-accuracy/27-VERIFICATION.md) records were refreshed using the same installed builds and [twelve PHP sweeps](28-TRANSITIONS.json).

## Release boundary

The synthetic rehearsal ZIP is private test output. The verified build pair agrees with the previous phase. No release bundle, tag, dispatch or approval was created. Keep the two existing WordPress 7.0 core deprecations under PHP 8.6 visible. The client observations cover explicit refresh in two zones.

After milestone audit and a publication decision, follow the [release procedure](../../../../docs/releasing.md). Set the real version and changelog, run the release contracts and use the workflow for a new build on the intended published commit. An earlier rehearsal supplies no deployment authorization.
