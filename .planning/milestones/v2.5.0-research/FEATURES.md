# Feature research for GigPress 2.5.0

The comparison baseline is the [2.4.5 user guide](../../../README.md), the [calendar migration guide](../../../docs/calendar-identity-migration.md) and the [previous release evidence](../../../docs/audits/2.4.5-validation.json). The following scenarios turn the approved scope into observable behavior. Open choices are proposals for discussion.

## Phase 09 — Filtered subscriptions

A label publishes a calendar for one artist. A venue publishes only its own events. A tour page links to the whole tour. Each subscriber needs the matching archive plus every matching ongoing and future show.

- A history cap of two gives the artist their two most recently ended shows, even when ten other artists have played more recently. A multi-day performance stays current through its end date.
- Moving an event to a different venue changes membership. A cancellation keeps the event in scope and changes its status. These are different edits. Keep the existing identity for each retained event, consistent with [RFC 5545 UID](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.8.4.7) and [event status](https://www.rfc-editor.org/rfc/rfc5545.html#section-3.8.1.11).
- Shortcodes let owners place links in content. The site-wide default, opt-in UUID migration feed, existing upcoming selections and theme templates retain their previous behavior.

**Decisions to discuss** — One selector per link or combined filters, how subscribers recognize a filtered calendar, and what they see for an empty selection or a removed entity. A malformed filtered request must never silently become the entire catalog.

## Phase 10 — Subscription management

An administrator chooses the scope, previews the actual matching count and copies a public URL. A clear label distinguishes upcoming shows from all dates. The count includes the applicable limit. Changing a preview neither changes the saved limits nor publishes extra footer links. A stale response must never pair one selection's count with another selection's URL.

Test with a keyboard, a narrow viewport, long names, no matches and rejected clipboard access. Preserve the existing manual copy fallback. A visible message should also be announced without moving focus unnecessarily, in line with [W3C status message guidance](https://www.w3.org/WAI/WCAG22/Understanding/status-messages.html).

## Phase 11 — WordPress updates

The [2.4.5 header](https://github.com/DavidZenz/gigpress/blob/2.4.5/gigpress.php) declares the repository as its Update URI. The plugin does not yet supply release metadata to WordPress. Document the first manual ZIP upgrade to 2.5.0. Test the subsequent built-in update with a controlled newer fixture on an isolated site.

The Plugins screen should offer a newer eligible stable version, show its release information and allow an authorized administrator to install it. Confirm the ZIP comes from the intended release and matches its digest. Show a recoverable error if validation fails. Keep manual ZIP installation available. Use the [WordPress updater](https://developer.wordpress.org/reference/functions/wp_update_plugins/) and [GitHub releases API](https://docs.github.com/en/rest/releases/releases#get-the-latest-release).

## Phase 12 — Repeatable releases

The maintainer should see which commit passed the complete matrix, the exact ZIP checksum, upgrade evidence and proposed notes before approving publication. The release must carry the same ZIP. The [existing workflow](../../../.github/workflows/compatibility.yml) runs six jobs. The 2.4.5 release additionally required a broader local suite, a rebuild, ZIP replacement and a download comparison. Rehearse a withheld approval, a failing job and a checksum mismatch without publishing a real release.

## Scope and dependencies

The Phase 10 preview depends on Phase 09 selection rules. Phases 11 and 12 share one asset naming and integrity contract. Align the two before writing the updater. CSV field mapping and event operations remain deferred. Calendar refresh timing, display and deduplication are client behavior. Record observations for tested clients without promising identical results elsewhere.
