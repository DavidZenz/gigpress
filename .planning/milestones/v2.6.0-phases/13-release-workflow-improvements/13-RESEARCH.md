# Phase 13 · Research

The [2.5.0 baseline](13-BASELINE.md) and [milestone research](../../v2.6.0-research/STACK.md) establish the supported tools. This phase changes maintainer tooling only.

## Findings

- The packaging script reads the plugin version. The candidate entry point separately pins it, the matrix compares literal transitions, and the upgrade suite builds a later synthetic target. Use the plugin as the target and one checked-in previous-release record with independently pinned asset hashes. Keep the 2.4.5 inventory separate.
- Run a genuine manual upload from 2.4.5 to the verified previous release. WordPress must install the exact candidate through its native updater. Compare the installed tree with each manifest, including after a failed download. Reuse the saved settings, CSV review, activation and both UID set comparisons.
- With no production bump, explicitly rehearse newer target versions from clean snapshots. Label simulated results and keep them ineligible for approval. Require strict forward transitions for actual release runs.
- The [latest release link](https://docs.github.com/en/repositories/releasing-projects-on-github/linking-to-releases) works across versioned filenames. A fixed ZIP filename would age with the next release.
- The [deployment review API](https://docs.github.com/en/rest/actions/workflow-runs#review-pending-deployments-for-a-workflow-run) needs the environment ID for a specific run. A read-only check can display the eligible review and verify the resulting status. Preserve both the GitHub UI and explicit CLI submission. Verify public downloads after publication and handle transient propagation failures with bounded retries.

## Validation Architecture

Run offline Python tests on pushes and pull requests. Exercise multiple targets, disagreement between metadata fields, pin mismatches, missing evidence, approval refusal, retries and public readback. Run actionlint, PHP contracts and real browser updates on both supported WordPress lines. Exercise the full matrix with an explicit temporary target. The test report must disclose the rehearsal and must never authorize publication. Update the inventory and rerun qualification when the actual release is prepared.
