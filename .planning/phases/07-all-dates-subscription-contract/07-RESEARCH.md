# Phase 7: All-Dates Subscription Contract - Research

**Researched:** 2026-10-14
**Domain:** WordPress custom feeds, iCalendar serialization, settings, metadata discovery, and shortcodes
**Confidence:** HIGH

<user_constraints>
## User Constraints (from CONTEXT.md)

### Locked Decisions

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

### Deferred Ideas (OUT OF SCOPE)

None introduced — the discussion stayed within the Phase 7 all-dates feed contract. Phase 8's independent history cap and event semantics remain in their existing roadmap phase.
</user_constraints>

<phase_requirements>
## Phase Requirements

| ID | Description | Research Support |
|----|-------------|------------------|
| CAL-01 | Site owners can publish a separate site-wide iCalendar feed and subscription link containing historical and future non-deleted shows while the existing upcoming feed remains unchanged. | Use a new public feed handler and query, a derived admin URL, conditional metadata, and an opt-in shortcode. Preserve the legacy handler and protect its membership, filters, and limit with explicit regression assertions. |
</phase_requirements>

## Summary

GigPress already has the necessary primitives: WordPress feed registration, an iCalendar serializer, settings managed through the Settings API, page-head metadata, shortcode registration, and a Docker/OrbStack compatibility harness. The existing route is registered as `add_feed('gigpress-ical','gigpress_ical')`, while its URL is the stable query-form `/?feed=gigpress-ical`. [VERIFIED: gigpress.php:44-46,454-462] The legacy handler combines selection and serialization, applies `show_expire >= GIGPRESS_NOW`, honors `show_id`, `artist`, `tour`, and `venue`, and applies `rss_limit` with a fallback of `100`. [VERIFIED: output/ical.php:85-127] The safest Phase 7 shape is therefore a separate selector and entry point that reuse narrowly extracted serialization helpers without changing the legacy selector or its observable envelope rules.

Use the slug `gigpress-ical-all`, a query-form canonical URL derived from `home_url('/')`, the setting key `ical_all_title`, and shortcode `[gigpress_ical_all]`. Store an empty string as the title's “use dynamic default” sentinel; resolve that sentinel at read time to the current WordPress site title plus the translated suffix “All dates.” This meets the requirement that the default tracks later site-title changes and avoids storing a derived URL or title. The new feed should select every non-deleted row with no date predicate, filters, or `rss_limit`; Phase 8 will replace that initial unbounded selection with its independent history policy and bounded retrieval.

The current roadmap's visitor-visible default-footer link criterion conflicts with the later locked context. Planning must treat the context as authoritative: the public link is opt-in through the shortcode, the admin always shows the URL, and metadata follows `rss_head`. The bundled footer is an override surface and currently gates only legacy links on `display_subscriptions`; it should remain untouched. [VERIFIED: templates/shows-list-footer.php:3-18]

**Primary recommendation:** Add a separate `gigpress-ical-all` route and contract while extracting only reusable iCalendar rendering logic; expose the derived URL and dynamic title in settings, metadata, and an opt-in shortcode, then lock legacy behavior with side-by-side regression tests.

## Architectural Responsibility Map

| Capability | Primary Tier | Secondary Tier | Rationale |
|------------|-------------|----------------|-----------|
| All-dates route and show selection | WordPress backend | Database | WordPress dispatches the feed; `$wpdb` selects its site-wide membership. |
| iCalendar document rendering | WordPress backend | — | PHP produces the `text/calendar` response and applies existing escaping/folding rules. |
| Configurable calendar title | WordPress backend | Database/options | The Settings API persists only the optional override; the effective default is computed from the current site title. |
| Admin URL and Copy control | WordPress admin HTML | Browser/client | PHP renders the canonical readonly URL; JavaScript adds copy convenience and status feedback. |
| Discovery metadata | WordPress frontend head | — | `wp_head` emits an alternate-resource link only when `rss_head` is enabled. |
| Optional visible link | WordPress shortcode | Theme/content | The shortcode returns escaped link markup only where an owner places it. |
| Legacy compatibility | WordPress backend | Compatibility harness | The existing selector, filters, limit, route, footer, and title remain regression-protected. |

