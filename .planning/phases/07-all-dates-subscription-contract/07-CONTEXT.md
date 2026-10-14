# Phase 7: All-Dates Subscription Contract - Context

**Gathered:** 2026-10-14  
**Status:** Ready for planning

<domain>
## Phase Boundary

Provide a separate, publicly fetchable, site-wide iCalendar feed containing historical, ongoing, and future non-deleted shows for integrations such as the label website. Site owners find a selectable feed URL with a Copy button beside GigPress's existing subscription settings, and can give the all-dates calendar a separate title. The feed is advertised in page metadata when the existing “Make the GigPress RSS feed discoverable” setting is enabled.

Do not add an all-dates link to the bundled public show-list footer. Site owners may opt in to a visible link by placing the new shortcode where they want it; it renders independently of the existing “Show RSS and iCalendar subscription links” checkbox. Keep that checkbox's current behavior for existing subscriptions. Preserve the legacy `gigpress-ical` route, its upcoming-only membership, filters, and shared RSS/iCalendar limit. Phase 8 owns the independent history cap and stable calendar-event semantics.

This records the user's decision to replace the current roadmap's default visitor-facing link criterion with an integration-oriented URL and an opt-in shortcode. Planning should align the Phase 7 acceptance criteria with this decision.
</domain>

<decisions>
## Implementation Decisions

### Feed access and discovery
- **D-01:** Keep the all-dates iCalendar endpoint publicly fetchable for use by external integrations such as the label website. The feed URL is public, not a private or access-controlled integration credential.
- **D-02:** Do not display an all-dates link in the default public show listing. Allow the feed to be advertised through page metadata, following the existing “Make the GigPress RSS feed discoverable” (`rss_head`) setting.
- **D-03:** Preserve the existing “Show RSS and iCalendar subscription links” (`display_subscriptions`) behavior for current subscriptions. That checkbox does not hide the all-dates URL in admin, disable all-dates feed discovery, or suppress a shortcode that the owner manually places.

### Admin URL and calendar title
- **D-04:** Show the all-dates feed URL beside the existing subscription controls in GigPress settings. Provide both a selectable URL field and a Copy button, and keep the admin URL available regardless of `display_subscriptions`.
- **D-05:** Give the all-dates calendar a separate site-owner-configurable title beside its URL. Its default is the WordPress site title followed by “All dates”; the default follows later site-title changes until the owner customizes it. The existing upcoming calendar title remains unchanged.

### Optional public placement
- **D-06:** Provide a WordPress shortcode that site owners can place on a chosen page to render an all-dates iCalendar link. Do not add this link to the default show-list template. The shortcode renders whenever manually placed, regardless of `display_subscriptions`, and its default link text is “Past and upcoming shows.”
- **D-07:** Leave custom templates under the site owner's control. The shortcode is the opt-in mechanism; preserve existing template override behavior and do not automatically inject the all-dates link into custom or bundled footers.

### Legacy subscription contract
- **D-08:** Register a separate all-dates feed route. Do not change the existing `gigpress-ical` route, upcoming-only membership, artist/tour/venue filters, or shared RSS/iCalendar limit.

### the agent's Discretion
- Choose the new feed slug and construct its canonical URL using established WordPress feed conventions.
- Choose the shortcode tag name, accepted attributes (if any), link markup, safe output escaping, and Copy-button behavior/fallback.
- Choose how to represent the default calendar title so it follows the WordPress site title until the owner changes it.
- Reuse the established feed-discovery setting while preserving its stored option key and existing upcoming-feed behavior.
- Keep the Phase 7 implementation limited to CAL-01; Phase 8 owns the past-history cap, event identity, cancellation, and complete bounded retrieval behavior.

</decisions>

<canonical_refs>
## Canonical References

**Downstream agents MUST read these before planning or implementing.**

### Scope and requirements
- `.planning/ROADMAP.md` — Phase 7 goal and CAL-01 success criteria. Its current criterion for a link in each unfiltered public listing is superseded by the decisions in this context; planning should align the acceptance criteria.
- `.planning/REQUIREMENTS.md` — CAL-01 feed/link requirement and the CAL-02/CAL-03 Phase 8 boundary.
- `.planning/PROJECT.md` — v1.0 all-dates feed objective and established compatibility constraints.

