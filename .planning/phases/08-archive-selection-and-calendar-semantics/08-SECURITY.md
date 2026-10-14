---
phase: "08"
slug: "archive-selection-and-calendar-semantics"
status: verified
threats_open: 0
asvs_level: 1
created: "2026-10-14"
---

# Phase 08 — Security

> Per-phase security contract: threat register, accepted risks, and audit trail.

## Trust Boundaries

| Boundary | Description | Data Crossing |
|-----------|-------------|---------------|
| Authenticated Settings API form → cap sanitizer | Administrator input controls historical membership policy and is persisted. | `ical_all_past_limit` |
| Stored show/status data → public iCalendar VEVENT | Event text, schedule, status, and URLs are serialized for anonymous calendar clients. | Show content and status |
| Stored cap option → SQL membership selector | Persisted settings choose unlimited or ranked historical membership. | Validated integer cap |
| Selector → WordPress database | Membership, rank, and cursor values select joined show rows. | Prepared SQL scalars |
| Database pages → public calendar stream | Bounded result pages compose one public calendar. | Selected event rows |
| WordPress host and show ID → VEVENT UID | Stable public identity is constructed from the canonical host and immutable numeric ID. | Public host and show ID |

## Threat Register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
|-----------|----------|-----------|----------|-------------|------------|--------|
| T-08-01 | Tampering | `ical_all_past_limit` Settings API input | high | mitigate | Allowlisted scalar validation accepts blank or bounded unsigned integers and preserves prior settings on invalid input; the settings contract passes. | closed |
| T-08-02 | Tampering | Feeds cap control HTML | medium | mitigate | Uses the established escaped control renderer and accessible label/help output; settings DOM assertions pass. | closed |
| T-08-03 | Denial of Service | Oversized stored cap | medium | mitigate | Values beyond `PHP_INT_MAX` are rejected; the selector consumes the sanitized stored integer. | closed |
| T-08-04 | Repudiation | Rejected cap save | low | accept | The WordPress settings-error channel gives immediate owner feedback; durable audit logging is outside this local option form's risk profile. | closed — accepted below threshold |
| T-08-05 | Tampering | Public VEVENT properties | high | mitigate | Show-derived properties use `gigpress_ical_property()` and hostile/edited values pass the independent parser contract. | closed |
| T-08-06 | Information Disclosure | All-dates UID | medium | mitigate | UID exposes only the public canonical host and numeric show ID, omitting administrator email and editable show data; identity tests pass. | closed |
| T-08-07 | Tampering | Cancellation representation | medium | mitigate | Only exact stored `cancelled` state emits the controlled `STATUS:CANCELLED` value; ordinary event properties and `METHOD:PUBLISH` remain intact. | closed |
| T-08-08 | Spoofing | Route-specific renderer behavior | medium | mitigate | Stable UID and cancellation semantics require an explicit all-dates renderer flag; legacy route contracts pass unchanged. | closed |
| T-08-09 | Tampering | Cap ranking and keyset cursor | high | mitigate | The selector uses the sanitized cap and prepared cursor values; bounded membership and ordering contracts pass, and source review found no issue. | closed |
| T-08-10 | Denial of Service | Large all-dates retrieval | high | mitigate | Fixed 100-row pages traversed 5,783 eligible rows within the 128M PHP memory limit and recorded timeout bounds; benchmark verdict is acceptable. | closed |
| T-08-11 | Tampering | Page-boundary membership and chronology | medium | mitigate | All four ordered fields define both ordering and continuation; tied multi-page assertions confirm exact-once ordered results. | closed |
| T-08-12 | Information Disclosure | Deleted show eligibility | medium | mitigate | Deleted rows are excluded before past ranking and final-page eligibility; high-rank deleted fixture assertions pass. | closed |
| T-08-13 | Repudiation | Query and index decision | low | accept | The query shapes, EXPLAIN records, fixture distribution, timings, resource bounds, and no-index rationale are persisted in the phase evidence. | closed — accepted below threshold |
| T-08-SC | Tampering | npm/pip/cargo installs | high | mitigate | Phase 08 adds no package dependencies and performed no npm, pip, or cargo installation. | closed |

*Status: closed · accepted below the `high` blocking threshold*
*Severity: critical > high > medium > low — only open threats at or above `workflow.security_block_on` count toward `threats_open`.*
*Disposition: mitigate (implementation required) · accept (documented risk) · transfer (third-party).* 

## Accepted Risks Log

| Risk ID | Threat Ref | Rationale | Accepted By | Date |
|---------|------------|-----------|-------------|------|
| AR-08-01 | T-08-04 | The existing Settings API error channel gives immediate feedback; an additional durable audit log is not warranted for this local option form. | Phase 08 plan decision | 2026-10-14 |
| AR-08-02 | T-08-13 | The benchmark and index choice are recorded in machine-readable and human-readable artifacts; no stronger audit channel is warranted for read-only feed selection. | Phase 08 plan decision | 2026-10-14 |

## Security Audit Trail

| Audit Date | Threats Total | Closed | Open | Run By |
|------------|---------------|--------|------|--------|
| 2026-10-14 | 14 | 14 | 0 | Codex, ASVS L1 plan-backed verification |

## Sign-Off

- [x] All threats have a disposition (mitigate / accept / transfer)
- [x] Accepted risks documented in Accepted Risks Log
- [x] `threats_open: 0` confirmed
- [x] `status: verified` set in frontmatter

**Approval:** verified 2026-10-14
