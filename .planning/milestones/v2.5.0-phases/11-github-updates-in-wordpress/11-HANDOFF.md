# Phase 10 handoff to GitHub updates in WordPress

[Phase 10](../10-calendar-subscription-management/10-VERIFICATION.md) passed. Phase 11 is ready for discussion. Its [five requirements](../../v2.5.0-REQUIREMENTS.md#github-updates-in-wordpress) cover update notices, administrator installation, verification before replacement, preservation and manual recovery.

- The last published plugin is 2.4.5. Plan a manual first update and a controlled subsequent WordPress update. Keep the existing plugin directory and entry file.
- The builder stores no new settings. Preserve saved feed titles and limits, current subscription URLs and event IDs. The [calendar assertions](../../../../tests/compat/administration-calendar.php) compare preview counts and shortcode targets with live downloads. The [browser checks](../../../../tests/compat/ADMIN-BROWSER.md#calendar-builder-acceptance) cover settings isolation.
- Agree on release asset names, version and checksum metadata with Phase 12 before implementing the updater. See the [milestone research](../../v2.5.0-research/ARCHITECTURE.md).

No updater decisions have been recorded yet.
