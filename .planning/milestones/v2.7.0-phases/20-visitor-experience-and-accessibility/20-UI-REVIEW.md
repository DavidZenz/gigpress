---
phase: "20"
slug: visitor-experience-and-accessibility
status: passed
reviewed: "2026-12-25"
score: 23/24
needs_human_review: false
---

# Phase 20 interface review

Compared the [interface specification](20-UI-SPEC.md) with the [installed plugin](20-ZIP-ACCEPTANCE.md) on WordPress 7.0.9 and 7.1.5. A writer configured the block, an administrator used the Listing Builder and a signed-out reader used the public page with JavaScript disabled.

| Area | Score | Observed behavior |
| --- | --- | --- |
| Copywriting | 4/4 | The author panels explain which choices will appear. The page labels Artist, Tour, Venue and Month or Year. Applied filters shows the full names. An unavailable value and a valid empty result give distinct recovery instructions. The subscription explains the actual history cap and the page-only limit. |
| Visuals | 4/4 | The desktop form used two columns on the test theme. At 320 px it stacked each label with its control and put the two actions on separate lines. The table retained visible field labels, text statuses and calendar links. |
| Color | 4/4 | Cancelled and Sold Out were readable without color. Keyboard focus remained visible through select fields, Apply, Reset and Subscribe. The 7.1.5 test also covered forced colors. |
| Typography | 3/4 | Public control text measured 18 px at the narrowest width. A 32 px text check on 7.1.5 retained every action. Builder help measured 13 px. The block sidebar uses compact 12 px WordPress help text. |
| Spacing | 4/4 | Public controls were at least 44 px tall. The builder arranged four choices in two columns within a 264 px group at 320 px. Long names wrapped in the applied selection and show rows. A closed native select can abbreviate a long name. The complete applied value is also visible below. |
| Experience design | 4/4 | Space enabled each author option. Changing a public select left the page in place until Apply. Back, Forward, opening a shared URL in a new browser context, resetting one listing and recovering from zero matches all worked. |

## Checks and limits

The [installed browser exercise](../../../../tests/compat/visitor-filters.cjs) checked 320, 375, 640, 672, 673, 768, 1024 and 1280 CSS pixels with authoring and signed-out contexts kept separate. The 7.1.5 supplemental test checked default, forced colors, enlarged text and right-to-left styling at 320 and 1280 pixels. Neither the controls nor the document overflowed horizontally.

Axe-core 4.10.3 ran separately in Chromium 151.0.7922.34 with scripts available to the scanner. All scoped checks passed with zero incomplete results on both installations.

| Surface | Width in CSS pixels | Passing rules on 7.0.9 | Passing rules on 7.1.5 |
| --- | --- | --- | --- |
| Public listing, controls, empty state and subscription | 320, 768, 1280 | 18 at each width | 18 at each width |
| Listing Builder visitor group | 320, 768, 1280 | 12 at each width | 12 at each width |
| Block inspector visitor panel | 280 within the editor | 13 | 14 |

An initial scan identified a tour label exposed as an extra column header. The corrected bundled tour row uses a spanning data cell. The accessibility tree retained the date, city, venue and country headers. The [browser guide](../../../../tests/compat/PUBLIC-BROWSER.md#visitor-filters-and-subscriptions) describes repeatable checks. This is a scoped review of the bundled layout and default editor. It does not certify third-party themes, all browsers or screen reader behavior.
