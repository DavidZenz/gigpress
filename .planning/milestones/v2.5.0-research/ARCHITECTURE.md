# Architecture research for GigPress 2.5.0

This design starts from [2.4.5](https://github.com/DavidZenz/gigpress/tree/2.4.5). It identifies integration points and options. Product choices still belong to phase discussion.

## Phase 09 — From a link to a calendar

1. **Parse an explicit filtered request.** [The existing upcoming feed](../../../output/ical.php) understands artist, tour and venue IDs. [The public feed tests](../../../tests/compat/public-feeds.php) deliberately assert that the current all-dates feed ignores those parameters. Preserve that assertion. Prefer a distinct opt-in route or a new, explicit selector namespace. If using a route, update registration in [gigpress.php](../../../gigpress.php) and all three route lists in [feed-response.php](../../../lib/feed-response.php) for conditional requests and HEAD. Test an upgraded site with ordinary and pretty permalinks.
2. **Normalize once.** Let the public handler, shortcode and later settings preview share one rule for interpreting a choice and building its URL. Keep the unfiltered case distinct from an invalid choice. Use numeric entity IDs for stable links through renames. Resolve labels separately. The existing [WordPress shortcode helper](https://developer.wordpress.org/reference/functions/shortcode_atts/) drops unrecognized attributes, so check explicit filter intent before it can disappear.
3. **Select matching rows before ranking.** Apply the same restrictions to the outer show selection and the capped past subquery in `gigpress_ical_all_page_sql()`. Keep the site's date boundary, deleted exclusion and artist and venue joins. Choose the most recent matching past shows by end date with existing tie breakers. Keep every matching show ending today or later. Blank or zero leaves history unlimited.
4. **Page the resulting set.** Preserve the 100-row page size and ordering by show date, expiration, time and ID. Apply the cursor to the final set. Moving the cursor into the history ranking would change the selected past rows on later pages. Test a cap greater than one page with ties.
5. **Serialize once.** Reuse the [calendar state](../../../lib/calendar-state.php), revision tracking, existing iCalendar renderer and complete-response spool. A filter changes membership. It should not create fresh event identities on every request. Keep the [UUID migration](../../../docs/calendar-identity-migration.md) opt-in. Confirm which identity family the new links should use before implementation.

### Worked acceptance example

With a cap of two, assume artist A has finished shows A1, A2 and A3 in order. Artist B has two shows more recent than A3. A4 is ongoing and A5 is a cancelled future date. The artist A feed should contain A2, A3, A4 and A5. A5 retains its cancellation status. The site-wide feed keeps B's two newest past shows. An edit that moves A3 to artist B should allow A1 back into the artist A feed.

## Phase 10 — From a selection to a preview

[Settings](../../../admin/settings.php) already posts to WordPress settings storage. Keep share-link controls independent of persisted options. Avoid nested forms and unintended saves. Offer a server-rendered way to generate the URL, then use [the existing copy behavior](../../../scripts/gigpress-admin.js) as an enhancement.

Return label, URL and count together for the same selection. For all dates, count the matching current rows plus the lesser of matching past count and the positive cap. For unlimited history, count all matching rows. Use the same exclusions, joins and date boundary as the feed. A preview should never prime calendar state or serialize the archive. Compare counts to actual anonymous feed bodies on an unchanged fixture, including zero results and a multi-day show.

## Phase 11 — From a release to WordPress

- During a normal update check, use [the Update URI hostname filter](https://developer.wordpress.org/reference/hooks/update_plugins_hostname/). The declared host is `github.com`. Match the installed GigPress basename and expected Update URI. Preserve other plugins' results. [Core checks](https://developer.wordpress.org/reference/functions/wp_update_plugins/) can return before the filter runs on an upstream error, so test that case separately from GitHub outages.
- Cache public [latest release metadata](https://docs.github.com/en/rest/releases/releases#get-the-latest-release) for `DavidZenz/gigpress`. Accept an eligible, newer stable version with a complete matching upload named `gigpress-<version>.zip`. Reject drafts, prereleases, unrelated assets and ambiguous matches. Check compatibility before offering an install. Select a machine-readable source for minimum WordPress and PHP versions jointly with Phase 12. Document outbound requests and avoid sending show data.
- Use [Plugin_Upgrader](https://developer.wordpress.org/reference/classes/plugin_upgrader/upgrade/) for replacement. Its [pre-download filter](https://developer.wordpress.org/reference/hooks/upgrader_pre_download/) can supply an already verified local file or an error. Verify the download is for this exact offer, the uploaded ZIP matches the expected digest, and the package identifies the expected plugin and version before replacement. Handle another filter's earlier reply explicitly. Preserve unrelated operations, including manual ZIP updates. Clean up temporary files.
- Test both the initial 2.4.5 ZIP upgrade and a controlled, subsequent update through WordPress on an active 2.5.0 site. Check single-site and network administration paths. Confirm the behavior when the plugin is inactive and its code is absent. Record the limits in the upgrade instructions.

## Phase 12 — From a commit to a release

Use the [current CI workflow](../../../.github/workflows/compatibility.yml) for fast checks and the [2.4.5 results](../../../docs/audits/2.4.5-validation.json) for the full suite inventory. Write a versioned command that enumerates expected jobs, pins inputs, collects structured reports and rejects incomplete or failed runs. Include the new phase regressions. Build the [allowlisted ZIP](../../../tools/package-release.py) twice from the same commit, verify the manifest, then exercise the actual ZIP in WordPress. Record the matrix, commit, version, ZIP digest and upgrade result together.

Carry the tested ZIP forward. After explicit approval, check the tag against the tested commit, publish the verified asset and compare the downloaded bytes. [GitHub CLI tag verification](https://cli.github.com/manual/gh_release_create) checks tag existence. The workflow must separately verify its commit. If publication is interrupted, inspect the existing draft and uploaded digest before retrying. Never overwrite an unrelated release.
