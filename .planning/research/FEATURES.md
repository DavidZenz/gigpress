# Feature Landscape

**Domain:** GigPress CSV-import security follow-up
**Researched:** 2026-10-13
**Scope:** Only CR-01 and WR-01, both already implemented in commit `47285be`.
**Evidence confidence:** MEDIUM — findings were verified against primary WordPress, PHP, and OWASP documentation through the web-search provider; the configured confidence classifier assigns verified web-search material MEDIUM.

## Table Stakes

| Feature | Why Expected | Complexity | Notes | Confidence |
|---------|--------------|------------|-------|------------|
| Inert artist-name output in the Artists administration table (SEC-01 / CR-01) | An imported name is untrusted text. WordPress directs plugins to escape text enclosed by an HTML element at the output sink with `esc_html()`. | Low | Preserve the database value; encode only the table-cell representation after the existing text formatting. | MEDIUM |
| Strict optional URL contract at CSV validation (SEC-02 / WR-01) | URL columns labelled as URLs must not store malformed, relative, whitespace-containing, or unsupported-scheme values. OWASP recommends server-side allowlists; PHP documents that generic URL validation alone is too permissive to establish an expected protocol. | Low | The four columns are Artist URL, Venue URL, Ticket URL, and External URL. Blank remains valid. A nonblank value must be absolute HTTP or HTTPS and must survive the accepted-value check unchanged. | MEDIUM |
| Actionable rejection for each invalid URL column | CSV corrections are practical only when the importer says which column caused the rejection and what a user can enter instead. | Low | The rejection needs the row outcome, exact column name, a reason, and a next step that says to enter an absolute HTTP(S) URL or clear that field. | MEDIUM |
| No persistence for a rejected URL row | Validation must happen before related Artist, Venue, Tour, or Show writes so malformed values cannot create partial import state. | Low | This is part of the existing row-validation contract and protects retry behavior. | MEDIUM |

## Differentiators

No differentiators are appropriate for this milestone. The requested work closes two defined security findings while retaining GigPress's existing CSV format and behavior.

## Anti-Features

| Anti-Feature | Why Avoid | What to Do Instead |
|--------------|-----------|-------------------|
| Sanitizing or rewriting stored artist names | It changes imported source data and violates SEC-01's preservation requirement. | Store the original imported name; encode it only when rendering the Artists table cell. |
| Auto-correcting URLs by adding a scheme, trimming, percent-encoding, or otherwise normalizing them | A transformed value is not the imported CSV value and could silently change a destination. | Reject invalid nonblank input with column-specific correction guidance; persist accepted HTTP(S) input exactly as supplied. |
| Allowing non-HTTP(S) schemes, relative URLs, or hostless URLs | The contract requires an absolute HTTP(S) destination. Generic URL filters can accept schemes outside that contract. | Allowlist only `http` and `https`, require a scheme and host, and retain blank optional cells. |
| Client-side-only URL checks | Imported files can reach server-side validation without browser help, and client checks cannot enforce persistence safety. | Validate every record on the server before writes. |
| A broad data cleanup or public-template rewrite | The milestone addresses the named admin-table sink and four CSV columns; expanding it risks established import/export and presentation contracts. | Keep the fix confined to the Artists table display and CSV validation boundary. |

## Feature Dependencies

```text
CSV row decode
  → retain original scalar field values
  → validate the four optional URL columns before persistence
      → rejected row: row/column/reason/next-step feedback; no writes
      → prepared row: persist each accepted HTTP(S) value unchanged
  → Artists administration table escapes the stored artist name for HTML-text output
```

## Acceptance Behavior and Test Cases

