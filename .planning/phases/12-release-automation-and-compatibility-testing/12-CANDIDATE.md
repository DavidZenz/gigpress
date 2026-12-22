# GigPress 2.5.0

Commit `3c95baf95a484dc4abb32663a43dbbaa95f5d9da`

Passed all 125 compatibility jobs. Both clean builds agree.
Full results and runtime identities are in `compatibility.json`.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| gigpress-2.5.0.zip | 524926 | `863066cca68e72feacc05abde8cfe2cc8d2f2b8bc3f10a0ad951bf410318edec` |
| gigpress-2.5.0.manifest.json | 10908 | `e048e54edd7b7e37718043eb31c9f918ea5de268a7f5942428fc95adf1e80f1b` |

## Upgrade evidence

Installed files, show data, settings, pending import, activation and both calendar ID sets matched.

| WordPress | PHP | Site | Candidate upload | Synthetic retry | Calendar IDs |
| --- | --- | --- | --- | --- | ---: |
| 7.0.9 | 8.6.1 | single | 2.4.5 -> 2.5.0 | 2.5.0 -> 2.5.1 | 52 |
| 7.0.9 | 8.6.1 | network | 2.4.5 -> 2.5.0 | 2.5.0 -> 2.5.1 | 52 |
| 7.1.5 | 8.3.38 | single | 2.4.5 -> 2.5.0 | 2.5.0 -> 2.5.1 | 52 |
| 7.1.5 | 8.3.38 | network | 2.4.5 -> 2.5.0 | 2.5.0 -> 2.5.1 | 52 |

## Release notes

* Subscribe to all dates for selected artists, venues and tours, keeping the same calendar event IDs across subscriptions.
* Preview a calendar in Settings → Feeds and copy its subscription URL or shortcode.
* Check for compatible GitHub releases in WordPress and verify the installation ZIP before updating. From 2.4.5, upload the 2.5.0 ZIP once in Plugins → Add Plugin → Upload Plugin.

## Before approving

Check the master commit and both hashes. Confirm immutable releases are still enabled.
Approve only this run in the release environment.
