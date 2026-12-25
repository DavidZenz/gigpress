---
phase: 19
slug: native-wordpress-block
status: validated
nyquist_compliant: true
wave_0_complete: true
---

# Phase 19 validation

All six tasks passed. The [verification report](19-VERIFICATION.md) maps the [integrated results](19-RESULTS.json) to the roadmap. The [installed checks](19-ZIP-ACCEPTANCE.md) cover the separate Linux, page and combination exercises.

| Task | Requirements | Verified behavior |
| --- | --- | --- |
| 01-01 | BLOCK-01, BLOCK-03 | The [block registration](../../../../lib/shows-block.php) and public callback passed the [layout tests](../../../../tests/compat/shows-block.php). Upcoming dates matched the default shortcode. Invalid or unavailable selections produced no unrelated dates. The layout run grew from 57 baseline checks to 62 after registration and 73 after adding editor access checks. |
| 01-02 | BLOCK-04 | Two copies and a classic shortcode kept independent date values. Month changes and reset preserved the other two choices. Bundled, full and partial owner templates, footer overrides, filtered calendars, structured data and unique bundled heading IDs passed. |
| 02-01 | BLOCK-01, BLOCK-02 | A post author could request names and previews without access to show management. Another author’s draft, unknown posts, anonymous requests, missing nonces and subscribers failed. Each group accepted 25 IDs and rejected 26. |
| 02-02 | BLOCK-01, BLOCK-02 | [Keyboard and preview checks](../../../../tests/compat/shows-block.cjs) covered name and city searches, focus, limits, grouping, ordering, valid empty and missing tours, late responses, failed requests and recovery. The [interface review](19-UI-REVIEW.md) covers seven viewport widths. |
| 03-01 | BLOCK-01 through BLOCK-04 | Both installed versions passed insertion, configuration, publication, reopening and anonymous rendering. A change to show 26 updated the post without a post edit. The first matching show also appeared on an initially empty page. The two versions passed 1,296 combined comparisons. |
| 03-02 | BLOCK-01 through BLOCK-04 | Both clean builds and the two independent builds matched. All 31 release-tool tests, two browser startup checks and five cleanup checks passed. The full 127-job report passed independent validation. The separate six-job run used the same verified WordPress cache and exercised the checkout. Its diagnostic mode never issues a release approval. The [author guide](../../../../README.md#use-the-gigpress-shows-block) and [release guide](../../../../docs/releasing.md) cover the change. |

## Corrections and retests

- During fixture development the shell cleanup trap referenced a local directory variable after its function returned. The scope was corrected, the two retained test sites were removed and the installed tests were repeated. A separate setup attempt without a manifest directory exposed an unhelpful shell error. The runner now rejects this before starting a site.
- The initial combobox kept accepting search text at 25 selections. The selection handler already prevented a 26th choice. A native disabled fieldset and focus transfer fixed the keyboard behavior. The browser test scopes its option count to the picker because WordPress can expose additional options elsewhere in the editor.
- A supplementary check first counted both show and information rows. Comparing only the main show IDs confirmed exactly 25 dates, matching the preview. The [public template](../../../../templates/shows-list.php) intentionally repeats the show identifier on its information row.
- A rehearsal at 693f8b1 was already running when the keyboard issue surfaced. It finished with 127 passes under the earlier browser test. The archived results come solely from a new, clean rehearsal of a61151f with the keyboard fix and the manifest guard. The two runs are separate.
- A WordPress editor stylesheet warning reproduced on the same site with the plugin disabled. Axe left some contrast checks incomplete. The [interface review](19-UI-REVIEW.md) records the measured colors and remaining test limits.

The repository version and published upgrade baseline remain 2.6.0. No deployment occurred.
