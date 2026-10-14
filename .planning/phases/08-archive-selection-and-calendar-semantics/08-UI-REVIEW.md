# Phase 08 — UI Review

**Audited:** 2026-10-14  
**Baseline:** Abstract 6-pillar standards (no `UI-SPEC.md`)  
**Screenshots:** Not captured (no dev server responded on `localhost:3000`, `:5173`, or `:8080`)  
**Interaction captures:** off (workflow.ui_interaction_capture is false)

---

## Pillar Scores

| Pillar | Score | Key Finding |
|--------|-------|-------------|
| 1. Copywriting | 3/4 | The new label and helper copy are clear, but the validation error exposes the internal option key. |
| 2. Visuals | 2/4 | The control has sensible WordPress-admin structure, but no rendered screen was available to verify hierarchy, wrapping, or focus treatment. |
| 3. Color | 2/4 | The phase adds no explicit color contract or color states; contrast and the intended color balance remain unverified. |
| 4. Typography | 3/4 | The control reuses WordPress form typography, though narrow-screen label and helper wrapping were not observed. |
| 5. Spacing | 3/4 | The settings layout uses a consistent existing spacing system, but the inserted row has no viewport verification for dense or narrow layouts. |
| 6. Experience Design | 3/4 | Input validation, accessible help, and keyboard-safe URL copying are present; copy feedback is not protected from repeated clicks while an async copy is pending. |

**Overall: 16/24**

---

## Top 3 Priority Fixes

1. **Replace the internal option key in the invalid-cap error** — administrators can see `ical all past limit` instead of the label they used — pass the translated label `Past shows to include` to the validation message in `gigpress_sanitize_settings()`.
2. **Run a rendered WordPress-admin visual pass at desktop and narrow widths** — no local server was available, so contrast, table overflow, long localized-copy wrapping, and focus visibility remain unverified — capture the Feeds section at 1440px and 375px after starting the plugin's compatible test/admin environment.
3. **Prevent repeated Copy URL actions while clipboard access is pending** — rapid repeat clicks can produce competing live-region messages — disable the button until `navigator.clipboard.writeText()` settles, then restore it before announcing the outcome.

---

## Detailed Findings

### Pillar 1: Copywriting (3/4)

- **WARNING:** The new control uses the locked, specific label `Past shows to include` and the required explanatory copy in [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:46). The DOM contract also verifies the exact strings in [administration-settings.php](/Users/davidzenz/gigpress/tests/compat/administration-settings.php:130).
- **WARNING:** Invalid submissions use `str_replace('_', ' ', $key)` in [gigpress.php](/Users/davidzenz/gigpress/gigpress.php:619), producing an error such as “The value for ical all past limit could not be saved.” This leaks a storage-oriented name rather than the visible label. Map editable settings keys to their display labels before constructing the error.

### Pillar 2: Visuals (2/4)

- **WARNING:** The Feeds section has a clear semantic hierarchy: section heading, labeled native number input, and linked description in [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:72) and [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:120). The cap is correctly placed after the title and URL rows in [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:133).
- **WARNING:** No screenshot could be captured because no compatible local server was running. The source cannot prove that the title, long helper copy, URL, and cap row remain scannable together at the required viewports. Capture the actual WordPress admin screen before release.

### Pillar 3: Color (2/4)

- **WARNING:** The Phase 08 control introduces no hard-coded colors or custom accent classes; it inherits WordPress-admin and existing plugin styling through `regular-text`, `description`, and `button` in [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:120) and [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:139).
- **WARNING:** There is no Phase 08 color token, error-color, focus-color, or contrast assertion. The only relevant focus styling is inherited/current-color based in [gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:302). With no rendered capture, contrast, status visibility, and any 60/30/10 distribution cannot be verified.

### Pillar 4: Typography (3/4)

- **WARNING:** The new row follows the existing `form-table` and `regular-text` conventions in [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:74) and [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:120), avoiding arbitrary font sizes or weights in the Phase 08 implementation.
- **WARNING:** The helper sentence is long enough to wrap, and no live narrow-width capture exists to confirm that its line length, relation to the input, and localized variants remain readable. Validate this in a rendered admin viewport rather than relying on the source structure.

### Pillar 5: Spacing (3/4)

- **WARNING:** The current settings system uses a small, repeatable scale: jump links use `.5em`/`1.5em`, sections use `2em`, and focused headings use a `.3em` offset in [gigpress-admin.css](/Users/davidzenz/gigpress/css/gigpress-admin.css:290). The cap row reuses this layout rather than adding arbitrary spacing.
- **WARNING:** Phase 08 added a third consecutive all-dates row but no visual regression capture for the Feeds table. Check its row rhythm and whether the readonly URL control, copy button, and long cap description create crowding at narrow widths.

### Pillar 6: Experience Design (3/4)

- **WARNING:** The cap has a native numeric control with `min="0"`, `step="1"`, a programmatic label, and linked help in [admin/settings.php](/Users/davidzenz/gigpress/admin/settings.php:120). Invalid values retain the previous setting and add a Settings API error in [gigpress.php](/Users/davidzenz/gigpress/gigpress.php:615); the behavior is covered for malformed values in [administration-settings.php](/Users/davidzenz/gigpress/tests/compat/administration-settings.php:185).
- **WARNING:** The Copy URL flow has a clipboard fallback and polite live region in [gigpress-admin.js](/Users/davidzenz/gigpress/scripts/gigpress-admin.js:94), but the button remains enabled while `writeText()` is unresolved. Disable it for the promise lifetime to avoid repeated requests and overwritten status announcements.
- **WARNING:** Interaction capture was disabled by configuration, so focus visibility, screen-reader announcement timing, validation-error placement, and the copy fallback are source-derived findings only.

---

## Files Audited

- `admin/db.php`
- `admin/settings.php`
- `gigpress.php`
- `output/ical.php`
- `css/gigpress-admin.css`
- `scripts/gigpress-admin.js`
- `tests/compat/administration-settings.php`
- `tests/compat/public-feeds.php`
- `08-01-PLAN.md`, `08-02-PLAN.md`, `08-03-PLAN.md`
- `08-01-SUMMARY.md`, `08-02-SUMMARY.md`, `08-03-SUMMARY.md`, `08-CONTEXT.md`

Registry audit was skipped: `components.json` is absent, so no shadcn or third-party registry blocks are in scope.
