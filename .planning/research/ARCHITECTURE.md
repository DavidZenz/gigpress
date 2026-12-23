# Integration points for GigPress 2.6.0

Research on 2026-12-23 against GigPress 2.5.0 at `3d6fb67`. Proposed work follows the four agreed phases. Paths below are relative to the repository root.

## 13 · Prove the native update path

1. Keep the candidate header, constant, WordPress readme, changelog, manifest and numeric tag consistent. Introduce a release baseline separate from the historical 101-job inventory in `docs/audits/2.4.5-validation.json`. A new previous version must not silently change which tests run.
2. In `tools/release/candidate.py` and `matrix.py`, replace fixed version and transition comparisons with explicit expectations derived from the agreed inputs. Validate the observed version, sites and hashes against those inputs independently of the test output. Keep the two clean builds and exact inventory comparison.
3. In `tests/compat/updates/`, coordinate `run.sh`, `fixtures.py`, `transport.php`, `browser.cjs` and `contracts.php`. Install a verified published 2.5.0 ZIP. Intercept GitHub responses on the isolated site, offer the exact candidate ZIP and manifest, and drive the real WordPress Update now action. Preserve the manual 2.4.5 bridge as a regression. Record the source version, target, mechanism and hash for each transition.
4. Check activation, settings, show data, relationships, pending CSV reviews and both UID sets on single-site and network-active installations. A bad download should leave the old installation intact. Retry with the correct bytes and compare installed files.
5. Keep the publication boundary in `.github/workflows/release.yml` and `tools/release/publish.py`. Validation produces reviewed bytes. Only the protected job may publish them. Verify the approved commit, review history, immutable tag and downloads. Update the maintainer guide and README. Use `tools/release/test_release.py` for offline failure and recovery cases.

Use synthetic targets for development while the plugin still identifies as 2.5.0. Release evidence must later come from the actual candidate. A synthetic rehearsal cannot stand in for that run.

## 14 · Normalize only once

In `admin/import-export.php`, keep the existing template download and native import path. Introduce an explicit mapped path. Separate source parsing and column mapping from canonical record validation in `admin/csv.php`. The current decoder caps cells at the native width plus one. Detect over-wide source records before truncation and apply an explicit source limit. Preserve upload and row limits.

Use source column positions as stable identifiers within one upload, with visible header labels and samples. Reject incomplete or ambiguous maps. Convert only declared fields, carry original row numbers, and pass normalized records to `gigpress_csv_create_preview()` in `admin/csv-preview.php`. Never reconstruct a reviewed record from browser-supplied cell values at confirmation. Keep related-post import opt-in.

## 15 · Persist preferences separately from reviews

Store a profile's source layout, field mapping and format choices separately from expiring previews. Validate the current file's headers before reuse, including duplicate names. A saved profile never grants permission to confirm an import.

The existing preview stores accepted records by user and blog and checks timezone, expiry and permissions. Extend it to distinguish eligible rows, selected rows and results. Require that every chosen row belongs to this review. A selection of zero must import zero. Recheck current data under the existing mutation controls. Preserve pending 2.5.0 reviews through plugin upgrade. Scope report download to the owner and site with defined retention. Use issue descriptions and row references in reports so that the normal data export remains lossless.

## 16 · Share one selection model

`lib/calendar-selection.php` currently accepts one positive ID per filter and rejects repeated request keys. Keep a single unambiguous representation. Validate every member, bound list size and resolve selected records independently of show count. The current filename logic in `output/ical.php` joins scalar values, and the builder formats scalar IDs with `%d`. Both require attention when moving to lists.

Use the same normalized selection for `admin/calendar-builder.php`, shortcode parsing, public URLs and the server preview. Apply the same predicates to the past-history subquery, final paginated rows and counts. Count each matching show once. Keep the canonical UID path independent of selection. A preset can store selection data without becoming a public identifier.

Compare anonymous downloads with the preview, test at page and history boundaries, and verify identity through edit, cancellation, reinstatement and plugin upgrade. Exercise both JavaScript and server-rendered controls.

## Delivery order

Open release work first. Add each subsequent phase's regressions to the release inventory as it lands. The final candidate can only be qualified once all four phases are integrated. Running the workflow for public distribution remains a separate maintainer action.