### Prior publishing decisions
- `.planning/milestones/archived-20261013-phases/04-public-publishing/04-CONTEXT.md` — D-12 legacy subscription placement, settings, endpoints and filters; D-14 custom-template ownership and override contract.

### Current feed, settings, and template code
- `gigpress.php` — Feed registration, existing RSS discovery metadata, settings defaults and public shortcode registration.
- `output/ical.php` — Existing upcoming-only iCalendar query, serialization, title and filter behavior.
- `admin/settings.php` — Existing Feeds settings group, `rss_head`, `display_subscriptions`, `rss_title`, and `rss_limit` controls.
- `templates/shows-list-footer.php` — Existing visitor-facing RSS/iCalendar links and their `display_subscriptions` gate; this template is an override surface.
- `output/gigpress_shows.php` — Existing WordPress shortcode conventions for public GigPress output.

### Regression harness
- `tests/compat/public-feeds.php` — Existing RSS and iCalendar route/output checks.
- `tests/compat/administration-settings.php` — Existing settings and feed-discovery metadata checks.
- `tests/compat/public-publishing.php` — Existing public publishing and template-override coverage.

No external specifications or user-supplied documents were introduced in this discussion.
</canonical_refs>

<code_context>
## Existing Code Insights

### Reusable Assets
- `gigpress.php` already registers WordPress feeds with `add_feed()`, emits GigPress RSS discovery metadata from `gigpress_head()`, and registers public shortcodes. These are the natural integration points for the separate route, discovery entry, and optional link.
- `output/ical.php` contains the existing iCalendar escaping, line folding, date conversion, and serialization helpers. The new route can build on the serializer while keeping its query and calendar title separate from the legacy endpoint.
- `admin/settings.php` renders the existing Feeds section, including `rss_head`, `display_subscriptions`, `rss_title`, and `rss_limit`. The requested URL and separate title belong beside these controls.
- `output/gigpress_shows.php` provides existing shortcode registration and rendering patterns.
- `tests/compat/public-feeds.php`, `tests/compat/administration-settings.php`, and `tests/compat/public-publishing.php` cover the current feed, settings, and public-template surfaces.

### Established Patterns
- GigPress is a procedural WordPress plugin: `gigpress.php` loads modules and registers hooks; public output is rendered through prefixed functions and overridable PHP templates.
- The default footer gates legacy subscription links with `display_subscriptions`; custom theme and `wp-content/gigpress-templates` overrides remain site-owner controlled.
- RSS/iCalendar discovery metadata is currently controlled separately by `rss_head`. Preserve that distinction from the visible-link checkbox.
- The legacy calendar reads `rss_title` and `rss_limit`, applies optional artist/tour/venue filters, and selects shows whose expiration date is today or later. Do not alter those semantics to implement the all-dates route.

### Integration Points
- Register the all-dates route beside the existing feed hook in `gigpress.php`, with its own handler/query and calendar title.
- Add the URL and title controls to the Feeds section in `admin/settings.php`, keeping the URL independent of the `display_subscriptions` checkbox.
- Extend the existing feed-discovery mechanism to advertise the new route only under `rss_head`.
- Implement the opt-in shortcode alongside established GigPress public shortcodes; do not inject its link into `templates/shows-list-footer.php`.
- Extend feed, settings, and publishing coverage in the existing compatibility harness while retaining legacy feed assertions.
</code_context>

<specifics>
## Specific Ideas

- The user wants the all-dates URL for a label website to show past and future gigs; they expect ordinary fans to care less about past concerts, so the default public listing should not promote this feed.
- If the site owner chooses to expose a link, the default shortcode text should be “Past and upcoming shows.”
- In calendar apps, use a separate title defaulting to the WordPress site title plus “All dates,” and keep that default synchronized until the owner customizes it.
</specifics>

<deferred>
## Deferred Ideas

None introduced — the discussion stayed within the Phase 7 all-dates feed contract. Phase 8's independent history cap and event semantics remain in their existing roadmap phase.
</deferred>

---

*Phase: 07-All-Dates Subscription Contract*  
*Context gathered: 2026-10-14*
