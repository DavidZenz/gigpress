---
phase: 12
status: passed
nyquist_compliant: true
wave_0_complete: true
---
# Phase 12 validation

Quick feedback uses shell syntax checks, inventory assertions and offline Python tests. The full candidate command ran on a clean checkout of `3c95baf`. Publication uses an in-memory GitHub substitute during development.

- 12-01 (REL-01) — Run the full inventory against pinned runtimes. Run `rtk proxy python3 tools/release/matrix.py --list`.
- 12-02 (REL-02, REL-03) — Build twice and upgrade from the previous release. Run `rtk proxy python3 tools/release/candidate.py --output /tmp/gigpress-review`.
- 12-03 (REL-04) — Require a human review of the tested commit. Run `rtk proxy python3 -B -m unittest discover -s tools/release`.
- 12-04 (REL-05) — Publish only the approved pair and rehearse failures. Run `rtk proxy python3 -B -m unittest discover -s tools/release`.

Confirm reviewer and immutability settings using authenticated readback. Live GitHub approval and immutable publication are reserved for a future dispatch.

## Results

The [125 jobs](12-RESULTS.json), ten offline tests, two workflow lint checks, Linux file-mode check and [controlled release](12-REHEARSAL.md) passed. Local validation used cached official images and verified archives with five workers, then the four serial browser jobs. GitHub-hosted dispatch remains separate. Two exploratory 7.1.5 login timeouts preceded the successful isolated tests and clean final run.
