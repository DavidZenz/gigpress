---
phase: "28"
slug: calendar-interoperability-and-release-qualification
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-28"
---

# Phase 28 control verification

The level 1 review traced the five controls from the plans to the test harness and the release validator. High severity findings block completion. No existing release permission or deployment setting changed.

## Trust boundaries

- [WordPress and its database](../../../../tests/compat/updates/compose.yaml) run in disposable projects. The browser uses a generated test administrator and a separate anonymous visitor. Feed checks use the local fixture. WordPress reads verified installation archives from a read-only mount and uses the existing controlled update responses.
- [The transfer](../../../../tests/compat/updates/transfer.cjs) crosses installations as a CSV. A separate local record binds the observation to the source version, runtime and two artifact digests. The receiving browser checks the expected destination and record values. Only synthetic data enters either site.
- The [local reader](../../../../tests/compat/calendar/reader.py) uses a read-only HTTP source with a new profile and an explicit per-zone configuration. The [desktop](../../../../tests/compat/calendar/thunderbird.py) starts in a separate container with no external network, no host profile and a virtual display. The guest cannot supply an arbitrary URL. A guest request reads only the known loopback feed in the anonymous browser.
- The [rehearsal](../../../../tools/release/candidate.py) runs on a detached, clean source revision. It uses temporary version metadata and exits before publication bundle creation. The [local verifier](../../../../tests/compat/calendar/verify.py) reads completed reports and has no publishing action.

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| [T-28-01](28-01-PLAN.md) | Tampering | Upgrade subscriptions | High | Mitigate | [Route verification](../../../../tests/compat/updates/subscriptions.cjs) matches every original event and compares the entire feed again. Omitted, duplicate, swapped and incorrectly revised fixture events were rejected. The older failure messages were corrected in `49ca15b` to keep raw UIDs out of diagnostics. | Closed |
| [T-28-02](28-02-PLAN.md) | Tampering | Source and receiving sites | High | Mitigate | The [journey](../../../../tests/compat/updates/journey.cjs) checks saved show IDs, relationships, clocks, revisions, listings and the unselected events. The source recognizes all twelve duplicate rows. The receiver starts without the test artist's shows, imports twelve, checks an aggregate digest of the 26 pre-existing shows’ calendar identities, revisions and boundaries, and re-exports all fields. | Closed |
| [T-28-03](28-03-PLAN.md) | Information disclosure | Calendar profiles | High | Mitigate | The [controller](../../../../tests/compat/calendar/clients.cjs) requires an owned private output directory, an exact image ID and an artist-filtered loopback URL. The desktop runs as an unprivileged user with Linux capabilities dropped and a read-only helper mount. Invalid host, parameter, zone, image and permission cases were rejected. Profile disposal runs on completion and failed checks. | Closed |
| [T-28-04](28-04-PLAN.md) | Tampering | Evidence validation | High | Mitigate | [Release tests](../../../../tools/release/test_release.py) and [reader tests](../../../../tools/release/test_calendar_proof.py) cover missing observations, wrong types, duplicates, incorrect versions, changed counts, a different CSV, altered displays and digest mismatches. The corrected replay rejects all six inconsistent upgrade fixtures. | Closed |
| [T-28-05](28-05-PLAN.md) | Information disclosure | Rehearsal records | High | Mitigate | Both package builds and the separate control pair agree byte for byte. The [validator](../../../../tools/release/matrix.py) binds every job to a source revision, checks installed digests and rejects incomplete reports. The client verifier reconstructs each expected observation and rejects unrecognized fields. The [retention instructions](../../../../tests/compat/README-calendar-acceptance.md) exclude calendar bodies, temporary URLs, identifiers and profiles. | Closed |

## Accepted risks

None for the five planned controls. These checks cover owned test sites and isolated test profiles. They do not measure third-party polling policy, live server configuration or the security of an external calendar service.

## Security audit trail

| Audit date | Total | Closed | Open |
| --- | ---: | ---: | ---: |
| 2026-12-28 | 5 | 5 | 0 |
