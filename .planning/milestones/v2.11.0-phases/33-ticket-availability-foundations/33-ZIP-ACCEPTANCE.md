# Phase 33 installed acceptance

On December 30, 2026 the following commands passed from the clean implementation revision `83dc611032d2e64570cecb5d9a04a3ae64a70f0f`. The rehearsal used a new output directory outside the checkout with Docker, Playwright and Chromium available.

```sh
python3 -B -m unittest discover -s tools/release
python3 -B tools/release/candidate.py --rehearse 2.11.0 --output "$OUTPUT" --jobs 5
```

All 53 release tests passed. All 131 expected jobs passed in [the rehearsal report](33-RESULTS.json). Both builds agreed. An independent archive integrity check and file-by-file SHA-256 comparison matched all 158 [manifest entries](33-MANIFEST.json).

| Item | SHA-256 |
| --- | --- |
| Published 2.10.0 ZIP | `3846680a825439ea30f88488fc18e9a46861276dba0613e1bb964d937cf3380c` |
| Rehearsal ZIP | `be01b2637ad517815373c758cb039b231ace03865823937a096910e90b79bf81` |
| Rehearsal manifest | `b73ed128d900411629f6933b20662f07940c7c9998678ae94bc69e97f7bc24fd` |

## Existing show check

In a separate loopback visitor fixture on WordPress 7.1.5 and PHP 8.3, installed the 155-file published ZIP and edited active show 3 with JavaScript off. Set EUR 66, a synthetic provider URL and box-office number. Reopened the public show and verified those values, its active status and May 6, 2032 date. Replaced the installed files with the rehearsal ZIP and compared each installation to its manifest. Reopened the show and checked the empty opening field. Saved January 3, 2032 at 11:00 Europe/Vienna, reopened it, then cleared the time and reopened it again. The date, status, price and both contacts survived each step. The fixture reported successful cleanup.

The separate native updater jobs each ran a single-site and a network path through 2.4.5, 2.10.0 and the rehearsal version. All four recorded preservation. The migration tests also simulate interruption immediately after adding the column.

## Fresh sites

The two visitor jobs ran the [sale workflow](../../../../tests/compat/sales.cjs) with scripts enabled and disabled on WordPress 7.0.9 and 7.1.5 with PHP 8.3.38. Both reported `ticket_sales_browser` and `scheduled_announcements_browser`. The focused 7.0.9 run also passed with PHP 8.6.1. The clock moves only in the disposable fixture.

The repository version remains 2.10.0. This rehearsal created no publication bundle or Git tag. Phase 36 will qualify the complete milestone.
