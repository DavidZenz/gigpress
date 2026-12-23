# Phase 13 · Release workflow baseline

Checked 2026-12-23. Discussion is open. The scope is REL-06 through REL-09 and UPD-06 in the [requirements register](../../REQUIREMENTS.md).

## Published starting point

The [2.5.0 release](https://github.com/DavidZenz/gigpress/releases/tag/2.5.0) is immutable. The [approved run](https://github.com/DavidZenz/gigpress/actions/runs/51136376935) validated and published commit `3d6fb67aa48a3c1d88a4af0efb1e77a61e201db6`. The two public downloads matched the reviewed files on December 23.

| File | Bytes | SHA-256 |
| --- | ---: | --- |
| gigpress-2.5.0.zip | 524926 | `863066cca68e72feacc05abde8cfe2cc8d2f2b8bc3f10a0ad951bf410318edec` |
| gigpress-2.5.0.manifest.json | 10908 | `e048e54edd7b7e37718043eb31c9f918ea5de268a7f5942428fc95adf1e80f1b` |

## Checks at milestone start

- `python3 -B -m unittest discover -s tools/release -v` passed all 12 offline tests. The two clean builds matched.
- `python3 -B tools/release/matrix.py --list` listed 125 distinct jobs. This checked inventory only.
- Revalidated the saved 2.5.0 review bundle with `candidate.bundle_digest` using the published commit. The five-file digest was `2e2928a3d3c23473a5b96214750da902ff18d698c0406dbefa02143bf05ecee0`. The saved report contained 125 passing jobs and four preserved installations, each with 52 calendar IDs.
- The previous matrix tested WordPress 7.0.9 and 7.1.5, each in single-site and network mode for upgrades. It installed the 2.5.0 candidate manually over 2.4.5, then used WordPress for a simulated 2.5.1. A direct native update from published 2.5.0 to an actual later candidate still needs evidence.

## What to preserve

The [previous approval decisions](../../milestones/v2.5.0-phases/12-release-automation-and-compatibility-testing/12-CONTEXT.md) require a fresh manual dispatch, exact reviewed bytes, a protected release job, explicit maintainer approval and verified immutable publication. The [WordPress updater decisions](../../milestones/v2.5.0-phases/11-github-updates-in-wordpress/11-CONTEXT.md) preserve user preferences, installation paths, manual recovery and site data.

## Open choices

| Area | Observation | Recommendation for discussion |
| --- | --- | --- |
| Release preparation | Candidate, matrix and upgrade fixtures repeat version literals. | Read the target from plugin metadata, pin previous assets in one record and run automatic consistency checks. Keep version changes deliberate. |
| Download links | The [README](../../../README.md) still directs readers to 2.4.5. | Make the main link follow the latest stable release page and explain which ZIP to choose. Keep historical links where the version matters. |
| Upgrade evidence | The native success case currently installs a simulated target. | Retain the 2.4.5 manual bridge and test a native 2.5.0 upgrade using the exact candidate ZIP in isolated sites. Distinguish rehearsals from qualification. |
| Approval and recovery | CLI approval succeeded after the UI attempts left no recorded approval. | Document both paths. Check the run, commit, environment and reviewer before approval, then verify the review, job, tag and both public downloads. |

See the [research findings](../../research/SUMMARY.md) and [release guide](../../../docs/releasing.md). No version bump, dispatch, repository setting change or public release is part of this baseline.
