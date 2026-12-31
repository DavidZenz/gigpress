# Phase 34 installed acceptance

On December 31, 2026 the following commands passed from clean revision `d93313bbf9a6e83ca329fc96b65b0d37862a1b74`. The rehearsal used a new output directory outside the checkout with Docker, Playwright and Chromium available.

```sh
python3 -B -m unittest discover -s tools/release
python3 -B tools/release/candidate.py --rehearse 2.11.0 --output "$OUTPUT" --jobs 5
```

All 53 release tests passed. The [compatibility report](34-RESULTS.json) contains 131 passes, zero failures and no missing jobs. The two builds were identical. Independent ZIP integrity and SHA-256 checks matched all 159 files in the [manifest](34-MANIFEST.json).

| Rehearsal asset | SHA-256 |
| --- | --- |
| ZIP | `6d0e140947af4490de88c32dade276cccad982adfe61fdcf939515481577d28e` |
| Manifest | `e6650cf7dee877c8ea82140d040081d40d568dfcbe44cb2254b01c89931fb122` |

WordPress 7.0.9 and 7.1.5 each passed the installed visitor workflow with the new presale evidence, the Phase 33 cases and scheduled announcements. The four single-site and multisite update paths preserved data from 2.10.0. PHP lint, administration, public publishing and upgrade preservation covered PHP 8.3–8.6. LibreOffice reported 5,000 selection rows across the spreadsheet test, 23 fields and zero formulas.

The provider was represented by synthetic URLs. The rehearsal supplied no approval bundle and did not publish a release. The repository version remains 2.10.0.
