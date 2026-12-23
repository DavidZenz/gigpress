# Technology choices for GigPress 2.6.0

Research on 2026-12-23. These are recommendations for discussion. The project still targets WordPress 7.0+ and PHP 8.3+. The currently verified stack can cover the milestone without a new runtime dependency.

## Release verification · Phase 13

Keep Python 3.10+ and the standard library for the package builder, the version and release checks, and the offline tests. A small versioned baseline record read by the test runner can supply the previously published tag, ZIP and manifest digests, and test transitions. Read the candidate version from the plugin and require agreement with the other declarations. The production plugin must work without the tooling directory.

Keep the existing Compose sites, Chromium, Playwright and WordPress update UI. WordPress dispatches the [plugin update hook](https://developer.wordpress.org/reference/hooks/update_plugins_hostname/) using the Update URI host. Test the actual installed 2.5.0 callback. In disposable sites the [HTTP request filter](https://developer.wordpress.org/reference/hooks/pre_http_request/) can return candidate metadata and bytes without a public draft. Retain the package and repository checks for other plugins on the same host.

Use the current GitHub CLI and Actions permissions. The [workflow runs API](https://docs.github.com/en/rest/actions/workflow-runs#review-pending-deployments-for-a-workflow-run) accepts a list of environment IDs. [CLI field syntax](https://cli.github.com/manual/gh_api) supports an integer array. Look up the pending environment on the specific run. Verify its review history after a deliberate approval. Keep the read-only compatibility workflow independent of publication.

## Import and review · Phases 14–15

- Extend the existing bounded UTF-8 CSV decoder behind a separate mapped import option. Retain the native comma-separated format. [RFC 4180 §2](https://www.rfc-editor.org/rfc/rfc4180.html#section-2) illustrates the doubled quotes and embedded newlines that splitting text by delimiter or line would lose. Other delimiters need explicit tests.
- Parse declared dates with [DateTimeImmutable](https://www.php.net/manual/en/datetimeimmutable.createfromformat.php), inspect [parse diagnostics](https://www.php.net/manual/en/datetimeimmutable.getlasterrors.php) and compare the normalized result with the selected input format. Honor the [site timezone](https://developer.wordpress.org/reference/functions/wp_timezone/) and existing show-time validation.
- Keep the existing PHP form and progressively enhance it with the existing admin scripts. A [WordPress user option](https://developer.wordpress.org/reference/functions/update_user_option/) can store private profiles per site. If shared profiles are chosen later, review ownership, edit rights and uninstall cleanup before selecting storage. Keep the row review ephemeral.
- The [PHP input variable limit](https://www.php.net/manual/en/info.configuration.php#ini.max-input-vars) defaults to 1,000. The importer accepts 5,000 rows. Use bounded pages or a compact server-verified selection and test with JavaScript off. Increasing the host limit would make behavior depend on site configuration.

## Calendar management · Phase 16

Keep the existing iCalendar renderer and identity store. [RFC 5545 §3.8.4.7](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.8.4.7) gives the UID its persistent meaning. The filter or preset name must never contribute to a show's identity.

Use one normalized selection for the builder, public request and shortcode. Build SQL with a matching integer placeholder for each selected ID using [wpdb::prepare](https://developer.wordpress.org/reference/classes/wpdb/prepare/). Compose query URLs with [add_query_arg](https://developer.wordpress.org/reference/functions/add_query_arg/) and escape when rendering links. Preserve a usable server-rendered settings form.

## Trade-offs

A spreadsheet engine for XLSX, an external sync service and a new calendaring library would expand the installation and compatibility surface beyond the agreed features. Keep Calc as an acceptance tool. Reconsider storage only if measured selections, review sizes or shared profile requirements justify it.
