# Phase 09 implementation research

**Date** 2026-12-21 · **Baseline** 2.4.5 · [Decisions](09-CONTEXT.md)

## Integration points

- **D-01** · Register `gigpress-ical-filtered` as a separate feed via `add_gigpress_feeds()`. Generate query-form URLs with the selectors in artist, tour, venue order. Existing all-dates and UUID feeds deliberately ignore those parameters. No change to discovery, templates, stored settings or schema.
- **D-02** · Look up current names by ID even when no events match. Format names at read time. Append the selection to a custom title, or insert it between the site name and “All dates”. Escape the text once in each output format. WordPress shortcode processing drops unrecognized attributes, so check filter intent before applying defaults.
- **D-03** · Require a nonempty selection of strict positive IDs. Reject unknown or malformed selectors. Check the original HTTP query for duplicate keys because PHP collapses them. Resolve each entity through prepared reads in `gigpress_feed_rows()`. A tour can persist with `tour_status = 'deleted'`. Require an active row. Separate missing results from database exceptions. Keep error bodies free of calendar bytes and validators.
- **D-04** · Pass the selected rows to the existing all-dates renderer. Its state uses the same `all_uid` and revision across subscriptions. A change of selection alone must not alter a revision. The UUID endpoint still sets the stable flag separately.

## Query and compatibility

Use one set of equality conditions in both the latest-ended subquery and the outer membership test. Leave the keyset cursor outside the subquery. Keep the existing 100-row page, inclusive end-date boundary and tie breakers. Reuse the conditional response hooks for HEAD and revalidation. The shipped allowlist covers PHP files under `lib/`. The older codebase map predates the release docs and tooling, so these points were checked against current sources.

## Validation Architecture

Extend the existing `ical-all-contract` case with an isolated fixture. It runs both standalone and inside the public matrix without changing case inventory. Check all seven dimensions or combinations, a conflicting newer history, tied pages, revisions, names and invalid requests over HTTP using the independent parser. Exercise database failures with the existing disposable test fixture. Compare with [the three baseline cases](09-BASELINE.md) and check both supported WordPress lines.

See [milestone architecture](../../v2.5.0-research/ARCHITECTURE.md) for the worked cap example and [the identity contract](../../../../docs/calendar-identity-migration.md) for UID and revision expectations.
