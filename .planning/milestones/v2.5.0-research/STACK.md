# Stack research for GigPress 2.5.0

Reviewed December 21, 2026 against [2.4.5](../../../docs/audits/2.4.5-validation.json). These are implementation recommendations for Phases 09–12.

## Recommended stack

| Phase | Existing tools | Proposed addition | Reason |
| --- | --- | --- | --- |
| 09 | Procedural PHP, WordPress feeds and shortcodes, MariaDB, GigPress calendar state | A shared representation of a validated calendar selection | Keep one event serializer and one history policy. Artist, tour and venue IDs already exist on show records. |
| 10 | WordPress administration, PHP templates, bundled JavaScript and CSS | A read-only URL and count preview in Feeds | Reuse the selectable field and copy feedback. The existing settings form can stay responsible for persisted settings. |
| 11 | Plugin header, core update checks, WordPress HTTP API and upgrader | A GigPress-specific GitHub release adapter | WordPress already provides the update screen and replacement workflow. Public release metadata needs no customer GitHub account. |
| 12 | GitHub Actions, Bash, Docker Compose, Python 3, GitHub CLI | A versioned suite runner and a release workflow | Reuse the [compatibility harness](../../../tests/compat/run.sh) and [package builder](../../../tools/package-release.py). Capture the manual release checks in the repository. |

No new runtime framework, client SDK, table, queue or hosted service is indicated. The plugin baseline stays at WordPress 7.0 and PHP 8.3. Keep PHP 8.2 for recovery testing only. The previous run covered PHP 8.3–8.6. Resolve supported runtime versions and pin the resulting images once per release run.

## Integration choices

- **Feeds.** WordPress provides [feed registration](https://developer.wordpress.org/reference/functions/add_feed/) and [shortcode attributes](https://developer.wordpress.org/reference/functions/shortcode_atts/). Build links from the site's home URL. [Query construction](https://developer.wordpress.org/reference/functions/add_query_arg/) produces a raw URL, so escape it at the HTML boundary and copy the actual URL.
- **Admin.** [Clipboard writes](https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText) are asynchronous and depend on browser context. Retain the read-only, selectable URL on failure. Provide visible and [accessible status messages](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html).
- **Updates.** The [Update URI hostname filter](https://developer.wordpress.org/reference/hooks/update_plugins_hostname/) receives the plugin file and metadata. Scope the callback to this plugin and exact repository. Use a bounded [safe HTTP request](https://developer.wordpress.org/reference/functions/wp_safe_remote_get/) and a short-lived [site transient](https://developer.wordpress.org/reference/functions/get_site_transient/). Handle timeouts, rate limits, conditional requests and missing cache entries. See [GitHub REST guidance](https://docs.github.com/en/rest/using-the-rest-api/best-practices-for-using-the-rest-api).
- **Verification.** Use the [release asset metadata](https://docs.github.com/en/rest/releases/assets) for the upload name, completed state, byte count and SHA-256 digest. Check the actual ZIP against that metadata before installation. This detects a mismatch with GitHub's published bytes. It does not independently authenticate the publisher. Decide whether separately signed releases are warranted in Phase 11.
- **Delivery.** Use a [job matrix](https://docs.github.com/en/actions/how-tos/write-workflows/choose-what-workflows-do/run-job-variations) with read-only test jobs. Restrict [release write permission](https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax) to the approved publication step. Confirm the repository's [environment review options](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments) before selecting an approval mechanism.

## Alternatives considered

A separate iCalendar library would have to reproduce the stored event identities, status history, dates and response behavior. A generic updater would require evaluating its repository matching and installation checks. A second ZIP builder could drift from the existing allowlist. Revisit these alternatives only if a measured limitation emerges.