| ID | Scenario | Expected behavior | Persistence assertion |
|----|----------|-------------------|-----------------------|
| SEC-01-A | Import an Artist value containing markup such as an image tag with an event handler. | The import may succeed as an ordinary artist name. The Artists table renders the name as text; the literal tag and event handler do not occur as live HTML. | The artist-name column remains equal to the imported string. |
| SEC-01-B | Render an existing imported artist with ordinary punctuation or markup-like characters. | Existing display formatting may run, then HTML-text escaping occurs at the final table-cell output sink. | Reading the stored artist name returns the original imported value. |
| SEC-02-A | Leave each of Artist URL, Venue URL, Ticket URL, and External URL blank. | The row remains valid under the existing optional-field contract. | Blank values retain their established storage behavior. |
| SEC-02-B | Supply `javascript:alert(1)` in Artist URL. | Reject the row before persistence. Feedback identifies `Artist URL` and instructs the user to enter an absolute HTTP(S) URL or clear the field. | No Artist, Venue, Tour, or Show is created or changed for that row. |
| SEC-02-C | Supply a relative value such as `example.test/venue` in Venue URL. | Reject before persistence with `Venue URL`-specific guidance. | No writes for that row. |
| SEC-02-D | Supply `https://` without a host in Ticket URL. | Reject before persistence with `Ticket URL`-specific guidance. | No writes for that row. |
| SEC-02-E | Supply an External URL containing whitespace. | Reject before persistence with `External URL`-specific guidance. | No writes for that row. |
| SEC-02-F | Supply absolute HTTP(S) values across all four columns, including query strings, percent-encoded data, and fragments. | Accept the row without rewriting any accepted URL. | Artist URL, Venue URL, Ticket URL, and External URL storage fields each equal their corresponding CSV cell exactly. |
| SEC-02-G | Re-import an accepted row, then correct and retry a rejected row. | Duplicate/retry outcomes retain their established reporting behavior; URL validation adds no partial related records. | Snapshots before and after a rejected validation remain identical. |

## MVP Recommendation

Prioritize:

1. Verify SEC-01-A and SEC-01-B against the final source: output is inert while stored artist text is unchanged.
2. Verify SEC-02-A through SEC-02-E: every invalid nonblank optional URL is rejected before any persistence and names its own column.
3. Verify SEC-02-F and SEC-02-G: absolute HTTP(S) values round-trip exactly and retries remain clean.

Defer: any new CSV mapping wizard, URL repair feature, broader stored-data remediation, or support for additional schemes. They do not serve either finding and would change the established import contract.

## Sources

