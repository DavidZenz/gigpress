# Phase 29 · Publication Controls

December 28, 2026 · Decisions approved December 29 · [Requirements](../../v2.10.0-REQUIREMENTS.md#publication-controls) · [Roadmap](../../v2.10.0-ROADMAP.md#phase-29-publication-controls) · [Measurements](29-BASELINE.json)

## Starting point

[GigPress 2.9.0](https://github.com/DavidZenz/gigpress/releases/tag/2.9.0) shipped at `e43f6035da789a880cbdb255d1f4cf8555629ffa`. The [approved run](https://github.com/DavidZenz/gigpress/actions/runs/52286577011) passed 129 jobs. Independent downloads matched the [upgrade pin](../../../../tools/release/baseline.json). The ZIP passed its integrity check. All 143 plugin files matched the manifest, the released commit and the installed copies.

| Public asset | Bytes | SHA-256 |
| --- | ---: | --- |
| [ZIP](https://github.com/DavidZenz/gigpress/releases/download/2.9.0/gigpress-2.9.0.zip) | 638,892 | `153ce45ff2477e85c0682221459209501aec38ddf9509bf12685e1311bdaf330` |
| [Manifest](https://github.com/DavidZenz/gigpress/releases/download/2.9.0/gigpress-2.9.0.manifest.json) | 14,450 | `fa200fe8735997d666d97d9d5885049bfb76eb913dbc77a1e779a248b8e722e7` |

The release tools confirmed the latest stable baseline and passed 45 offline tests. The plugin remains at 2.9.0 with schema 1.7. The following measurements concern that release. They establish what must change and what must survive the upgrade.

## What a contributor can publish today

The [default management setting](../../../../admin/db.php) is `edit_posts`. On these fresh sites the subscriber lacked it and the contributor, author, editor and administrator had it. Only the last three had `publish_posts`. The [show handler](../../../../admin/handlers.php) checks management access for the show and checks the post type's publish capability when creating a linked article.

A contributor saved an active performance for May 6, 2032 at 20:00 in Vienna with a new related article. The article stayed in draft. A signed-out visitor could see the show immediately. Every combination returned the following results with the subscription links switched off.

| Signed-out request | Response | Observed show or article |
| --- | --- | --- |
| Linked draft article | 404 | No article text |
| Shows shortcode and Shows block | 200 each | The venue appeared in the listing and the JSON-LD script in each page |
| Sidebar renderer | 200 | The venue appeared in the sidebar |
| RSS | 200 | One matching item by show GUID |
| Upcoming, all-dates and stable calendars | 200 each | One matching event among 27 in each response |
| Filtered artist calendar and individual download by ID | 200 each | One matching event in each response |

The six unchanged feed and download requests all returned 304 when sent again with their ETag. Hiding subscription links changes what is offered on the page. It leaves the feed responses themselves available.

## What an author can publish today

On a second clean site for each combination, an author created two performances and requested a new related post for each.

| Performance | Post timing | Stored post | Signed-out article | Listing and all-dates calendar |
| --- | --- | --- | --- | --- |
| Sold out | Now | `publish` | 200 with the related performance and JSON-LD | Visible, one `CONFIRMED` event |
| Cancelled | On show day | `future` | 404 with neither performance marker | Visible, one `CANCELLED` event |

The all-dates calendar contained 28 events including the 26 controls. A separate [filtered calendar](../../../../lib/calendar-selection.php) for a valid artist with no shows returned 200, no events and the artist's name. An empty calendar can carry useful public information. Test a new entity created exclusively for a draft separately from an already public artist whose calendar happens to be empty.

## Method and limits

- Each test used WordPress 7.0.9 and 7.1.5 crossed with PHP 8.3.38, 8.4.29, 8.5.14 and 8.6.1 on MariaDB 11.4.5. Both scenarios agreed across all eight combinations. The [JSON](29-BASELINE.json) stores the common results once with a comparison for each pair of versions, image IDs and archive hashes.
- Use the [isolated update environment](../../../../tests/compat/updates/compose.yaml), install the verified ZIP and seed 26 upcoming controls with the [browser bootstrap](../../../../tests/compat/browser-bootstrap.php). Set Europe/Vienna, enable structured data, hide subscription links, insert related shows after the article and use a feed limit of 100.
- For the contributor, call the [existing WordPress entry fixture](../../../../tests/compat/administration-entry.php) as that user. Select a new article for immediate publication, use the test venue and set 20:00. Publish separate test pages with the all-scope shortcode and block, artist grouping off. A fixture shortcode calls `gigpress_sidebar` with all dates and a limit of 100.
- Request those pages without cookies. Request `gigpress`, `gigpress-ical`, `gigpress-ical-all`, `gigpress-ical-stable` and `gigpress-ical-filtered` with the artist ID for the last route. Repeat `gigpress-ical` with the show ID. Compare RSS GUIDs and unfolded calendar events with the saved show. Repeat with `If-None-Match`.
- For the author, use fresh control data with two unique venue markers and the timing choices above. Request both article URLs, the listing and all-dates feed. Query a separate unbooked artist. In the JSON, `now` and `show` refer to the two post timing choices. The sidebar check uses the venue marker because that template has different markup from a listing row.
- The fixtures invoked the installed save handlers with real WordPress users and nonces. Anonymous requests went over loopback HTTP. They did not exercise the browser form, simulate a future deadline, test an external cache or upgrade to a new plugin. All measured sites, their volumes and their networks were removed after use.

## Decisions after the baseline

The organizer approved these four recommendations on December 29. See the [phase context](29-CONTEXT.md).

| Question | Recommendation | Reason |
| --- | --- | --- |
| What should the main Save action do? | Default new shows to **Save draft**. Give publishers a distinct **Publish now** action. Label edits to a live show **Update public show**. Keep migrated shows as they were. | Pressing Enter while preparing a tour should never announce it. Editors can still publish in one deliberate action. |
| Who can publish or change public information? | Keep the configured GigPress management threshold for the shared draft workspace. Require that access **and** `publish_posts` for public changes, including imports, restoration and shared edits that affect live dates. | On default sites contributors can prepare dates and publishers can release them. A stricter site setting still applies. This changes contributor access to live edits and needs an upgrade notice. |
| Can a public show become a draft again? | Keep published dates public through edits, sold-out changes and cancellation. Use Trash for removal and restore the prior visibility on authorized Undo. | Corrections and cancellations keep the original event identity. Removing a listing cannot recall an event already downloaded. |
| What happens to a related article? | Create a requested article as a WordPress draft when saving a private show. Leave it in draft when the show goes live. Leave existing posts untouched. Retain the permitted timing options when explicitly creating a new article alongside a live show. | Neither editing a show nor scheduling its announcement should independently release a story. |

[Phase 29](../../v2.10.0-ROADMAP.md#phase-29-publication-controls) owns the publication rule for all paths. Phase 30 adds the private review and import workflow. Phase 31 adds scheduling. Phase 32 verifies the installed package and the [subscriber experience](../../../../docs/calendar-identity-migration.md).
