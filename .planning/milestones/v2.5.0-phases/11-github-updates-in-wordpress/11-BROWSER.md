---
phase: 11-github-updates-in-wordpress
verified: 2026-12-22T09:59:10Z
source_revision: 1826a80
status: passed
---

# Upgrade acceptance

The [runner](../../../../tests/compat/updates/run.sh) verified the original 2.4.5 ZIP against its [published package audit](../../../../docs/audits/2.4.5-package-manifest.json). The two newer versions were synthetic packages from the tested code. All GitHub release responses were simulated inside disposable sites. The browser drove native WordPress forms and the real updater in headless Chromium 149.0.7827.55.

| WordPress | PHP | Single-site | Network Admin |
| --- | --- | --- | --- |
| 7.0.9 | 8.6.1 | Passed | Passed |
| 7.1.5 | 8.3.38 | Passed | Passed |

## What passed in each run

1. Installed 2.4.5 with 26 scheduled shows, related artists, venue and tour, a pending CSV review and existing calendar identities. Established a database snapshot and collected 26 all-dates and 26 UUID identifiers.
2. Uploaded 2.5.0 through WordPress and chose Replace current with uploaded. The installed version changed and the stored data, activation state and identifiers matched.
3. Cleared update caches and opened Plugins. The newer release appeared without using Check again. The subscriber had no update action.
4. Made the GitHub fixture unavailable and requested the Check again URL. WordPress reported a recoverable error and showed no GigPress offer. With only WordPress.org unavailable, the explicit check recovered the GigPress offer from a cold cache.
5. Opened the native details dialog from Plugins and read the controlled release notes and minimum versions. Supplied an incomplete ZIP. Update now reported verification failure and 2.5.0 remained intact.
6. Restored the correct ZIP and repeated Check again and Update now. WordPress installed 2.5.1 and the offer disappeared. Confirmed activation, settings, show and entity rows, auto-update preferences, pending review and both calendar identity sets. Deactivating the plugin left the update filter unloaded.

## Scope and diagnostics

The network test covered a network-active installation on the primary site of a subdirectory network. The single-site preference excluded GigPress and the network preference included it. No background installation was scheduled. The tests inspected database snapshots after each replacement and after the rejected download.

The 7.0.9 / 8.6.1 CLI bootstrap emitted two WordPress core deprecations, one in `wp-includes/plugin.php` and one in `wp-includes/pomo/streams.php`. Both are recorded by the existing [core baseline](../../../../tests/compat/browser-bootstrap.php). No GigPress error was logged. Both final runs exited successfully after removing their owned sites and volumes. See the [repeat instructions](../../../../tests/compat/ADMIN-BROWSER.md#github-update-acceptance).
