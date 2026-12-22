# Project Research Summary

GigPress 2.5.0 · Calendar Subscriptions, Updates and Releases · December 21, 2026

## Executive Summary

The four agreed phases fit the current WordPress plugin. Extend the existing calendar selection and response paths, reuse those rules for the settings preview, then make the GitHub release ZIP usable by the WordPress updater. Turn today's release checks into an automated, approval-controlled process. Keep [2.4.5](../../../docs/audits/2.4.5-validation.json) as the comparison build.

## Key Findings

| Phase | Evidence | Recommendation |
| --- | --- | --- |
| 09 | The legacy upcoming feed accepts artist, tour and venue IDs. The [all-dates tests](../../../tests/compat/public-feeds.php) explicitly ignore those parameters. | Use an explicit opt-in for new selections. Apply it when ranking past shows and when choosing the final rows. Preserve the existing feed URLs. |
| 10 | [Feeds settings](../../../admin/settings.php) already offers a selectable URL and clipboard fallback. | Share one selection model across the public feed, shortcode and preview. Compare preview counts against downloaded calendars. |
| 11 | [2.4.5](https://github.com/DavidZenz/gigpress/blob/2.4.5/gigpress.php) declares an Update URI but supplies no GitHub release checker. | Document one manual upgrade to 2.5.0. Test a subsequent controlled version through the Plugins screen. Verify the exact uploaded ZIP before WordPress replaces files. |
| 12 | [CI](../../../.github/workflows/compatibility.yml) runs six jobs. The last release separately recorded 101 local jobs and a ZIP upgrade. | Codify the complete inventory and share a versioned package contract with Phase 11. Approve an exact commit and ZIP digest, then verify the published download. |

## Implications for Roadmap

Phase 09 defines selection and event behavior. Phase 10 consumes that behavior without altering saved settings. Phases 11 and 12 share the release format. Define version, compatibility metadata, filename, ZIP root and checksum handling in Phase 11 so Phase 12 can produce and verify them. Use controlled metadata and temporary sites for development.

## Confidence Assessment

High confidence in the existing selection, package and WordPress integration points. The repo and prior validation establish the baseline. Open decisions include combined filters, public labels, handling removed entities, the identity family for new links, and the mechanism for publishing compatibility metadata. Confirm the repository's available approval controls before implementing Phase 12. No proposed behavior has passed acceptance yet.

## Sources

- [Stack and official API references](STACK.md) · [User scenarios and boundaries](FEATURES.md) · [Architecture and worked example](ARCHITECTURE.md) · [Failure cases and recovery](PITFALLS.md)
- [WordPress plugin update checks](https://developer.wordpress.org/reference/functions/wp_update_plugins/) and [GitHub release assets](https://docs.github.com/en/rest/releases/assets) establish the update integration points.
- The [v1.0 research archive](../v1.0-research/SUMMARY.md) preserves the earlier site-wide scope and decisions.
