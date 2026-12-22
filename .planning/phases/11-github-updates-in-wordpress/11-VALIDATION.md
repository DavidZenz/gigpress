---
phase: 11
slug: github-updates-in-wordpress
status: planned
nyquist_compliant: false
wave_0_complete: false
created: 2026-12-22
---

# Phase 11 validation strategy

| Plan | Requirements | Required checks |
| --- | --- | --- |
| 01 | UPD-01, UPD-03 | Stable compatible offers, exact identity, no unrelated callbacks, cache and forced refresh, malformed metadata, unavailable hosts and rate limits. |
| 02 | UPD-01, UPD-02, UPD-03 | Native details and updates, altered release, wrong ZIP layout, version and checksum, cleanup and safe retry. |
| 03 | UPD-02, UPD-04, UPD-05 | Manual 2.4.5 upgrade and controlled next release in isolated sites, permission checks, single-site and network activation, database snapshots, public calendars and documentation. |

Use the WordPress updater fixture, existing preservation checks, syntax checks and the public and administration regressions. Use no live release to demonstrate an upgrade.
