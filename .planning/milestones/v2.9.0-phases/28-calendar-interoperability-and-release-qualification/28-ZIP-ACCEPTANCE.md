# Phase 28 · Installed 2.9.0 rehearsal

All 129 jobs passed on `2095b8e3c867ed2a54b7d909d0e47235fbd9ecdb` with no failures or missing jobs. [The exact report](28-RESULTS.json) has SHA-256 `416a5ce665547e5de4f789493cb4905512a344a5305f8385bb4b3da7ce295180`. The complete matrix used two local workers, five verified WordPress archives and Docker image IDs resolved before the first job. All eight installed or interactive jobs ran serially afterward.

## Build and installation

[The candidate builder](../../../../tools/release/candidate.py) created two separate snapshots of the same clean Git revision. Both ZIPs and both manifests matched byte for byte. The ZIP and manifest also matched a separate build pair from `e1faf25` and the [Phase 27 rehearsal](../27-public-listings-and-calendar-accuracy/27-ZIP-ACCEPTANCE.md). The new acceptance tests and documentation are outside the installation archive.

| Artifact | Bytes | SHA-256 |
| --- | ---: | --- |
| `gigpress-2.9.0.zip` | 637959 | `86bcbfb693b0a2ce07f173e30692715a237f315cff2a111dd18604177db93513` |
| [`gigpress-2.9.0.manifest.json`](28-MANIFEST.json) | 14450 | `5fd91e8829250437bc3b2a67ebba55b7eb0c9c671a91395d8f6351782ab8a19f` |

The independent ZIP check verified CRCs, 143 distinct regular files under `gigpress/`, safe paths and every content digest. Exactly 140 files matched the checkout without substitution. Only `gigpress.php`, `readme.txt` and `changelog.txt` received rehearsal metadata. The tracked plugin and [baseline](../../../../tools/release/baseline.json) remain 2.8.0. No publication bundle, deployment, approval, tag or release was created.

## Upgrade and tour

| WordPress | PHP | Installation | Shows per route | Distinct original UIDs | Reads | Outcome |
| --- | --- | --- | ---: | ---: | ---: | --- |
| 7.0.9 | 8.6.1 | Single | 26 | 78 | 24 | Passed |
| 7.0.9 | 8.6.1 | Network | 26 | 78 | 24 | Passed |
| 7.1.5 | 8.3.38 | Single | 26 | 78 | 24 | Passed |
| 7.1.5 | 8.3.38 | Network | 26 | 78 | 24 | Passed |

All four [installations](../../../../tests/compat/updates/browser.cjs) started with 2.4.5, accepted the verified 2.8.0 ZIP through WordPress, rejected the deliberately incomplete update and retried with the tested bytes. The native updater used controlled responses. Activation, settings, relationships, review fingerprints, saved CSV mapping, presets, published listings and theme overrides survived. The [four-route comparison](../../../../tests/compat/updates/subscriptions.cjs) checked upcoming, all dates, stable and filtered subscriptions twice at each observation. The filtered feed shares all-dates UIDs. The existing 52-ID comparison of all dates and stable also passed.

The additional [tour site](../../../../tests/compat/updates/journey.cjs) on each line kept the same twelve IDs, changed only the intended shows and rendered the expected block and shortcode after all eleven steps. Each site made 88 direct feed reads. The export on each line had 24 fields and SHA-256 `6cc6de4c4c4ab05b12dcace9c2f0995fd45c3c84468ce2c3ff8d1429b46f656e`. All twelve rows were already present on the source. The receiving site imported twelve shows with the same fields, effective times and date-only boundaries. The [two clients](28-CLIENTS.md) matched the published changes in both subscriber timezones.

## Compatibility and measurements

- The 16 full hardening jobs each checked 31 foundation cases, 66 public date and time cases and 17 identity and paging cases. Nine administration jobs repeated 46 entry and six list checks plus 11 scheduling and 21 bulk tour assertions each. Nine public publishing jobs retained 29 layout and template assertions, 19 native block assertions and 26 visitor filtering assertions each.
- Both block-editor installations and both visitor installations used the exact candidate digests. Both visitor runs included show management, bulk edits, date entry, rescheduling, timezone handling, international tours and public times. All [earlier subscription histories](28-MEASUREMENTS.json) agreed across the four feeds in both script modes.
- On WordPress 7.1.5 the [paging case](../../../../tests/compat/public-feeds.php) traversed 5,783 eligible rows from a 6,100-row fixture over 58 pages. It returned at most 100 per page and zero duplicates. The 50,000-show [archive benchmark](../../../../tests/compat/hardening-archive-bench.php) on 7.1.3 took 71.76 seconds for the initial snapshot and 65.43 seconds to stream 45,454 events. Peak memory was 95.5 MiB with a 128 MiB limit. These measurements reflect this local test environment.
- The [independent timezone rechecks](28-TRANSITIONS.json) ran against the extracted ZIP on the four pinned PHP images. Each runtime tested all 419 timezone names. The Phase 25 and 26 sweeps each tested 568,720 local clock values across the four runtimes. The Phase 26 recheck included 341,232 invalid ends and 113,744 spans of each kind. Phase 27 repeated 422,322 local day comparisons, 29,224 site cutoffs and 211,161 events of each kind. All twelve scripts completed without a mismatch.
- The [Calc round trip](../../../../tools/release/spreadsheet.py) used `LibreOfficeDev 26.8.0.0.alpha0 2c87e51eeaa2b413ff4ae097b2705eea1995d8e5`. The original 23-column file and its mapped equivalent matched byte for byte. The 24-column export matched its re-export after four imports, two rejections, one conflict and one unselected row. Neither file contained a formula. The separate 5,000-row import with JavaScript off passed.

## Diagnostics and limits

PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1 were the supported runtimes. The PHP 8.2 jobs checked the minimum-version guard. Three WordPress 7.0 jobs under PHP 8.6.1 recorded the two known core deprecations. One comes from returning a value in the POMO streams constructor and the other from `spl_object_hash()` in `wp-includes/plugin.php`. The 7.0.9 upgrade CLI emitted the same two core notices. They are outside the plugin. No exemption was added.

Follow the [rehearsal instructions](../../../../docs/releasing.md#rehearse-locally) and [client setup](../../../../tests/compat/README-calendar-acceptance.md) to reproduce the measurements. The candidate uses synthetic version declarations. A production release requires a separate version commit, workflow run and approval.