- [WordPress: Escaping Data](https://developer.wordpress.org/apis/security/escaping/) — `esc_html()` for HTML text output, escape late, and URL storage/display distinctions. Confidence: MEDIUM.
- [WordPress: `esc_html()`](https://developer.wordpress.org/reference/functions/esc_html/) — HTML-block output escaping behavior. Confidence: MEDIUM.
- [WordPress: `esc_url_raw()`](https://developer.wordpress.org/reference/functions/esc_url_raw/) — database URL sanitization with an explicit acceptable-protocol parameter, distinct from display escaping. Confidence: MEDIUM.
- [PHP Manual: Validation Filters](https://www.php.net/manual/en/filter.constants.validation.php) — `FILTER_VALIDATE_URL` is permissive and needs additional expected-protocol checks. Confidence: MEDIUM.
- [OWASP: Cross Site Scripting Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet) and [Input Validation Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html) — context-specific encoding and server-side allowlist validation. Confidence: MEDIUM.

---

## v1.0 Calendar-Feed Expansion (CAL-01)

**Scope:** A second, public, site-wide iCalendar subscription endpoint and a clearly labelled public link. It contains the full GigPress show history plus future shows. The current upcoming iCalendar endpoint and its links, filters, URL, and shared RSS/iCalendar limit remain unchanged.

**Evidence confidence:** MEDIUM — implementation facts were inspected in the current plugin; subscription behavior was checked against RFC 5545 and current first-party WordPress, Google, Apple, and Microsoft documentation. The configured confidence classifier assigns verified web-search material MEDIUM.

### Table Stakes

| Feature | Why expected | Complexity | Notes | Confidence |
|---|---|---|---|---|
| Separate stable all-dates subscription endpoint | Existing subscribers need the present upcoming feed to keep working, while site owners need one canonical URL for the complete catalog. WordPress supports registering an independent named feed callback. | Low | Choose a new, documented feed name; do not repurpose `gigpress-ical` or make membership depend on a query flag. The all-dates endpoint is site-wide and unfiltered. | MEDIUM |
| Historical and future VEVENTs | CAL-01 requires historical shows as well as bookings. RFC 5545 permits past `VEVENT` instances; it even illustrates a `DTSTART` earlier than the `DTSTAMP`. | Low | Select every non-deleted show in the established chronological order, omitting the current `show_expire >= GIGPRESS_NOW` predicate. Preserve the existing serializer, fields, IDs, status inclusion, and date/time semantics. | MEDIUM |
| Unlimited complete feed by default | A complete archive cannot silently inherit the existing 100-show default or the shared `rss_limit`. | Low | An absent, blank, or zero all-dates limit means no SQL `LIMIT`. This behavior must be explicit in settings help and coverage. | HIGH — directly required by CAL-01 and current source inspection. |
| Independent optional archive cap | Large archives may need a deliberate operational bound without changing RSS or upcoming iCalendar output. | Low | Add one non-negative integer setting used only by the all-dates endpoint. A positive value caps that response; blank/zero restores unlimited. | HIGH — directly required by CAL-01. |
| Clearly distinguishable public subscription link | Visitors need to know which of two iCalendar URLs they are subscribing to. Current base-list templates expose only `iCal` for the upcoming feed. | Low | Add a site-wide link labelled for its scope, such as “All dates iCalendar,” beside the existing upcoming iCal link in the base subscription surface. Keep artist, tour, and venue subscription links on their existing upcoming/filter-specific contract. | HIGH — current template inspection and approved scope. |
| Subscription, not a static export | A subscription must refresh when its source changes. | Low | Keep a public `text/calendar` endpoint that a client can subscribe to; do not describe a downloaded `.ics` snapshot as a subscription. Outlook documents that subscribed iCal calendars refresh while imported files do not. | MEDIUM |

### Meaningful Product Choices

| Choice | Recommendation | Rationale |
|---|---|---|
| Feed identity | Give the all-dates calendar its own endpoint and human-readable calendar name/filename. | A saved subscription should remain identifiable after users add both feeds. |
| Scope | Make the new URL always site-wide. | The approved request says “separate site-wide all-dates feed”; retaining query-filter variants would expand the public contract without a requirement. |
| Link placement | Add the extra link only to the base, unfiltered public subscription template(s), keeping existing filtered artist/tour/venue subscriptions as they are. | The additional link communicates a global archive, while filtered pages continue to mean what current subscribers expect. Theme overrides retain their established control of template output. |
| Optional cap input | A single integer option whose default is unlimited; a positive value caps only the number of past shows. | The setting bounds archive history without omitting any ongoing or future shows and cannot alter the existing `rss_limit` contract. |
| Order when capped | Include the most recent N past shows plus every ongoing and future show, then emit the selected shows in chronological order. | This is the user's approved policy: preserve the complete current/upcoming schedule while allowing owners to bound older history. |
| Client expectation | Promise that the endpoint publishes the archive, not that every calendar app renders every historical item. | iCalendar standardizes the event data, while client retention, refresh cadence, and views are client choices. |

### Calendar-Client Reality: Historical Events

Publishing past `VEVENT` components is standards-compliant. RFC 5545 defines `VEVENT` as a scheduled amount of time and supplies a past-dated example; it does **not** define a required historical-retention or display policy for subscribed clients. The publisher can therefore verify that the all-dates endpoint contains each expected historical event, but cannot truthfully guarantee every subscriber sees the entire archive in every client.

First-party client documentation confirms that this limitation matters:

- Apple says a subscription calendar’s shown events are controlled by its provider, which supports the product design of publishing the full archive but leaves client presentation outside GigPress.
- Google lets users add a public calendar from a URL in the web app. Its Android Calendar help limits local synchronization of past events to one year and directs users to calendar.google.com for older ones. That statement is not a general ICS-subscription guarantee, but it is authoritative evidence that a calendar client can restrict local historical visibility.
- Outlook.com documents web subscriptions as automatically refreshed and warns that refresh may take more than 24 hours; it distinguishes them from a static imported `.ics` file. Its documentation supports testing both a real subscription and a historical-date view, rather than inferring either from a successful download.

**Acceptance limit:** Verify full endpoint membership independently, then perform manual subscription checks in at least Apple Calendar and one web client. Record whether a client loads, retains, and can navigate to past items; treat a client-side retention window, refresh delay, or hidden past-date view as a client limitation unless the feed itself omitted the event.

### Anti-Features

| Anti-feature | Why avoid | Do instead |
|---|---|---|
| Changing `gigpress-ical` from upcoming to all-dates | It changes existing saved subscription behavior and violates the explicit preservation requirement. | Register a second feed and leave every existing upcoming route, filter, and shared limit unchanged. |
| Reusing `rss_limit` for the archive | Its default of 100 silently truncates a feature whose default must be unlimited; changing it would also affect RSS and upcoming iCalendar. | Store and read a separate all-dates cap only in the new endpoint. |
| An implicit fixed past window, pagination, or “latest N” archive | It makes the “all-dates” label false and produces incomplete subscriptions by default. | Return the complete non-deleted archive unless the site owner explicitly sets the independent cap. |
| Per-artist, per-tour, or per-venue archive variants | These are unrequested endpoint and template contracts that multiply testing and theme-override compatibility work. | Provide the single site-wide archive URL requested; retain the current filtered upcoming feeds unchanged. |
| Claiming universal historical display or instant refresh | Subscription clients decide their own refresh, retention, and date-navigation behavior. | Describe the URL as a complete published feed and document observed client behavior as bounded evidence. |
| Rebuilding the iCalendar serializer or adding a calendar service | The existing typed serializer and WordPress feed integration already serve the needed data shape; this feature changes membership and settings. | Reuse the established iCalendar rendering path behind a new feed registration and selection mode. |

### Feature Dependencies

```text
independent all-dates cap setting (blank / 0 = unlimited)
  → second named WordPress feed registration
    → all-dates selector (non-deleted shows; no upcoming-date predicate; optional cap)
      → existing iCalendar serializer
        → stable public all-dates URL
          → labelled base-list subscription link
            → endpoint membership tests + calendar-client subscription evidence
```

### Acceptance Behavior and Test Cases

| ID | Scenario | Expected behavior |
|---|---|---|
| CAL-01-A | Request the established `gigpress-ical` endpoint with its current site-wide and filtered URLs. | Its response keeps the present upcoming-only membership, query filters, ordering, headers, and shared `rss_limit` behavior. |
| CAL-01-B | Request the new all-dates endpoint with shows before, on, and after the existing upcoming cutoff. | The calendar is valid and contains every non-deleted historical and future show in chronological order, using the current `VEVENT` serialization semantics. |
| CAL-01-C | Leave the new cap unset, blank, or zero with an archive exceeding 100 records. | The feed contains the complete archive; it is not truncated at 100 and does not read `rss_limit`. |
| CAL-01-D | Set a positive all-dates past-history cap. | The new endpoint includes the most recent N past shows and every ongoing/future show, in chronological output order; RSS and upcoming iCalendar results are unchanged. |
| CAL-01-E | Use the standard public unfiltered shows listing with subscriptions enabled. | The existing upcoming `iCal` link remains available and a distinct, accurately labelled all-dates calendar link points to the new site-wide URL. |
| CAL-01-F | Render a recognized `gigpress-templates` override or a filtered artist/tour/venue subscription surface. | Existing override resolution and filtered subscription links retain their behavior; no unrequested archive-link contract is imposed on them. |
| CAL-01-G | Subscribe to the all-dates URL in Apple Calendar and a web client, then navigate to known historical dates. | Record loaded items, refresh timing, and historical visibility as observed client evidence. A client limitation is reported separately from feed membership. |

### MVP Recommendation

Prioritize:

1. Add the separate unfiltered all-dates endpoint and retain the existing upcoming endpoint byte-for-behavior where CAL-01 does not intentionally differ.
2. Add and document the independent optional cap with unlimited blank/zero default; prove it does not use or modify `rss_limit`.
3. Add the clear base-list all-dates subscription link and verify the endpoint plus manual historical-date subscription behavior.

Defer: filtered archive feeds, calendar-provider accounts, feed analytics, client-specific workarounds, automatic retention-window detection, and a redesigned subscription UI. They do not advance CAL-01 and would widen public and template compatibility contracts.

### Sources for Calendar-Feed Expansion

- [RFC 5545, §§3.6.1 and 3.8.2.2](https://www.rfc-editor.org/rfc/rfc5545) — `VEVENT` represents scheduled time; its dated examples show past events are valid, and `DTEND` is non-inclusive. Confidence: MEDIUM.
- [WordPress `add_feed()`](https://developer.wordpress.org/reference/functions/add_feed/) — a named callback creates an independent custom feed type. Confidence: MEDIUM.
- [Google Calendar: subscribe to a public calendar by URL](https://support.google.com/calendar/answer/37100) and [Google Calendar Android sync](https://support.google.com/calendar/answer/6261951) — URL subscription workflow and the one-year local past-event sync limit in the Android app. Confidence: MEDIUM.
- [Apple Calendar: subscribe to calendars on Mac](https://support.apple.com/guide/calendar/subscribe-to-calendars-icl1022/mac) — subscription by URL and provider-controlled displayed events. Confidence: MEDIUM.
- [Microsoft Outlook: import or subscribe to a calendar](https://support.microsoft.com/en-us/outlook/import-or-subscribe-to-a-calendar-in-outlook-com-or-outlook-on-the-web) — subscriptions refresh while imported files are snapshots; refresh can take more than 24 hours. Confidence: MEDIUM.
