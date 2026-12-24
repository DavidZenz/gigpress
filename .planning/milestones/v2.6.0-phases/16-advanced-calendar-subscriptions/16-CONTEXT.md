# Phase 16 — Advanced Calendar Subscriptions

Decisions approved on 2026-12-24. Covers ICAL-07, ICAL-08 and FEED-05 through FEED-07.

## Decisions

- **D-01:** Match any selected artist, any selected venue and any selected tour. Require every populated category. Include each show once. Keep Upcoming shows single-select. Preserve a valid empty result. Never fall back to all shows after invalid input.
- **D-02:** Store sorted, unique IDs in shareable all-dates URLs and shortcodes. The filters remain fixed as matching shows change. Preserve legacy routes, UIDs, history limits, ongoing dates, revisions and cancellations.
- **D-03:** Private per-user, per-site named presets hold only a selection. Allow explicit save, reopen, update, rename and removal. Previously published links survive all preset changes.
- **D-04:** Extend Settings → Feeds with searchable checkboxes, selected summaries, reset, counts, samples, matching copyable URL and shortcode. Preserve keyboard, manual copy and JavaScript-disabled paths.

## Boundaries

Keep the published version at 2.5.0. Use the existing 125-job rehearsal and pinned baseline for a temporary 2.6.0 candidate. No release, live preset URLs or new dependency. See [handoff](16-HANDOFF.md).
