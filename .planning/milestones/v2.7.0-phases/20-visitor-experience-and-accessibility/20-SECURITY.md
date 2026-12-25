---
phase: "20"
slug: visitor-experience-and-accessibility
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-25"
---

# Phase 20 control verification

The review covers the four controls in the approved plans at 08ddb03. The checks used disposable WordPress installations, synthetic users and public show information.

## Trust boundaries

- A post author or a show manager supplies listing settings. WordPress authorizes the operation before exposing a preview or saving a preset.
- An anonymous visitor supplies URL parameters. Only fields enabled for the listing can narrow its publisher-defined scope.
- WordPress renders stored names, public actions and a subscription link in a theme’s templates.
- The release runner extracts a verified archive, starts isolated services and produces local reports. The rehearsal has no publishing step.

## Threat register

| Threat | Category | Component | Severity | Disposition | Control and evidence | Status |
| --- | --- | --- | --- | --- | --- | --- |
| [T-20-01](20-01-PLAN.md) | Tampering | URL and query filters | High | Mitigate | [Input handling](../../../../lib/visitor-filters.php) validates keys, field lists, IDs, periods and eligibility. [Listing queries](../../../../lib/listing-selection.php) bind values and constrain sort order. Apply and Reset stay on this page and omit action credentials. [Public assertions](../../../../tests/compat/visitor-filters.php) cover invalid, disabled, repeated and out-of-scope values. | Closed |
| [T-20-02](20-02-PLAN.md) | Elevation of privilege | Editor and preferences | High | Mitigate | The [post routes](../../../../lib/shows-block.php) retain per-post authorization. The [builder](../../../../admin/listing-builder.php) and [presets](../../../../admin/listing-presets.php) retain permission, POST, nonce and per-user checks. The [settings validator](../../../../lib/listing-preview.php) rejects invalid configurations and keeps visitor requests outside author previews. The [administration checks](../../../../tests/compat/administration-listing.php) exercise these controls. | Closed |
| [T-20-03](20-03-PLAN.md) | Information disclosure | Public templates and calendars | Medium | Mitigate | Escape text, attributes and URLs in their output context. Build links from the effective ID sets with existing site calendar helpers. Omit links on invalid data or disabled subscriptions. Test owner templates, valid empty selections, combined filters and anonymous downloads in the [visitor exercises](../../../../tests/compat/visitor-filters.cjs). | Closed |
| [T-20-04](20-04-PLAN.md) | Tampering | Package and reports | High | Mitigate | The [site runner](../../../../tests/compat/run.sh) checks the installed tree in the container. [Runtime validation](../../../../tools/release/matrix.py) requires the correct revision, runtime evidence, paired digests, successful browser result and cleanup. [Negative tests](../../../../tools/release/test_release.py) cover missing and changed fields. | Closed |

## Accepted risks

None. No waivers or transfers were used.

## Audit trail

On December 25, 2026, all four planned controls were verified. Three high and one medium item were closed. Zero remain open. Three browser session checks and five cleanup checks passed. The archive contained production files only. The repository and upgrade baseline remain at 2.6.0.
