# Phase 15 handoff to advanced calendar subscriptions

Start with [ICAL-07, ICAL-08 and FEED-05 through FEED-07](../../v2.6.0-REQUIREMENTS.md#advanced-calendar-subscriptions), the [roadmap criteria](../../v2.6.0-ROADMAP.md#phase-16-advanced-calendar-subscriptions) and the [milestone research](../../v2.6.0-research/SUMMARY.md).

- The [selection code](../../../../lib/calendar-selection.php), [builder](../../../../admin/calendar-builder.php) and [renderer](../../../../output/ical.php) currently support existing subscription links. Discuss how multiple artists, venues and tours combine and how a saved preset affects URLs shared before it was edited or removed. Preserve event identities, cancellations and history rules.
- Keep the preview count, generated URL, shortcode and anonymous feed consistent. Extend the [browser](../../../../tests/compat/calendar-builder.cjs) and [public feed](../../../../tests/compat/public-feeds.php) cases, including keyboard use and JavaScript disabled.
- The [Phase 15 evidence](../15-import-profiles-and-conflict-management/15-VERIFICATION.md) covers profiles, partial selection, private reports and corrected retries. Preserve the [three-site transfer](../../../../tools/release/spreadsheet.py), [selection at capacity](../../../../tests/compat/selection-csv.cjs) and [pending review on upgrade](../../../../tests/compat/updates/site.php). Run the capacity test on its own disposable site.
- Run the full integrated rehearsal in Phase 16 against the published 2.5.0 baseline. Keep the temporary candidate separate from publication and retain the existing approval workflow.

Phase 16 decisions are open.
