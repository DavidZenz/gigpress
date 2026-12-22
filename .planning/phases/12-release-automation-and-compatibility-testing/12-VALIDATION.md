---
phase: 12
status: planned
nyquist_compliant: true
wave_0_complete: true
---
# Phase 12 validation

Quick feedback uses shell syntax checks, inventory assertions and offline Python tests. Run the entire candidate command against a clean commit before signoff. All release side effects use a test double during development.

- 12-01 (REL-01) — Run the full inventory against pinned runtimes. Run `rtk proxy python3 tools/release/matrix.py --list`.
- 12-02 (REL-02, REL-03) — Build twice and upgrade from the previous release. Run `rtk proxy python3 tools/release/candidate.py --output /tmp/gigpress-review`.
- 12-03 (REL-04) — Require a human review of the tested commit. Run `rtk proxy python3 -B -m unittest discover -s tools/release`.
- 12-04 (REL-05) — Publish only the approved pair and rehearse failures. Run `rtk proxy python3 -B -m unittest discover -s tools/release`.

Confirm reviewer and immutability settings using authenticated readback. Live GitHub approval and immutable publication are reserved for a future dispatch.
