# Project Research Summary

GigPress 2.6.0 · Flexible Imports and Calendar Management · 2026-12-23

The published baseline is commit `3d6fb67`. The plugin still declares version 2.5.0.

## Key Findings

**Release workflow.** The [first public release through Actions](https://github.com/DavidZenz/gigpress/actions/runs/51136376935) proved reproducible packaging, a manual candidate installation and a synthetic later update. The next run needs the inverse setup. Start from the published 2.5.0 package and drive the WordPress updater with the actual candidate in disposable sites. Keep the 2.4.5 installation regression. Record the precise review and confirm the two downloaded assets.

**Flexible imports.** Introduce a mapped input path alongside the 23-column native format. Normalize a declared date and delimiter into the existing row validator. Avoid guessing an ambiguous date. A promoter's unrelated columns should be easy to ignore.

**Profiles and review.** Reuse the mapping without retaining an uploaded schedule. Check for changed headers and revalidate selected rows at confirmation. PHP's [input variable limit](https://www.php.net/manual/en/info.configuration.php#ini.max-input-vars) makes an unbounded form with a checkbox per row unreliable for a 5,000-row file.

**Calendars.** Use one normalized selection everywhere, including the query that ranks past events. Test membership and identities as well as counts. Prefer saved editor presets with self-contained public links so later edits do not silently change subscribers' calendars.

## Implications for Roadmap

| Phase | Deliverable | Key evidence |
| --- | --- | --- |
| 13 | Repeatable release preparation and native upgrade checks | A second version works without editing test logic, starting assets and installed files match, and withheld approval prevents publication. |
| 14 | Mapped CSV input | Equivalent native and mapped files yield matching previews and records. Invalid fields point to the source row. |
| 15 | Profiles, row selection and error reports | A changed layout requires review. Only selected eligible records import, even at the row limit. |
| 16 | Multi-selection calendars and presets | Anonymous downloads agree with previews and shortcode links. Old subscriptions retain membership and UIDs. |

Phase 13 prepares the process. Final release validation belongs after integration. Phase 15 builds directly on Phase 14. Phase 16 reuses the 2.5.0 subscription builder. No new runtime dependency is recommended.

## Confidence and open decisions

High confidence in the existing code paths and the 2.5.0 evidence. The product choices remain open. Discuss release preparation, download links, upgrade evidence and the approval handoff first. Later phases need representative anonymized CSV layouts, profile ownership and decisions about preset behavior and calendar limits. Use synthetic examples in the repository.

## Sources

- [Technology choices](STACK.md) cover GitHub, WordPress, PHP and calendar standards.
- [Feature research](FEATURES.md) covers user workflows, precedents and alternatives.
- [Architecture](ARCHITECTURE.md) traces the existing code and proposed integration points.
- [Failure cases](PITFALLS.md) pairs each risk with an acceptance test.
- The [published release](https://github.com/DavidZenz/gigpress/releases/tag/2.5.0), [GitHub deployment review API](https://docs.github.com/en/rest/actions/workflow-runs#review-pending-deployments-for-a-workflow-run), [WooCommerce importer](https://woocommerce.com/document/product-csv-importer-exporter/) and [iCalendar UID definition](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.8.4.7) inform the proposals.
