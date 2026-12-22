# Risks and acceptance checks for GigPress 2.5.0

These tests describe proposed work. The passing [2.4.5 baseline](../../../docs/audits/2.4.5-validation.json) predates the new capabilities.

| Phase | Failure to prevent | Acceptance check |
| --- | --- | --- |
| 09 | An existing site-wide URL changes membership because it contains an old selector. | Replay the existing URLs with and without legacy selectors. Compare membership, ordering, event IDs, status and titles. Keep the [existing regression](../../../tests/compat/public-feeds.php) intact. |
| 09 | An unrelated artist consumes the history allowance. | Interleave artists and venues, tie end dates and include ongoing shows. Assert exact IDs before and after each cap change, including results over 100 rows. |
| 09 | Invalid filters silently publish every show. | Exercise missing, malformed, repeated and removed selections. Distinguish invalid requests from a valid entity with no dates. Verify anonymous GET, HEAD and conditional responses. |
| 09 | An edit generates a second event or makes a cancellation disappear. | Change time and title, cancel and reinstate a matching show. Verify stable identity and revision behavior. Separately test reassignment, deletion, sold-out and all-day cases. See [calendar migration](../../../docs/calendar-identity-migration.md). |
| 10 | The preview saves settings or disagrees with the linked calendar. | Compare the stored options before and after preview, change the selection rapidly, follow the final URL and count actual events. Exercise zero results, large archives and a keyboard-only workflow. |
| 10 | A copy claim appears even when the clipboard is unavailable. | Delay and reject the [clipboard operation](https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText). Confirm that the visible URL stays selectable and the status is announced. |
| 11 | The handler offers a different GitHub-hosted plugin's release or an automatic source archive. | Include another plugin with the same hostname. Require the exact repository and unique versioned upload. Recheck release metadata and file digest before replacement. Test the [asset fields](https://docs.github.com/en/rest/releases/assets) with controlled responses. |
| 11 | Sites contact GitHub on each request or receive a misleading upgrade offer. | Check cached and expired results, no new version, unsupported runtime, timeouts, missing metadata and API rate limits. Preserve the installed version and manual fallback. |
| 11 | A ZIP upgrade passes but the WordPress update route never ran. | Test an authorized update from the Plugins screen using a newer fixture. Exercise denied users and failed verification. Compare activation, existing shows, relationships, settings, pending CSV reviews and calendar state. Never publish a fake release. |
| 12 | Green CI hides a missing test or noisy diagnostics. | Compare expected and actual job IDs. Remove one result and force one failing assertion in a rehearsal. Require both to stop publication. Keep the independent WordPress 7.0.9 and PHP 8.6 diagnostic control. |
| 12 | The tested ZIP differs from the release download. | Compare the installation ZIP's SHA-256 at build, upgrade, approval, upload and download. A [workflow artifact digest warning](https://docs.github.com/en/actions/tutorials/store-and-share-data) alone does not stop publication. |
| 12 | A push, unapproved run or mismatched tag publishes code. | Keep test jobs read-only. Verify the approved commit and ZIP again in the release job. Exercise denied approval, changed commit, existing tag and partial upload in isolation. |

## Recovery and evidence

Keep each prior release downloadable. If a candidate fails, retain the reports, correct the affected behavior and rerun checks on the replacement candidate. A failed download or checksum must stop before replacement. If an installed update fails, follow the tested WordPress recovery procedure and verify the database against a backup. Do not promise that replacing plugin files reverses data changes.

Record exact runtime versions, fixture sizes, job outcomes and client versions. Report what a particular calendar application displayed separately from what GigPress returned. Existing user calendars and GitHub releases are outside the test fixtures.
