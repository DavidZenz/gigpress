# Release GigPress

Use [GigPress release](../.github/workflows/release.yml) on master. The [push and pull request workflow](../.github/workflows/compatibility.yml) runs a faster subset. Only a fresh manual dispatch with **Request approval to publish** selected can reach the release environment.

## Prepare a candidate

1. Keep the plugin header, version constant, WordPress readme stable tag and first changelog entry in sync. The changelog section supplies the GitHub release notes.
2. For 2.5.0 the installation baseline is [2.4.5](audits/2.4.5-package-manifest.json). The first upgrade uses WordPress's ZIP upload flow because 2.4.5 has no native updater. The later 2.5.1 response is synthetic and stays inside disposable sites.
3. Before testing a later release, update the version guard, the previous release manifest, expected upgrade transitions and [fixture versions](../tests/compat/updates/). Review supported runtime pins and [archive hashes](audits/2.4.5-validation.json). A new version must have its own passing upgrade evidence.
4. Commit and push the candidate. Confirm that the compatibility checks pass. Choose **Actions → GigPress release → Run workflow** on master. Leave publication unchecked for a rehearsal.

## Review and approve

Download the `reviewed-candidate` workflow artifact. It contains exactly five files.

| File | What to check |
| --- | --- |
| `REVIEW.md` | Compare the version, commit, file sizes and both SHA-256 digests with the validation job summary. |
| `compatibility.json` | Confirm all 125 jobs passed at that commit, including the four site upgrades. Check runtime identities and attributed WordPress core diagnostics. |
| `notes.md` | Read the upgrade instructions and changes that will appear on GitHub. |
| `gigpress-2.5.0.zip` | This is the WordPress installation archive. Use the ZIP with a single gigpress directory. |
| `gigpress-2.5.0.manifest.json` | Compare the ZIP digest, WordPress and PHP requirements, file list and hashes. |

For a publication run, confirm [immutable releases](https://github.com/DavidZenz/gigpress/settings) are enabled and [the release environment](https://github.com/DavidZenz/gigpress/settings/environments) requires DavidZenz. Self-review is allowed. The workflow token has no repository administration access. The maintainer can check these settings independently with the GitHub CLI.

```sh
gh api repos/DavidZenz/gigpress/immutable-releases --jq .enabled
gh api repos/DavidZenz/gigpress/environments/release --jq .protection_rules
```

Approve only if master still points to the reviewed commit. Withholding or rejecting approval leaves publication pending or stopped. The publish job also checks GitHub's review history for this run. The job downloads the exact artifact ID and checks a digest covering all five files, supplied independently by the validation job.

## Publication and recovery

The publish job creates or verifies a numeric Git tag on the tested commit. It verifies both uploaded assets on a draft, checks the tag and master again, publishes, confirms immutability and compares both downloads byte for byte. Generated GitHub source archives are separate from the installation ZIP.

- A failed or incomplete run blocks publication. Inspect `incomplete-validation` when a report is available. Resolve the cause and start a fresh dispatch. The workflow rejects reruns so a previous approval cannot carry over.
- For an interrupted upload, inspect the tag, draft, notes and assets first. A new approved dispatch can resume a matching draft and upload missing files. An unexpected tag, changed metadata, additional asset or different digest stops it. Never overwrite an unrelated release.
- A download or immutability failure after publication leaves a live release. Check both downloads and the repository settings immediately. A matching release can be reverified without a write. If the published bytes are wrong, prepare a corrected version with a new tag.

## Rehearse locally

Use a clean checkout, Python 3.10+, Docker with Compose, Node with Playwright and Chromium, LibreOffice Calc (`soffice`), curl, jq, openssl and Git. Install dependencies outside the checkout. The workflow pins the browser package. Set `NODE_PATH` to the external node_modules directory and optionally `CHROMIUM_PATH` to a compatible Chromium executable.

```sh
python3 -B -m unittest discover -s tools/release -v
python3 -B tools/release/matrix.py --list
python3 -B tools/release/candidate.py --output dist/review-2.5.0 --jobs 3
```

Choose a new output directory for each run. The default fetches official core archives and resolves Docker tags once. For local reuse, `--cache DIRECTORY` expects the five exact WordPress tarballs and locally available images. Archive hashes are checked in both modes. Keep the audited 2.4.5 ZIP under `dist/` or let the test download it from the published release. No local command above writes to GitHub.

To investigate a platform-specific failure, manually dispatch **GigPress compatibility**. Its extra Ubuntu job runs the two PHP floor transitions, calendar builder and spreadsheet test. The local equivalent is `python3 -B tools/release/matrix.py --fixtures`. These checks produce no release candidate. Always run **GigPress release** on a fresh commit after correcting a failure.

The [inventory](../tools/release/matrix.py) preserves the 101 jobs from 2.4.5, adds four PHP 8.6 jobs on the older CI pins and runs twenty supplementary jobs. These cover runner and diagnostic contracts, JavaScript, two fresh first subscriptions, the calendar builder, updater contracts, ZIP upgrades and the two-site Calc round trip. PHP 8.2 is used only for the runtime floor transition. Browser cases run after the parallel cells to avoid competing with the archive benchmark.
