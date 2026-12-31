# Release GigPress

Use [GigPress release](../.github/workflows/release.yml) on master. [Compatibility CI](../.github/workflows/compatibility.yml) runs metadata checks, offline publication tests and a smaller runtime matrix on pushes and pull requests. Publication always requires a fresh manual dispatch and an explicit review of that run.

## Prepare a candidate

1. Check the [latest stable release](https://github.com/DavidZenz/gigpress/releases/latest). In [baseline.json](../tools/release/baseline.json), pin its numeric version, installation ZIP SHA-256 and manifest SHA-256. Both hashes are lowercase hex without a prefix. Compare GitHub's asset digests with independently downloaded files and the prior review. Change this record only when advancing the previous installation. The [historical matrix](audits/2.4.5-validation.json) and [2.4.5 manual upgrade fixture](audits/2.4.5-package-manifest.json) stay in place.
2. Deliberately bump the Version header and GIGPRESS_VERSION constant in `gigpress.php`, the Stable tag in `readme.txt` and the first release sections of both `readme.txt` and `changelog.txt`. Use identical, nonempty release notes in both. The numeric target must be newer than the pinned version. Keep WordPress and PHP requirements consistent.
3. Run these checks from the repository root. The first accepts a checkout still on the published version. The second requires a newer release. The third uses the signed-in GitHub CLI for read-only baseline verification.

```sh
python3 -B tools/release/release.py
python3 -B tools/release/release.py --candidate
python3 -B tools/release/status.py --baseline
python3 -B -m unittest discover -s tools/release -v
```

4. Review the supported runtime pins, commit and push the candidate, then confirm compatibility CI passed. Use **Actions → GigPress release → Run workflow** on master. Leave publication unchecked for validation alone. For a live release, select **Request approval to publish**. Never reuse a previous run's approval.

The disposable sites start with 2.4.5, which lacks an updater. Uploading the pinned previous ZIP through WordPress tests the manual path. The native updater then discovers the candidate via controlled GitHub responses, rejects an incomplete ZIP and retries with the exact tested bytes. Both single-site and network installations compare installed files, activation, saved preferences, records and relationships, pending CSV reviews and the identities on all four calendar subscriptions.

After the manual upload to the pinned release, the fixture saves a CSV mapping, multi-artist calendar preset, listing preset and Shows preferences. It publishes a block and a shortcode and adds a row override to the active theme. It reloads these preferences on the published version, after a failed installation and after the successful retry. An anonymous browser checks all 26 show IDs in order at both original URLs and checks the theme marker on every row. The saved mapping must interpret the example date as May 4, 2036. The saved calendar must match the original URL and shortcode and find all 26 events. The pending 2.4.5 import stays intact. A second owner starts a timezone-aware review on the pinned version. The fixture compares it before and after the rejected ZIP and again after retry. On every site, each confirmation must create one private draft. Changing the publication choice on the second confirmation or reusing its token must fail. Check `reviewRecovery` for the pinned source version, 26 published shows, two private drafts and eight additional subscription reads.

Each upgrade job also runs the [installed tour and transfer](../tests/compat/README-calendar-acceptance.md). A separate site creates twelve performances before updating. Four feeds and two published listings are checked at each of eleven stages. The single site imports the 24-column CSV and checks the copied records and all re-exported values. The matrix rejects missing or reordered observations, incomplete comparisons and any disagreement between the two WordPress lines.

## Inspect the exact run

Use a clean checkout of the tested commit, authenticated `gh` and a new directory outside the checkout. Set `RUN` to the numeric ID in the workflow URL. The example uses an interactive shell.

```sh
REPO=DavidZenz/gigpress
printf 'GitHub Actions run ID? '
read -r RUN
BUNDLE=$(mktemp -d)
gh run view "$RUN" --repo "$REPO" --json headSha,status,conclusion,url
gh run download "$RUN" --repo "$REPO" --name reviewed-candidate --dir "$BUNDLE"
python3 -B tools/release/status.py --run "$RUN" --bundle "$BUNDLE"
```

The status command is read-only. For a run awaiting publication it checks the workflow, run attempt, branch, checkout, master, immutable-release setting, validation result, review artifact and pending environment. Stop on any error. Compare the printed bundle fingerprint with the validation summary on GitHub and inspect all five files.

| File | Review |
| --- | --- |
| `REVIEW.md` | Check the version, commit, site evidence, scheduled tour counts, file sizes and both SHA-256 digests against the workflow summary. |
| `compatibility.json` | Verify the release purpose, exact job inventory, no missing or failed jobs, runtime pins, previous assets and four upgraded sites. |
| `notes.md` | Review the changes and upgrade instructions that users will see. |
| `gigpress-<version>.zip` | Inspect the installable ZIP with one gigpress directory. |
| `gigpress-<version>.manifest.json` | Check the repository, version, requirements, ZIP digest, inventory and file hashes. |

For a validation-only run, inspect those files directly. The publish job is skipped and there is no deployment to approve.

## Approve once

Confirm [immutable releases](https://github.com/DavidZenz/gigpress/settings) are enabled and the [release environment](https://github.com/DavidZenz/gigpress/settings/environments) still requires DavidZenz. Self-review is allowed. Check master still points to the reviewed SHA. Choose **one** method.

**GitHub UI** — Open the exact run, select **Review deployments**, check **release** and select **Approve and deploy**.

**GitHub CLI** — Use the [pending deployments endpoint](https://docs.github.com/en/rest/actions/workflow-runs#review-pending-deployments-for-a-workflow-run). Inspect the response for this run and match the environment ID with the read-only status output. Use the environment ID, never the deployment ID. The final POST grants publication approval. Run it only after completing the review.

```sh
API="repos/$REPO/actions/runs/$RUN"
gh api "$API/pending_deployments" --jq '.[] | {environment, current_user_can_approve, reviewers}'
```

Only if the environment, reviewer, commit and review fingerprint match, submit the approval once.

```sh
printf 'Reviewed release environment ID? '
read -r ENV_ID
gh api --method POST "$API/pending_deployments" \
  -F "environment_ids[]=$ENV_ID" -f state=approved \
  -f "comment=Reviewed the release artifacts for $(git rev-parse HEAD)"
```

After either method, confirm the recorded approval and wait for publication. If no review is recorded, inspect pending deployments again before considering a second submission. Do not retry a recorded approval.

```sh
gh api "repos/$REPO/actions/runs/$RUN/approvals" --jq '.[] | {state, reviewer: .user.login, environments}'
gh run watch "$RUN" --repo "$REPO" --exit-status
python3 -B tools/release/status.py --run "$RUN" --bundle "$BUNDLE"
```

The protected job checks review history itself. It downloads the artifact by ID and recomputes the fingerprint over all five files before creating a tag. After publication it checks the immutable latest release, tag and master, compares authenticated downloads and fetches both public URLs without credentials. A brief propagation delay can cause a 404, so public downloads have bounded retries.

## Publication and recovery

The publish job creates or verifies a numeric Git tag on the tested commit. It verifies both uploaded assets on a draft, checks the tag and master again, publishes, confirms immutability and compares both downloads byte for byte. Generated GitHub source archives are separate from the installation ZIP.

- A failed or incomplete run blocks publication. Inspect `incomplete-validation` when a report is available. Resolve the cause and start a fresh dispatch. The workflow rejects reruns so a previous approval cannot carry over.
- For an interrupted upload, inspect the tag, draft, notes and assets first. A new approved dispatch can resume a matching draft and upload missing files. An unexpected tag, changed metadata, additional asset or different digest stops it. Never overwrite an unrelated release.
- A download or immutability failure after publication leaves a live release. Check both downloads and the repository settings immediately. A matching release can be reverified without a write. If the published bytes are wrong, prepare a corrected version with a new tag.

## Rehearse locally

Use a clean checkout, Python 3.10+, Docker with Compose, Node with Playwright and Chromium, LibreOffice Calc (`soffice`), curl, jq, openssl and Git. Install dependencies outside the checkout. The workflow pins the Playwright package. Set `NODE_PATH` to the external `node_modules` directory. By default, the fixtures use the Chromium build installed for that Playwright version. Set `CHROMIUM_PATH` to the absolute path of an existing compatible Chromium executable to use it for all fixtures.

Check browser startup before a long rehearsal using the same shell and environment you will use for the suite.

```sh
node -e 'require("playwright").chromium.launch({ executablePath: process.env.CHROMIUM_PATH }).then(browser => browser.close())'
```

```sh
python3 -B -m unittest discover -s tools/release -v
python3 -B tools/release/matrix.py --list
python3 -B tools/release/candidate.py --output dist/review-candidate --jobs 3
```

The command above checks a deliberately bumped, committed candidate. To exercise a future version **before** bumping, use an explicit higher version, for example `python3 -B tools/release/candidate.py --rehearse 2.11.1 --output dist/rehearsal-2.11.1` on 2.11.0. Only temporary package snapshots receive synthetic metadata. The upgrade, native block, visitor and publication jobs install those snapshots. Each visitor job first runs [Shows administration acceptance](../tests/compat/ADMIN-BROWSER.md#shows-administration-acceptance) with JavaScript off and on. Both WordPress lines must record `show_management_browser`, `bulk_editing_browser`, `multiple_date_scheduling_browser` and `rescheduling_browser` as true. Both sites must also pass the [timezone checks](../tests/compat/README-timezones.md) and report `timezones_browser` as true. The [international tour workflow](../tests/compat/README-international-tours.md) must also report `international_tours_browser` on both installations. The [draft acceptance test](../tests/compat/ADMIN-BROWSER.md#shared-draft-and-publication-acceptance) must report both `publication_browser` and `draft_management_browser` on each line. Check `publicationWorkflow`, `draftManagement` and `legacyReviewPrivate` for each upgraded site. A CSV review carried over from 2.4.5 must only create a private draft.

The [scheduled announcement check](../tests/compat/ADMIN-BROWSER.md#scheduled-announcement-acceptance) must report `scheduled_announcements_browser` on both WordPress lines. Require `scheduled_announcements` evidence for the administration, permanent deletion and uninstall checks. A successful scheduled save alone cannot prove the public cutoff. Verify the last pre-deadline response and the first fresh response with WP-Cron disabled.

The [30-date tour](../tests/compat/README-publication-tour.md) must pass in `publication-7.0.9` and `publication-7.1.5`. Require the ten stages in `publication_tour` on both sites. The visitor sees one public control through 07:59:59 UTC and 31 performances at 08:00:00 UTC. Both private controls remain hidden. Treat early disclosure, a stale response from the origin or a missing control as a release blocker. Compare a signed-out request at the origin with the deployed page and the subscribed client separately. Follow the [diagnostic and recovery steps](../tests/compat/README-publication-tour.md#diagnose-a-failure) if they disagree.

Require the [22 ticket stages](../tests/compat/README-publication-tour.md#ticket-checks-on-the-same-installation) in `ticket_tour` on both lines. Compare the candidate commit, WordPress version, target, ZIP and manifest digests. Each site must check 660 individual downloads. Reject an early contact, an incorrect destination, a missed revision or a changed control.

Each single-site and network upgrade checks existing clocks, the additive changes through schema 1.11 and the venue form. Check `ticketRecovery` on all four sites. The public legacy ticket link and phone must work before the update, after the rejected ZIP and after retry. The private draft and scheduled date must retain their data and stay hidden throughout. Both are separate from the two draft imports in `reviewRecovery`. It must also report `reviewFingerprintsPreserved` after comparing all 26 show reviews, a bulk destination and a scheduled venue with the published baseline. Other compatibility jobs use the clean checkout. The report is marked `rehearsal`, with no publication bundle or approval fingerprint. Never distribute these files.

Choose a new output directory for each run. The default fetches official core archives and resolves Docker tags once. For local reuse, `--cache DIRECTORY` expects the five exact WordPress tarballs and locally available images. Archive hashes are checked in both modes. Cache the 2.4.5 ZIP and both pinned previous assets under `dist/` or allow the test to download them. Cached files undergo the same digest checks. No local command above writes to GitHub.

**GigPress compatibility** runs **Linux browser and runtime fixtures** on pull requests, pushes to master or main and manual dispatch. The Ubuntu job checks both PHP floor transitions, the public listing with and without JavaScript, the calendar and show listing builders, the native block, Shows administration, visitor filters and the scheduled tour on both WordPress lines, and both spreadsheet formats. A failed fixture fails the job. Inspect its log and use manual dispatch to investigate platform-specific results.

Run `python3 -B tools/release/matrix.py --fixtures` locally for the same checks. This produces no release candidate. The separate **GigPress release** workflow repeats these checks as part of the full matrix and still requires explicit approval for publication. Always run it on a fresh commit after correcting a failure.

The [inventory](../tools/release/matrix.py) preserves the 101 jobs from 2.4.5, adds four PHP 8.6 jobs on the older CI pins and runs 26 supplementary jobs for a total of 131. These cover runner and diagnostic contracts, JavaScript, two fresh first subscriptions, both builders, [native block publishing](../tests/compat/PUBLIC-BROWSER.md#native-wordpress-block), [Shows administration](../tests/compat/ADMIN-BROWSER.md#shows-administration-acceptance), [visitor filters and subscriptions](../tests/compat/PUBLIC-BROWSER.md#visitor-filters-and-subscriptions), updater contracts, ZIP upgrades and the spreadsheet fixtures. Three independent sites cover the original 23-column export, Calc reimport and custom mapping. Two more sites verify the 24-column export and Calc reimport with named timezones and explicit site time. A separate site exercises the 5,000-row limit. PHP 8.2 is used only for the runtime floor transition. Browser cases run after the parallel cells to avoid competing with the archive benchmark.

The full matrix installs the candidate ZIP for the block, visitor and publication jobs on WordPress 7.0.9 and 7.1.5. Each job compares every installed plugin file with the manifest, verifies the runtime and records both artifact digests. The visitor jobs check links after duplication and reordering, signed-out keyboard use without JavaScript, responsive layouts and calendar downloads before and after a show changes. They also trash and restore active, cancelled and sold-out shows together, then verify the edit forms, public statuses, calendar event IDs and sequences. After checking public counts, each visitor job runs [multiple dates acceptance](../tests/compat/ADMIN-BROWSER.md#multiple-dates-acceptance) followed by [rescheduling acceptance](../tests/compat/ADMIN-BROWSER.md#rescheduling-acceptance) on the same installation. It checks three moves, Undo, a second move, one cancellation and two sold-out shows against the original listings and four subscription URLs. The matrix requires the named scheduling, rescheduling and timezone checks across administration, hardening and CSV cases. It compares both spreadsheet digests, requires zero formulas and checks the selected, omitted and invalid rows. A missing job, changed digest or incomplete evidence blocks release.

The [public timezone checks](../tests/compat/README-public-timezones.md) require 66 time and calendar assertions and 17 subscription assertions in every full hardening job. Both installed visitor jobs must report `public_timezones_browser: true`. The browser checks the block, shortcode, related shows and sidebar on a signed-out site. It downloads cancellation files without contacting an external calendar service.

For milestone acceptance, follow the [calendar client instructions](../tests/compat/README-calendar-acceptance.md#run-both-subscribed-clients) before the rehearsal. Replay the earlier four-feed checks, the upgraded twelve-show tour and the scheduled 30-date tour against the same compatibility report. Both clients must pass in Los Angeles and Auckland on both WordPress lines. Keep only the checked observations, report and manifest. Client profiles, personal data and private session files stay outside the repository. The release workflow needs no desktop or user calendar.
