# Phase 13 handoff to flexible CSV imports

The [Phase 13 rehearsal](../13-release-workflow-improvements/13-VERIFICATION.md) gives Phase 14 two regression checks to preserve.

- The [spreadsheet test](../../../../tools/release/spreadsheet.py) exported 23 columns from one site, saved them as text in Calc and reimported them on a second site. All literal values survived, no formulas appeared and both exports had identical bytes. Keep the existing template usable without mapping.
- The [upgrade fixture](../../../../tests/compat/updates/site.php) records an unexpired CSV review before replacing the plugin. Changes to preview storage must preserve that review, along with settings, show relationships and calendar identities.

Use [CSV-03 through CSV-07](../../v2.6.0-REQUIREMENTS.md#flexible-csv-imports) and the [research summary](../../v2.6.0-research/SUMMARY.md) for the next discussion. Mapping profiles and row selection belong to Phase 15. The production plugin and [published baseline](../../../../tools/release/baseline.json) remain at 2.5.0. Include the new regressions when qualifying the integrated milestone.
