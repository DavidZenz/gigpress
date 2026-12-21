---
phase: "07"
slug: "all-dates-subscription-contract"
status: verified
threats_open: 0
asvs_level: 1
created: "2026-10-14"
---

# Phase 07 — Security

> Per-phase security contract: threat register, accepted risks, and audit trail.

---

## Trust Boundaries

| Boundary | Description | Data Crossing |
|----------|-------------|---------------|
| Stored show data → public iCalendar feed | Persisted event fields are serialized for anonymous calendar clients. | Show text, dates, event URLs, and location fields |
| Stored settings → WordPress admin and public metadata | The title override and derived feed URL are rendered into HTML attributes and form controls. | Calendar title and canonical URL |
| Shortcode attributes → public HTML | Owner-authored shortcode text is rendered as link text. | Visible label text |
| Admin user → settings update | The title override is submitted through WordPress Settings API controls. | Authorized settings mutation |

---

## Threat Register

| Threat ID | Category | Component | Severity | Disposition | Mitigation | Status |
|-----------|----------|-----------|----------|-------------|------------|--------|
| T-07-01 | Tampering | Calendar title and event properties in `output/ical.php` | high | mitigate | Reuses the typed `gigpress_ical_property()` encoder; the hostile-value public feed contract passed 21 assertions. | closed |
| T-07-02 | Tampering | All-dates SQL membership | medium | mitigate | Uses a fixed query without selector input, excludes deleted rows, and has deterministic membership/order integration checks. | closed |
| T-07-03 | Denial of Service | Initial unbounded all-dates selection | medium | accept | The query is read-only; bounded history and performance measurement are assigned to Phase 08. | closed — accepted below threshold |
| T-07-04 | Information Disclosure | Anonymous historical show feed | low | accept | Publishing historical events is the approved CAL-01 contract; deleted rows are excluded and only existing event fields are exposed. | closed — accepted below threshold |
| T-07-05 | Tampering | `ical_all_title` settings input | high | mitigate | Uses the registered Settings API sanitizer; lifecycle, invalid-input, and persistence checks passed in the 225-assertion settings contract. | closed |
| T-07-06 | Elevation of Privilege | All-dates title mutation | high | mitigate | Reuses the existing `options.php` capability and nonce boundary; no custom write endpoint was added. | closed |
| T-07-07 | Tampering | Admin title/URL/status HTML sinks | high | mitigate | Escapes values at final HTML sinks; hostile values are asserted through DOM parsing in the settings contract. | closed |
| T-07-08 | Spoofing | Copy button and clipboard fallback | medium | mitigate | Copies only the canonical readonly field after a user gesture; rejection retains selection and reports manual fallback. User confirmed the rejection fallback; successful keyboard activation was also observed. | closed |
| T-07-09 | Tampering | All-dates discovery metadata | high | mitigate | Derives the canonical URL server-side, escapes title/URL, and covers the hostile-title and visibility matrix in the settings contract. | closed |
| T-07-10 | Tampering | `[gigpress_ical_all]` custom text | high | mitigate | Uses `esc_html()` for visible text and `esc_url()` for destination; hostile text and both visibility states passed the public feed contract. | closed |
| T-07-11 | Elevation of Privilege | `display_subscriptions` reused as access control | medium | mitigate | Feed, metadata, admin URL, and shortcode remain independent of the visible-link checkbox; settings and feed contracts cover both states. | closed |
| T-07-12 | Repudiation | Automatic footer placement contrary to owner choice | medium | mitigate | Bundled/custom footer code remains untouched; contract and browser checks confirmed no automatic all-dates footer link. | closed |
| T-07-SC | Tampering | npm/pip/cargo installs | high | mitigate | No package was installed for Phase 07. | closed |

*Status: closed · accepted below the `high` blocking threshold*
*Severity: critical > high > medium > low — only open threats at or above `workflow.security_block_on` count toward `threats_open`*
*Disposition: mitigate (implementation required) · accept (documented risk) · transfer (third-party)*

---

## Accepted Risks Log

| Risk ID | Threat Ref | Rationale | Accepted By | Date |
|---------|------------|-----------|-------------|------|
| AR-07-01 | T-07-03 | Phase 07 requires complete history; bounded retrieval and production-shaped performance measurement are explicitly assigned to Phase 08. | Phase 07 plan decision | 2026-10-14 |
| AR-07-02 | T-07-04 | Public historical events are the approved all-dates feed contract; this feed does not add private event fields. | Phase 07 plan decision | 2026-10-14 |

---

## Security Audit Trail

| Audit Date | Threats Total | Closed | Open | Run By |
|------------|---------------|--------|------|--------|
| 2026-10-14 | 13 | 13 | 0 | verify-work orchestration (ASVS L1 plan-time register) |

---

## Sign-Off

- [x] All threats have a disposition (mitigate / accept / transfer)
- [x] Accepted risks documented in Accepted Risks Log
- [x] `threats_open: 0` confirmed
- [x] `status: verified` set in frontmatter

**Approval:** verified 2026-10-14
