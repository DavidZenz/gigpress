# GigPress 2.4.1 hardening review

The reliability fixes were verified before the UI work began. The implementation preserves the 1.6 database schema, existing feed URLs, shortcode/PHP interfaces, theme override ownership, CSV columns, permissions, migration recovery and the daily archive cutoff. No deployment or subscriber migration was performed.

## Result and evidence

- Exact seconds, midnight and unspecified-time round trips: [time-roundtrips.json](time-roundtrips.json).
- Existing calendar IDs are frozen. The approved separate stable-ID feed is available for reviewed migration: [migration instructions](../../../calendar-identity-migration.md). Historical compatibility UIDs still contain their original administrator email.
- Actual calendar responses: [regular before](regular_before.ics), [regular after moving/cancelling](regular_after.ics), [stable feed](stable_before.ics). Compare UID, DTSTART, STATUS, SEQUENCE, LAST-MODIFIED and DTSTAMP.
- P1 regression gate: [p1-results.json](p1-results.json). Final runtime hashes: [final-source.json](final-source.json). Final compatibility results are recorded in release-results.json.
- Browser measurements: [ui-observations.json](ui-observations.json). It retains intermediate failed measurements as well as the explicitly named final checks; use the final checks for acceptance.
- Archive timings, query counts and EXPLAIN output: [archive-benchmark.json](archive-benchmark.json).

## UI and accessibility

| Surface | Before | After |
|---|---|---|
| Admin show list, 390 px | 495 px document width; actions offscreen | 390 px document width; actions end at 377 px |
| Other admin widths | No verified intentional mobile layout | 320 / 768 / 1280 px all fit their viewport; visible actions |
| Artist ordering | Drag handle only | Native Up/Down POST controls, keyboard enhancement, saved order, retained focus and live position feedback |
| Cancelled public text | #999 on #f6f6f6, 2.64:1 | #595959 on #f6f6f6, 6.48:1 in the fixture; explicit status near date |
| Show entry | 1,789 px captured desktop form, save at bottom | Optional ticket details use a native disclosure; sticky top save plus bottom action; searchable native selectors; example desktop height 1,295 px |
| Form recovery | Existing linked summary and preserved values | Retained; correction link focused artist_name while Save stayed at 46 px on mobile; final 320 / 390 px forms have no horizontal overflow |
| Public actions | Calendar utilities before tickets/status | Buy Tickets before admission/notes and secondary calendar utilities; cancellation download explicitly labelled; no Google invitation for cancelled shows |
| Public mobile | Good 320 px baseline | 320 px width retained; ticket target measured 45.38 px high |
| CSV workflow | Upload immediately wrote valid rows | Blank template, row review, skipped conflict/duplicate reasons, explicit confirmation/cancellation, focused results |

The browser exercised an empty artist filter/reset, mobile row selection/Copy, native Enter ordering followed by a reload, searchable selections, linked error correction, real file upload to preview and cancellation. The real HTTP regression also confirms the accepted rows and downloads the result.

### Screenshots

| Before | After |
|---|---|
| [Mobile show list](../11-admin-mobile.png) | [390 px](admin-390-after.png), [320 px](admin-320-after.png), [tablet](admin-tablet-after.png), [desktop](admin-desktop-after.png) |
| [Show entry](../01-show-entry.png) | [desktop](entry-desktop-after.png), [390 px](entry-390-after.png), [320 px](entry-320-after.png), [correction focus](entry-correction-after.png) |
| [Artists](../08-artists.png) | [Keyboard order and feedback](artist-keyboard-after.png) |
| [Public desktop](../09-public-desktop.png), [mobile](../10-public-mobile.png) | [Desktop](public-desktop-after.png), [320 px](public-320-after.png) |
| [Import/export](../07-import-export.png) | [Import review](import-preview-after.png) |

## Import contract

The standard UI accepts up to 2 MB / 5,000 rows for review. It removes the owned PHP upload after parsing. Preview checks do not create shows, artists, venues or tours. It classifies each row, including duplicates within the file and conflicting venue details.

Only Ready rows enter the private, user/site-bound review. The opaque confirmation token is stored hashed, expires after 15 minutes, and is consumed using compare-and-delete before writes. A new review replaces the previous one. WordPress cron removes expired payloads when cron runs; expiration is also enforced synchronously. Changing the site timezone requires a new preview. Confirmation repeats capability, related-post, date, duplicate and venue checks against current data. Existing shows are never overwritten. Partial storage failures retain the existing retry/reuse behavior; re-upload the source to retry.

The direct authenticated import function/action remains available for API compatibility and still follows the existing guards. The normal UI uses review. Column mapping, overwriting conflicts and rejected-row downloads are deferred; users correct skipped rows in the source CSV.

## Performance

MariaDB 11.4.5, warm database, 100 artists, one venue, 5% future shows, five measured component runs after warmup. Concurrent compatibility jobs can affect absolute timings; these are local component timings, not HTTP latency promises.

