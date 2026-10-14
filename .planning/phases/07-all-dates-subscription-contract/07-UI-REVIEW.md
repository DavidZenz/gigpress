# Phase 07 — UI Review

**Audited:** 2026-10-14  
**Baseline:** Abstract six-pillar standards (no Phase 07 UI-SPEC.md)  
**Screenshots:** not captured (no reachable dev server at localhost ports 3000, 5173, or 8080; supplied authenticated fixture was also unreachable from the audit environment)  
**Interaction captures:** off (workflow.ui_interaction_capture is false)

---

## Pillar Scores

| Pillar | Score | Key Finding |
|--------|-------|-------------|
| 1. Copywriting | 3/4 | Labels are specific, but the initial status describes a copy failure before the owner acts. |
| 2. Visuals | 2/4 | The new URL, action, and status have no visual grouping or phase-specific hierarchy. |
| 3. Color | 2/4 | The outcome status has no implemented success or fallback visual treatment beyond text. |
| 4. Typography | 2/4 | The key feed URL and its status inherit low-emphasis WordPress utility styles with no hierarchy for the primary integration value. |
| 5. Spacing | 2/4 | No layout rule governs the long URL, Copy button, and status as the admin viewport narrows. |
| 6. Experience Design | 3/4 | The copy flow has a sound fallback, but its runtime behavior and focus treatment were not captured or browser-validated. |

**Overall: 14/24**

---

## Top 3 Priority Fixes

1. **Group the all-dates URL, Copy action, and status in a responsive action layout** — long feed URLs can force the button/status into an untidy and harder-to-scan wrap on narrow admin screens — add a dedicated wrapper and scoped flex/grid rules with a small gap and a stacked narrow-width layout.
2. **Make copy state neutral before activation and visually distinct afterward** — owners initially see an unavailable-copy warning without having attempted Copy, while success and fallback rely only on sentence changes — start with neutral manual-copy guidance, then add success/fallback state classes or a WP notice treatment while retaining the text status.
3. **Validate the actual keyboard and clipboard flows in a browser** — current checks only assert markup and source strings, leaving focus visibility and Clipboard API rejection behavior unproven — exercise Tab/Enter, successful copy, permission rejection, and no-JavaScript manual selection on the authenticated settings page.

---

## Detailed Findings

### Pillar 1: Copywriting (3/4)

**WARNING — premature failure language.** The initial live-region text in [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:140) says “If Copy is unavailable” before the owner invokes the action. The post-click fallback message in [scripts/gigpress-admin.js](/Users/davidzenz/gigpress/scripts/gigpress-admin.js:91) is precise and useful, but the initial state should be neutral, for example: “Select the URL to copy it manually, or use Copy URL.”

**WARNING — copy-control verification remains source-derived.** The contract test asserts only that the status has text and the button is native at [tests/compat/administration-settings.php](/Users/davidzenz/gigpress/tests/compat/administration-settings.php:140). It does not prove the owner-facing wording after keyboard activation or a browser permission failure.

### Pillar 2: Visuals (2/4)

**WARNING — no visual grouping for one task.** The editable title is rendered with the generated settings rows at [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:45) while the URL field, action, and status are appended as a separate plain table row at [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:134). There is no wrapper, icon, divider, or layout class around the field/button/status that identifies this as one “get the integration URL” task.

**WARNING — visual result was not verified.** No CSS was added for this Phase 07 surface; the existing admin stylesheet has general table/paragraph rules only at [css/gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:41) and [css/gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:145). With no reachable local fixture, the actual hierarchy, wrapping, and WordPress-theme interaction could not be visually confirmed.

### Pillar 3: Color (2/4)

**WARNING — outcome states are visually indistinguishable by implementation.** Success and manual-fallback paths change only `textContent` at [scripts/gigpress-admin.js](/Users/davidzenz/gigpress/scripts/gigpress-admin.js:78); the markup uses the same `description` paragraph in every state at [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:140). Add state classes and use established WordPress success/warning tokens, with text retained for noncolor recognition.

**WARNING — no color-distribution evidence.** The Phase 07 files add no color token or scoped color rule. Existing admin colors are hardcoded legacy values (for example error red at [css/gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:14)); there is no specified 60/30/10 distribution to validate and no captured rendering to establish contrast.

### Pillar 4: Typography (2/4)

**WARNING — the primary value receives no distinct typographic hierarchy.** The URL field uses the generic `regular-text code` classes at [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:137), while its instruction and dynamic status are both generic `description` paragraphs at [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:138). The code treatment helps identify a URL, but does not distinguish persistent instructions from changing operation feedback.

**WARNING — no phase-specific type rules or breakpoint checks.** The stylesheet contains no selector for the new IDs/classes. Its closest generic sizing is `font-size: 90%` for unrelated display elements at [css/gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:127). A responsive browser check is needed to ensure URL text, button label, and status stay legible at the intended admin widths.

### Pillar 5: Spacing (2/4)

**WARNING — no responsive action layout.** The URL input, button, and status are siblings in one table cell at [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:137). They have no wrapper or class that can establish `gap`, alignment, or a narrow-width stack. Existing `.form-table p` margin at [css/gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:145) affects the prose only, leaving the relationship between a long field and its button implicit.

**WARNING — desktop/tablet/mobile spacing was not observable.** The audit attempted the required local ports and the supplied fixture, but none responded. No screenshot can show whether the URL line wraps without obscuring the Copy action or whether the live-region update causes layout shift.

### Pillar 6: Experience Design (3/4)

**WARNING — runtime interaction is not covered end to end.** The implementation correctly selects the field, tries the modern Clipboard API, tries `execCommand`, and retains manual-copy guidance in [scripts/gigpress-admin.js](/Users/davidzenz/gigpress/scripts/gigpress-admin.js:74). The compatibility test only searches for those source fragments at [tests/compat/administration-settings.php](/Users/davidzenz/gigpress/tests/compat/administration-settings.php:157); it does not drive success, rejection, focus, or screen-reader announcement in a browser.

**WARNING — Copy focus treatment is not scoped.** The plugin's explicit `:focus-visible` rule covers input, select, textarea, fieldset, and notices at [css/gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:27), but does not include the new `#gigpress-ical-all-copy` button. Native WordPress styles may supply a focus ring, but that dependency was not verified through a capture. Add the button to the scoped focus selector or test the core focus style in supported WordPress versions.

The source does provide meaningful resilience: the readonly field stays selectable, the button is a native `type="button"`, and the live status is polite ([admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:137)). This supports a 3 rather than a blocking score, pending the browser check.

---

## Files Audited

- [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:40)
- [scripts/gigpress-admin.js](/Users/davidzenz/gigpress/scripts/gigpress-admin.js:69)
- [gigpress.php](/Users/davidzenz/gigpress/gigpress.php:124)
- [css/gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:1)
- [css/gigpress.css](/Users/davidzenz/gigpress/css/gigpress.css:175)
- [tests/compat/administration-settings.php](/Users/davidzenz/gigpress/tests/compat/administration-settings.php:110)
- [tests/compat/public-feeds.php](/Users/davidzenz/gigpress/tests/compat/public-feeds.php:498)
- [templates/shows-list-footer.php](/Users/davidzenz/gigpress/templates/shows-list-footer.php:14)

Registry audit: skipped — `components.json` is absent, and no third-party UI registry applies.