## Project Constraints (from AGENTS.md)

- Prefix every shell command with `rtk`, as required by the referenced `/Users/davidzenz/.codex/RTK.md`.
- Use Plan mode for `$gsd-discuss-phase` when real user choice capture is needed.
- Use Default mode for `$gsd-plan-phase` and `$gsd-execute-phase`.
- If `$gsd-discuss-phase` runs in Default mode, ask numbered plain-text questions and wait unless the user passed `--auto`.

## Standard Stack

### Core

| Library/API | Version | Purpose | Why Standard |
|-------------|---------|---------|--------------|
| WordPress Feed API (`add_feed`) | Project target: WordPress 7.0 and 7.1 | Register the separate feed callback | This is WordPress's official custom-feed API. Feed names must not begin with `_`; pretty feed URLs require rewrite rules to be refreshed. [CITED: https://developer.wordpress.org/reference/functions/add_feed/] |
| WordPress Settings API | Project target: WordPress 7.0 and 7.1 | Persist the optional title override | The existing plugin uses `register_setting('gigpress', 'gigpress_settings', ...)`; WordPress's settings flow provides capability and nonce handling. [VERIFIED: gigpress.php:519-584] [CITED: https://developer.wordpress.org/plugins/settings/settings-api/] |
| WordPress Shortcode API | Project target: WordPress 7.0 and 7.1 | Owner-placed public link | Official callbacks return replacement markup rather than echoing it, and output must be escaped for its context. [CITED: https://developer.wordpress.org/apis/shortcode/] |
| Existing GigPress iCalendar helpers | GigPress `2.3.12` | TEXT escaping, UTF-8-safe folding, dates, URIs, and event fields | These helpers already encode newlines, slashes, commas, semicolons, 75-octet folding, and typed values. [VERIFIED: gigpress.php:42-43; output/ical.php:3-83] |
| Existing compatibility harness | Repository-owned | Route, settings, shortcode, and regression evidence | Public cases are fail-closed through a fixed registry and a nonempty-boolean assertion contract. [VERIFIED: tests/compat/public-publishing.php:4-38; tests/compat/run.sh:550-557,1851-1853] |

### Supporting

| API | Purpose | When to Use |
|-----|---------|-------------|
| `home_url()` + `add_query_arg()` | Build the stable public query-form URL | Use for the admin field, shortcode, and metadata so active upgraded installs do not depend on a newly flushed pretty-route rule. |
| `esc_url`, `esc_attr`, `esc_html` | Context-specific HTML escaping | Escape the derived URL, settings input value, metadata attributes, and shortcode text at the final sink. WordPress recommends late, context-specific escaping. [CITED: https://developer.wordpress.org/apis/security/escaping/] |
| Existing `scripts/gigpress-admin.js` | Progressive copy enhancement | Add a DOM-scoped handler and accessible text result without adding a dependency. |
| Clipboard API with fallback | Copy convenience | `navigator.clipboard.writeText()` requires a secure context, so retain selection/manual copy and a fallback for the local HTTP acceptance site. [CITED: https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText] |

### Alternatives Considered

| Instead of | Could Use | Tradeoff |
|------------|-----------|----------|
| Stable query-form URL | `get_feed_link('gigpress-ical-all')` pretty URL | `get_feed_link()` follows permalink settings, but a new pretty endpoint requires a rewrite refresh; plugin updates do not invoke this plugin's activation hook, whose current body only bootstraps the database. [CITED: https://developer.wordpress.org/reference/functions/get_feed_link/] [VERIFIED: admin/db.php:358] |
| Blank sentinel for dynamic title | Store the computed site title | Storing the computed title stops it from following later WordPress site-title changes and needs a second “customized” flag or migration. |
| Plain shortcode link | Inject into the show-list footer | Injection violates D-02, D-06, D-07 and the established template override contract. |

**Installation:** No external package installation is required. Use WordPress core APIs and existing repository code.

## Architecture Patterns

### System Architecture Diagram

```mermaid
flowchart LR
    A[Anonymous request<br/>?feed=gigpress-ical-all] --> B[WordPress Feed API]
    B --> C[All-dates selector]
    C --> D{show_status != deleted}
    D --> E[Existing iCalendar event renderer]
    E --> F[text/calendar response]

    G[GigPress settings] --> H[Effective title helper]
    H --> E
    H --> I[wp_head metadata]
    J[Derived canonical URL helper] --> I
    J --> K[Readonly admin URL + Copy]
    J --> L[Opt-in shortcode link]

    M[Legacy ?feed=gigpress-ical] --> N[Unchanged upcoming selector<br/>filters + rss_limit]
    N --> E
```

### Recommended Project Structure

```text
gigpress.php                         # route, URL/title helpers, metadata, setting sanitizer, shortcode registration
output/ical.php                      # separate selectors plus shared calendar/event serialization
admin/db.php                         # blank default for the all-dates title override
admin/settings.php                   # title control and derived readonly URL/Copy control
scripts/gigpress-admin.js            # progressive copy behavior and status
css/gigpress-admin.css               # settings-row presentation only if needed
tests/compat/public-feeds.php        # all-dates and legacy route contract
tests/compat/public-publishing.php   # register the new fail-closed case
tests/compat/administration-settings.php # title, metadata, admin controls, sanitizer
tests/compat/run.sh                  # allowlist and matrix dispatch for the new case
```

### Pattern 1: One canonical URL helper

**What:** Define one helper that returns `add_query_arg('feed', 'gigpress-ical-all', home_url('/'))`; use it for admin, metadata, and shortcode. The proposed slug is lowercase and does not begin with `_`, satisfying the documented Feed API naming constraint. [CITED: https://developer.wordpress.org/reference/functions/add_feed/]

**Why:** A single derived value prevents URL drift and keeps it correct after site URL changes. It also matches the project's existing query-form feed convention: `GIGPRESS_ICAL` is exactly `get_bloginfo('url') . '/?feed=gigpress-ical'`. [VERIFIED: gigpress.php:44-46]

### Pattern 2: Blank override with a computed effective title

**What:** Add `ical_all_title => ''` to defaults and to the text-setting whitelist. A helper returns the nonblank stored value, otherwise `get_bloginfo('name') . ' — ' . __('All dates', 'gigpress')`.

**Why:** Existing missing defaults are merged into stored settings, and current text fields accept scalar values without NUL bytes. [VERIFIED: admin/db.php:138-145; gigpress.php:536-583] A blank sentinel makes “never customized” and “reset to default” behave identically without persisting a stale site title.

### Pattern 3: Separate selection, shared serialization

**What:** Preserve `gigpress_ical()` as the legacy controller and selector. Extract the event/body rendering needed by both feeds into side-effect-light helpers, then add `gigpress_ical_all()` with its own title and query.

**Why:** The current handler interleaves request filters, SQL selection, headers, calendar envelope, and event rendering. [VERIFIED: output/ical.php:85-170] A narrow extraction lets the new route reuse the proven escaping and date rules while explicit legacy tests catch output drift.

The Phase 7 all-dates selector should:

- require `show_status != 'deleted'`;
- omit the legacy `show_expire >= GIGPRESS_NOW` predicate;
- ignore `show_id`, `artist`, `tour`, and `venue` request parameters;
- omit `rss_limit` and any Phase 8 history cap;
- order chronologically and add `show_id` as a deterministic tie breaker.

The stored import statuses are exactly `array('active', 'soldout', 'cancelled')`; deletion is represented separately by queries that exclude `'deleted'`. [VERIFIED: admin/csv.php:41; output/ical.php:93-95] Phase 7 should include all three non-deleted stored statuses but must not add `STATUS:CANCELLED` or redesign UID semantics; those are CAL-03 work in Phase 8.

### Pattern 4: Progressive admin copy control

**What:** Always render a labelled readonly URL input that is keyboard-selectable. Render a `type="button"` Copy control, enhance it in the existing admin script, and provide a nearby status region. Try `navigator.clipboard.writeText`; if unavailable or rejected, select the field and use a compatibility fallback, leaving the URL selected and instructing manual copy if copying still fails.

**Why:** Clipboard writes are restricted to secure contexts, while the repository's browser fixture is served over local HTTP. [CITED: https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText] Copy is convenience; the selectable field is the functional baseline.

### Pattern 5: Explicitly independent visibility controls

**What:** In `gigpress_head()`, emit an additional `<link rel="alternate" type="text/calendar">` only when `rss_head` is enabled. The existing head function currently emits RSS metadata under exactly that condition. [VERIFIED: gigpress.php:160-182] Render the shortcode whenever manually invoked. Never inspect `display_subscriptions` in either path, and do not edit the footer.

**Semantics:** `text/calendar` is the registered iCalendar media type. [CITED: https://www.iana.org/assignments/media-types] An alternate metadata link advertises another representation, but universal calendar-client autodiscovery should not be promised; HTML explicitly standardizes feed autodiscovery for RSS/Atom, not a universal subscription behavior for all calendar clients. [CITED: https://html.spec.whatwg.org/multipage/links.html]

### Anti-Patterns to Avoid

- **Changing the legacy query while extracting helpers:** Its exact current contract includes four request filters, an upcoming predicate, and a shared limit. [VERIFIED: output/ical.php:88-95]
- **Using `rss_title` for the new feed:** The existing title is a separate legacy value whose default is exactly `'Upcoming shows'`. [VERIFIED: admin/db.php:110-113]
- **Storing the derived feed URL:** Site URL changes would make it stale; compute it each render.
- **Flushing rewrite rules on every request:** WordPress documents rewrite refresh as a one-time operation after registering a feed, not a runtime action. [CITED: https://developer.wordpress.org/reference/functions/add_feed/]
- **Adding the link to the footer:** That changes an overridable template and contradicts locked visibility decisions.
- **Using the existing `.gigpress-ical` class blindly:** It carries legacy icon styling intended for the footer; use a dedicated class or plain link markup.
- **Claiming the Phase 7 query is production-scalable:** Phase 8 explicitly owns complete bounded retrieval and the optional history cap.

## Don't Hand-Roll

| Problem | Don't Build | Use Instead | Why |
|---------|-------------|-------------|-----|
| Feed dispatch | A custom `template_redirect` router | WordPress `add_feed()` | Core already integrates feed requests and callbacks. [CITED: https://developer.wordpress.org/reference/functions/add_feed/] |
| Settings authorization/CSRF | A custom POST endpoint | Existing Settings API form and `register_setting()` | WordPress's Settings API supplies capability checks, nonces, and the established save lifecycle. [CITED: https://developer.wordpress.org/plugins/settings/settings-api/] |
| Calendar escaping/folding | A second iCalendar encoder | Existing `gigpress_ical_property()` and related helpers | The repository already covers UTF-8, TEXT escapes, URI checks, typed dates, CRLF, and 75-octet folding. [VERIFIED: output/ical.php:3-83] |
| URL persistence | A saved canonical URL | `home_url()` plus `add_query_arg()` | The URL is derived site configuration, not user data. |
| Shortcode parsing | Direct content regex or manual attribute parsing | WordPress Shortcode API and `shortcode_atts()` | Core defines parsing and callback conventions. [CITED: https://developer.wordpress.org/apis/shortcode/] |
| Copy as a hard dependency | Clipboard-only UI | Selectable readonly field plus progressive copy enhancement | Clipboard access may be unavailable or denied. [CITED: https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText] |

**Key insight:** The risk in this phase is contract coupling. Reuse the established encoders and WordPress lifecycle APIs, but keep membership, title, and visibility decisions separate between the new and legacy routes.

## Common Pitfalls

### Pitfall 1: Pretty URL works only after a rewrite refresh
**What goes wrong:** The admin displays a pretty feed URL that returns 404 on an already-active upgraded site.
**Why it happens:** `add_feed()` requires a one-time rewrite refresh for pretty endpoints, and plugin updates do not run the current activation hook. [CITED: https://developer.wordpress.org/reference/functions/add_feed/] [VERIFIED: admin/db.php:358]
**How to avoid:** Publish the query-form canonical URL in Phase 7. If a pretty URL is later required, add an idempotent versioned rewrite-flush migration rather than request-time flushing.
**Warning signs:** Query-form feed succeeds while `/feed/gigpress-ical-all/` fails.

### Pitfall 2: A refactor silently alters legacy subscriptions
**What goes wrong:** Existing subscribers lose filters, membership, limit behavior, filename, title, or envelope details.
**Why it happens:** The handler currently owns both selection and serialization. [VERIFIED: output/ical.php:85-170]
**How to avoid:** Characterize the legacy response before refactoring; extract the smallest renderer; compare legacy membership and response before and after.
**Warning signs:** Existing `ical-contract` assertions need to be weakened or rewritten.

### Pitfall 3: Dynamic default becomes a stale stored value
**What goes wrong:** Changing the WordPress site title does not update an uncustomized calendar title.
**Why it happens:** The implementation saves the computed default during activation or first render.
**How to avoid:** Store blank and compute the default on every read; save only an explicit owner override.
**Warning signs:** A fresh installation contains the site title inside `gigpress_settings`.

### Pitfall 4: Visibility controls become coupled
**What goes wrong:** Disabling public legacy subscription links also hides the admin URL, metadata, or manually placed shortcode.
**Why it happens:** Reusing the footer's `display_subscriptions` gate outside the footer.
**How to avoid:** Test all combinations of `rss_head` and `display_subscriptions` across head, footer, admin, and shortcode.
**Warning signs:** New code outside the legacy footer reads `display_subscriptions`.

### Pitfall 5: Copy works in production HTTPS but fails in the local fixture
**What goes wrong:** The Copy button rejects silently in the integrated browser.
**Why it happens:** `Clipboard.writeText()` requires a secure context. [CITED: https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText]
**How to avoid:** Keep the field selectable, catch the rejected promise, use the fallback, and emit text status.
**Warning signs:** Browser console reports clipboard permission/security errors or the button has no text result.

### Pitfall 6: Phase 8 behavior leaks into Phase 7
**What goes wrong:** Phase 7 adds a history cap, changes UIDs, emits cancellation state, or claims bounded completeness without the Phase 8 design and tests.
**Why it happens:** The all-dates route exposes adjacent calendar concerns.
**How to avoid:** Limit Phase 7 to route membership, access, title, discovery, admin URL, shortcode, and legacy preservation.
**Warning signs:** New `ical_all_limit`, cancellation, or UID migration logic appears in a Phase 7 plan.

## Code Examples

These are planning skeletons. Proposed names are recommendations, not existing repository values.

### Canonical route URL and dynamic title

```php
function gigpress_ical_all_url() {
    return add_query_arg('feed', 'gigpress-ical-all', home_url('/'));
}

function gigpress_ical_all_title() {
    global $gpo;
    $custom = isset($gpo['ical_all_title']) ? trim((string) $gpo['ical_all_title']) : '';
    return $custom !== ''
        ? $custom
        : get_bloginfo('name') . ' — ' . __('All dates', 'gigpress');
}
```

Source pattern: the current plugin derives feed URLs from the site URL and reads titles from `$gpo`. [VERIFIED: gigpress.php:44-46; output/ical.php:98-99]

### Metadata discovery under the existing setting

```php
if (!empty($gpo['rss_head'])) {
    echo '<link href="' . esc_url(gigpress_ical_all_url())
        . '" rel="alternate" type="text/calendar" title="'
        . esc_attr(gigpress_ical_all_title()) . '" />' . "\n";
}
```

Source pattern: the existing `gigpress_head()` uses the same `rss_head` gate and late URL/attribute escaping for RSS metadata. [VERIFIED: gigpress.php:160-182]

### Opt-in shortcode that returns escaped markup

```php
function gigpress_ical_all_shortcode($attributes = array()) {
    $attributes = shortcode_atts(
        array('text' => __('Past and upcoming shows', 'gigpress')),
        $attributes,
        'gigpress_ical_all'
    );
    return '<a class="gigpress-all-dates-ical" type="text/calendar" href="'
        . esc_url(gigpress_ical_all_url()) . '">'
        . esc_html((string) $attributes['text']) . '</a>';
}
```

Source: WordPress shortcode callbacks return their output and should escape it for the destination context. [CITED: https://developer.wordpress.org/apis/shortcode/] [CITED: https://developer.wordpress.org/apis/security/escaping/]

## State of the Art

| Old/Current Approach | Phase 7 Approach | Impact |
|----------------------|------------------|--------|
| One iCalendar route whose selector is upcoming-only and capped by `rss_limit` | Add a separate public all-dates route; leave the old route intact | Integrations can consume history without changing existing subscriptions. |
| One calendar title, default `'Upcoming shows'` | Add an all-dates-only optional override with a dynamic site-title default | Calendar apps can distinguish the integration feed. [VERIFIED: admin/db.php:110-113] |
| Only RSS metadata is emitted under `rss_head` | Emit RSS plus an all-dates `text/calendar` alternate link under the same setting | Discovery is available without adding a visible fan link. [VERIFIED: gigpress.php:177-181] |
| Visible subscriptions live in the overridable footer and obey `display_subscriptions` | Keep that legacy behavior; add an independently rendered opt-in shortcode | Owners control whether and where fans see the new link. [VERIFIED: templates/shows-list-footer.php:14-33] |

**Deprecated/outdated:** None. Phase 7 adds a parallel contract and must not deprecate `gigpress-ical`, `rss_title`, `rss_limit`, or the existing footer links.

## Assumptions Log

| # | Claim | Section | Risk if Wrong |
|---|-------|---------|---------------|
| — | None. Recommendations are derived from locked context, inspected repository code, or cited official documentation. | — | — |

## Open Questions

1. **[RESOLVED] Should Phase 7 promise a pretty permalink in addition to the query-form canonical URL?**
   - Resolution: No. Approved CONTEXT decisions D-01 and D-08 require a stable, separate public endpoint while preserving the legacy route, and the approved implementation choice uses the canonical query-form `?feed=gigpress-ical-all` URL generated by `gigpress_ical_all_url()` as planned in 07-01.
   - What we know: WordPress can generate pretty feed links, but newly registered pretty routes require rewrite rules to be refreshed. [CITED: https://developer.wordpress.org/reference/functions/add_feed/] The existing plugin publishes query-form feed URLs. [VERIFIED: gigpress.php:44-46]
   - What's unclear: The locked context asks for a stable public URL, not a pretty path.
   - Recommendation: Use only the query-form canonical URL in Phase 7. This is implementable on upgrades without a rewrite migration and meets the contract.

2. **[RESOLVED] How much history can the initial unbounded Phase 7 selector handle?**
   - Resolution: Phase 7 keeps the all-dates selector unbounded so it returns every non-deleted historical, ongoing, and future show per approved CONTEXT decisions D-01 and D-08; the independent history cap and complete bounded retrieval remain assigned to Phase 8, matching the selector contract planned in 07-01.
   - What we know: CAL-01 requires all non-deleted dates; Phase 8 owns bounded complete retrieval and the independent cap.
   - What's unclear: Production table size and query cost have not been measured.
   - Recommendation: Keep the correctness contract unbounded for Phase 7, record the query shape and fixture count, and perform production-shaped query-plan/benchmark work in Phase 8 before adding an index.

## Environment Availability

| Dependency | Required By | Available | Version | Fallback |
|------------|-------------|-----------|---------|----------|
| OrbStack Docker context | Compatibility/browser fixture | ✓ | Context `orbstack` | — |
| Docker CLI | Harness orchestration | ✓ | 29.8.2 | — |
| Docker Compose | Harness orchestration | ✓ | 5.5.0 | — |
| Running WordPress fixture | Manual admin/shortcode/copy UAT | ✓ | Local container exposed on port 32768 at research time | Recreate through `tests/compat/run.sh` |
| MariaDB fixture | Feed membership tests | ✓ | 11.4.5 container | Recreate through Compose |
| Host PHP | Direct PHP execution | ✗ | — | Use the repository's Docker/OrbStack matrix harness |
| `jq` | Harness contracts | ✓ | 1.7.1 | — |
| Bash | Harness | ✓ | 3.2.57 | — |

**Missing dependencies with no fallback:** None.

**Missing dependencies with fallback:** Host PHP is absent; the existing containerized harness is the intended fallback.

## Validation Architecture

### Test Framework

| Property | Value |
|----------|-------|
| Framework | Repository-owned Bash + WordPress/PHP compatibility harness, with PHP case modules and `jq` contracts |
| Config file | `tests/compat/compose.yaml`, `tests/compat/run.sh` |
| Quick feed run | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario public-publishing --case ical-all-contract` |
| Quick settings run | `rtk proxy bash tests/compat/run.sh cell --wp 7.1.3 --php 8.3 --scenario administration-workflows --case settings-sections` |
| Full suite | `rtk proxy bash tests/compat/run.sh matrix --scenario public-publishing --case all --wp-lines 7.0,7.1 --wp-patches latest --php-supported upstream --php-min 8.3 --error-reporting E_ALL` |

The current public case registry values are exactly `'tracer-1.4'`, `'migrated-contracts'`, `'layout-main'`, `'layout-compact'`, `'override-priority'`, `'html-json'`, `'rss-contract'`, `'ical-contract'`, and `'empty-contracts'`; `ical-all-contract` does not yet exist and must be added everywhere the registry/allowlist is validated. [VERIFIED: tests/compat/public-publishing.php:4-38; tests/compat/run.sh:550-557]

### Phase Requirements → Test Map

| Req ID | Behavior | Test Type | Automated Command | File Exists? |
|--------|----------|-----------|-------------------|-------------|
| CAL-01 | New anonymous route returns valid `text/calendar` with past, ongoing, and future non-deleted shows; deleted is absent | Integration | Quick feed run above | ❌ Wave 0 case missing in existing `tests/compat/public-feeds.php` |
| CAL-01 | New route ignores legacy filters and `rss_limit`; legacy route retains route, upcoming membership, filters, limit, title, and envelope behavior | Regression/integration | Quick feed run above | ❌ New assertions; legacy fixture exists |
| CAL-01 | Blank title follows site-title changes; customized title is independent of `rss_title`; hostile title is escaped in iCalendar and HTML metadata | Integration | Quick settings + feed runs above | ❌ Wave 0 assertions |
| CAL-01 | Admin shows labelled selectable URL and Copy control regardless of `display_subscriptions` | DOM/integration | Quick settings run above | ❌ Wave 0 assertions |
| CAL-01 | Metadata follows `rss_head`, remains independent of `display_subscriptions`, and is safely escaped | Integration | Quick settings run above | Existing RSS checks; ❌ all-dates assertions |
| CAL-01 | Shortcode returns a safe link with default/custom text regardless of `display_subscriptions`; bundled footer never gains the new link | Integration | Quick feed/public run above | ❌ Wave 0 assertions |
| CAL-01 | Copy works or leaves a selected, manually copyable URL with text feedback in the local HTTP fixture | Browser/manual | Browser acceptance on disposable local fixture | ❌ Manual UAT checklist |

### Required Fixture Shape

Seed at least one historical show, one ongoing show (`show_date` before today and `show_expire` today or later), one future show, and one deleted show. Set `rss_limit` below total non-deleted membership and create filter IDs. Assert the new route contains every non-deleted fixture once, remains site-wide when legacy query arguments are appended, and is unaffected by `rss_limit`. Then make the existing `ical-contract` prove that the old route still returns only its established upcoming/filter/limit membership.

Use hostile values for the custom calendar title and shortcode `text` attribute. Verify decoded iCalendar values through the existing independent parser and verify browser HTML/DOM output without treating HTML escaping as iCalendar escaping.

### Sampling Rate

- **Per task commit:** Run the smallest affected single case (`ical-all-contract` or `settings-sections`).
- **Per wave merge:** Run both quick commands.
- **Phase gate:** Run the full supported WordPress/PHP public-publishing matrix, then complete browser UAT for the admin URL/Copy control and shortcode placement.

### Wave 0 Gaps

- [ ] Add `ical-all-contract` to `tests/compat/public-publishing.php` and every `tests/compat/run.sh` allowlist/required-case contract.
- [ ] Extend `tests/compat/public-feeds.php` with all-dates membership, title, response, independence, and legacy-regression assertions.
- [ ] Extend `tests/compat/administration-settings.php` with the blank/custom title lifecycle, URL control, metadata matrix, sanitizer, and safe output assertions.
- [ ] Add shortcode and untouched-footer assertions to the public publishing case.
- [ ] Define the manual browser acceptance steps for selection, successful/fallback copy, keyboard operation, and visible status.

No new test framework or package is needed.

## Security Domain

Security enforcement is enabled at ASVS level 1 in `.planning/config.json`. [VERIFIED: .planning/config.json]

### Applicable ASVS Categories

| ASVS Category | Applies | Standard Control |
|---------------|---------|-----------------|
| V2 Authentication | No new control | The feed is intentionally public by D-01. |
| V3 Session Management | No | No session behavior changes. |
| V4 Access Control | Yes, admin only | Retain the WordPress Settings API form/capability/nonce path; the public feed and shortcode require no authorization. [CITED: https://developer.wordpress.org/plugins/settings/settings-api/] |
| V5 Validation, Sanitization and Encoding | Yes | Validate the title through the existing settings sanitizer; use existing iCalendar TEXT encoding for calendar output and late `esc_url`/`esc_attr`/`esc_html` for HTML sinks. [CITED: https://developer.wordpress.org/apis/security/escaping/] |
| V6 Cryptography | No | No secrets, credentials, or cryptographic operations are introduced. |

### Known Threat Patterns for WordPress/PHP Feed Surfaces

| Pattern | STRIDE | Standard Mitigation |
|---------|--------|---------------------|
| Stored markup in calendar title reaches `<head>` or settings HTML | Tampering / information disclosure | Store plain scalar data, reject NUL, and escape at each HTML sink with `esc_attr`. |
| CRLF or iCalendar property injection | Tampering | Route every title/event text value through `gigpress_ical_property(..., 'text')`, which normalizes newlines and escapes TEXT punctuation. [VERIFIED: output/ical.php:3-10,37-58] |
| Unsafe shortcode link text or URL | Tampering / XSS | Derive the URL server-side, use `esc_url` for `href`, and `esc_html` for link text. |
| Unauthorized title setting mutation | Elevation of privilege | Keep the field inside the existing registered Settings API form; do not add a custom save endpoint. |
| SQL injection through feed filters | Tampering | The new route accepts no selector input; keep legacy prepared filter clauses unchanged. [VERIFIED: output/ical.php:88-95] |

The ASVS project describes itself as a basis for testing web application technical security controls; the relevant control families here are access control and validation/encoding. [CITED: https://owasp.org/www-project-application-security-verification-standard/]

## Sources

### Primary (HIGH confidence)

- Repository source files cited inline — current route, query, settings, templates, serializer, and harness contracts.
- [WordPress `add_feed()` reference](https://developer.wordpress.org/reference/functions/add_feed/) — custom feed registration and rewrite behavior.
- [WordPress Settings API](https://developer.wordpress.org/plugins/settings/settings-api/) — settings authorization, nonces, and registration lifecycle.
- [WordPress Shortcode API](https://developer.wordpress.org/apis/shortcode/) — callback and escaping conventions.
- [WordPress Escaping Data](https://developer.wordpress.org/apis/security/escaping/) — late, context-specific output escaping.
- [RFC 5545](https://www.rfc-editor.org/info/rfc5545/) — iCalendar format and `text/calendar` context.
- [IANA media types](https://www.iana.org/assignments/media-types) — registered `text/calendar` media type.

### Secondary (MEDIUM confidence)

- [MDN Clipboard `writeText()`](https://developer.mozilla.org/en-US/docs/Web/API/Clipboard/writeText) — secure-context restriction and promise behavior.
- [WHATWG HTML link types](https://html.spec.whatwg.org/multipage/links.html) — alternate-resource metadata and standardized feed autodiscovery scope.

### Tertiary (LOW confidence)

- None.

## Metadata

**Confidence breakdown:**
- Standard stack: HIGH — existing implementation and official WordPress APIs were inspected.
- Architecture: HIGH — recommendations follow locked decisions and current code seams.
- Pitfalls: HIGH — each material risk is tied to current source or official platform behavior.
- Validation: HIGH — existing fail-closed harness registries, cases, and commands were inspected; only new Phase 7 cases are missing.

**Research date:** 2026-10-14
**Valid until:** 2026-11-13 (stable WordPress/PHP plugin architecture; recheck if route or settings code changes first)