| Shows | Old full-row preview | Count-only preview | Retained allocation, old / new |
|---:|---:|---:|---:|
| 1,000 | 4.24 ms, 2 queries | 1.39 ms, 1 query | 1.24 MB / 1.2 KB |
| 10,000 | 43.13 ms, 2 queries | 6.96 ms, 1 query | 12.41 MB / 1.2 KB |
| 50,000 | 233.12 ms, 2 queries | 26.93 ms, 1 query | 61.78 MB / 1.2 KB |

The initial 50k legacy comparison exhausted the normal 128 MB process. Only the explicit comparison benchmark raises its limit to 512 MB; production settings and routine hardening checks keep their normal limit. Artist visible/dependency counts now use one aggregate query for the whole page, including at 100 artists, rather than two queries per artist. Trash remains a deletion dependency. A subsequent preview reflects a show mutation immediately; no application count cache is introduced.

Candidate indexes tested only in the disposable database:

| Query at 50k | No index | Candidate | EXPLAIN rows after |
|---|---:|---:|---:|
| Artist visible count | 7.12 ms | 0.14 ms | 455 |
| Artist dependencies | 5.86 ms | 0.09 ms | 500 |
| Upcoming page | 8.43 ms | 3.10 ms | 2,500 |
| Artist upcoming page | 9.29 ms | 1.46 ms | 455 |

The tested indexes were (show_artist_id, show_status, show_expire) and (show_expire, show_status). Build time was 146.65 ms locally. Full-scan plans became range/ref or index-only plans, with filesorts still present for ordered pages. The test removes both indexes afterward.

**Automatic index migration is deferred.** These plans support a separate schema migration, but production row distribution, table size, engine and DDL locking time were not supplied. This patch keeps the established schema and upgrade journals intact. Large CSV downloads still materialize rows; streaming download selection is also deferred. The count-only preview improvement is shipped independently.

The new calendar metadata cache is released page by page. At the normal 128 MB limit, the 50k identity snapshot took 50.85 s and the 45,454-event stream took 46.23 s, with a process peak of 98.04 MB. This is bounded memory, not a low-latency feed. Schedule first initialization on staging/maintenance with sufficient request time; initialization is restartable, and mutations/feed success fail closed until identity preservation succeeds. Back up the UID options with the shows.

## Disposition of all 15 audit findings

| ID | Disposition |
|---|---|
| F01 seconds/sentinel | Fixed with shared exact comparison and round trips |
| F02 identities/cancellations | Compatibility IDs frozen; stable non-personal feed added; subscriber migration and real-client review remain operational work |
| F03 Google all-day boundaries | Fixed shared exclusive-end dates and HTTPS |
| F04 structured data | Unknown-time date-only and timezone offsets fixed; numeric amount/currency fields, individual event pages and Rich Results validation deferred because free-text prices cannot be safely inferred |
| F05 mobile admin | Fixed paired labels, wrapping filters, visible row actions at all four widths |
| F06 keyboard ordering | Fixed native controls, guarded persistence, focus and live feedback |
| F07 contrast | Fixed bundled cancelled text; production-theme verification still required |
| F08 show entry | Searchable selectors, required markers, grouped optional details, wider fields and sticky saves implemented; public preview and broader settings redesign deferred |
| F09 ticket hierarchy | Fixed bundled listing CTA/status/calendar order and cancelled action copy |
| F10 irreversible deletion | Fixed in the subsequent local [permanent-delete follow-up](../permanent-delete/REPORT.md): POST-only review/confirmation, exact snapshots, dependency/recovery guards and atomic verified deletes. The preceding ZIP remains historical. |
| F11 archive performance | Batched counts, count-only previews, bounded calendar metadata and measured plans implemented; automatic indexes, CSV streaming and bootstrap-probe reduction deferred |
| F12 legacy scope | Exact admin enqueue detection and deprecated screen-icon removal implemented; public asset detection and generic global renaming deferred to preserve PHP/widget/override integrations |
| F13 CSV review | Template and guarded row review implemented; mapping/rejected-row download deferred |
| F14 timezone/end-time model | Existing site timezone and cutoff documented and tested; per-venue timezone, independent end time and archive cutoff migrations deferred as data-model changes |
| F15 publishing block | Server-rendered block/setup checklist deferred as a separate authoring feature; existing shortcodes/widgets/PHP remain supported |

## Compatibility limits and release review

Real calendar-client refresh/duplicate handling, a production theme/site, a screen-reader session, actual disabled-JavaScript browser execution and real mobile devices were not verified. The tests cover native no-script HTML controls and custom template ownership, which do not substitute for those sessions. Google date semantics follow [Event documentation](https://developers.google.com/search/docs/appearance/structured-data/event) and [Calendar exclusive ends](https://developers.google.com/workspace/calendar/api/v3/reference/events); rich-result eligibility is not claimed.

The reserved 00:00:01 value cannot represent actual midnight plus one second. Ambiguous fall-back clocks retain PHP's deterministic choice; the schema cannot select the first/second occurrence. No duration or venue timezone is invented. Existing published IDs lost before this snapshot cannot be reconstructed. Custom body templates retain their own action hierarchy; inspect them on staging.

No production data was used. Owned loopback fixtures and volumes were removed. Unrelated pre-existing planning/working files were left untouched. Review the patch and the migration instructions before any deployment or subscription changes.
