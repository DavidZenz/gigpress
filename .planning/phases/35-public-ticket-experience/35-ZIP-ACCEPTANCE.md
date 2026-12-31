# Phase 35 installed acceptance

On December 31, 2026 both commands passed on clean revision `dce9b14c169afc9d9c1d67481bb6b8e1e745ab0b`. The rehearsal reused checksum-verified WordPress archives and Docker images. Both output and cache were outside the checkout.

```sh
python3 -B -m unittest discover -s tools/release
python3 -B tools/release/candidate.py --rehearse 2.11.0 --output "$OUTPUT" --cache "$CACHE" --jobs 5
```

All 53 release tests passed. The [compatibility report](35-RESULTS.json) contains 131 passes, zero failures and no missing jobs. Both builds agreed. Independent ZIP integrity and SHA-256 checks matched all 159 files in the [manifest](35-MANIFEST.json).

| Development asset | SHA-256 |
| --- | --- |
| ZIP | `6afb183075013384bd95956aa6062e61c5069d7cd8fbd6c726ce9a7843ca9b1c` |
| Manifest | `e044dc98fb9a9b3ce2a83dfa9bd17b72c87c0963a286d309e4e3ce415f1f9608` |

WordPress 7.0.9 and 7.1.5 passed installed public tickets, ticket sales, presales, draft management and scheduled announcements. PHP 8.3–8.6 covered the compatibility matrix. All four single-site and network upgrades from 2.10.0 preserved existing data. The spreadsheet selection contained 5,000 rows with zero formulas. The timezone layout also reported zero formulas.

Only the final rehearsal is counted. Earlier runs identified a cancelled-phone expectation and an unwanted untimed calendar revision, documented in [review](35-REVIEW.md). This run used synthetic provider URLs, produced no approval bundle and published no release. The repository version remains 2.10.0.
