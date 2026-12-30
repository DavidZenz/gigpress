---
phase: "32"
slug: publication-integrity-and-release-qualification
status: verified
threats_open: 0
asvs_level: 1
created: "2026-12-30"
---

# Phase 32 security verification

## Trust boundaries

| Boundary | Data and control |
| --- | --- |
| Disposable site and organizer | Only the owned CLI fixture controls the time and inserts unrelated controls. The organizer uploads the tour through the real import form. The publisher has a separate session. |
| Private administration and public requests | The anonymous context has no cookies. Its requests address the loopback installation. The private preview is a protected POST. |
| Local reader and retained report | The HTTP source is read-only. Thunderbird runs without external networking. Only the fixed fixture can supply its calendar. Displayed synthetic rows, versions, aggregate counts and build identities can be retained. |
| Test build and approved release | The clean checkout, authenticated release workflow and local rehearsal are distinct. A rehearsal generates no review bundle or approval fingerprint. |

## Threat register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-32-01 | Elevation of privilege | Organizer and publisher | High | Mitigate | [Role setup](../../../../tests/compat/browser-bootstrap.php) and [form submissions](../../../../tests/compat/publication-tour.cjs) verify absence of publishing actions, cross-session preview refusal and exact IDs at publisher review. | Closed |
| T-32-02 | Information disclosure | Public outputs and caches | High | Mitigate | [Anonymous comparisons](../../../../tests/compat/publication-origin.cjs) check both bodies and revalidation, private controls, individual downloads, a multi-page request across the cutoff and a fresh response at equality. Preview responses require private, no-store and noindex. | Closed |
| T-32-03 | Tampering | Subscribed readers | Medium | Mitigate | [Client sessions](../../../../tests/compat/calendar/clients.cjs) pin a single loopback URL and a profile per client and zone. [Independent replay](../../../../tests/compat/calendar/verify_publication.py) compares stages, displays, versions and installation. Evidence files use exclusive creation. | Closed |
| T-32-04 | Information disclosure | Outstanding reviews | High | Mitigate | [Upgrade checks](../../../../tests/compat/updates/browser.cjs) require two private one-use confirmations, 26 unchanged public records, empty downloads for both new drafts, original pages and eight additional calendar reads on each site. | Closed |
| T-32-05 | Tampering | Qualification evidence | High | Mitigate | [Validation](../../../../tools/release/matrix.py) binds both new jobs to the revision, runtime, ZIP and manifest. [Negative tests](../../../../tools/release/test_publication_proof.py) reject incomplete, duplicated, stale and mistyped evidence. | Closed |
| T-32-06 | Elevation of privilege | Release approval | High | Mitigate | [Rehearsal control flow](../../../../tools/release/candidate.py) exits before bundle generation. [Offline tests](../../../../tools/release/test_inputs.py) check that synthetic version files and rehearsal output never produce approval data. [Inspection](32-ZIP-ACCEPTANCE.md) found only the pair and compatibility report. | Closed |

## Accepted risks log

No accepted risks or waivers. A third-party cache can serve an older page and a reader can poll later. The [operator guide](../../../../tests/compat/README-publication-tour.md#diagnose-a-failure) distinguishes those delays from an incorrect fresh response.

## Security audit 2026-12-30

Reviewed the six plan threats at `5e010ca` against the code, installed checks and reader reports at the configured level 1. Six closed, zero open, zero transferred. No application routes, release permissions or deployment steps changed.
