# Phase 08 — UI Review

**Audited:** 2026-10-14  
**Baseline:** Abstract 6-pillar standards (no `UI-SPEC.md`)  
**Original captures:** No development server was available during the October review.
**Interaction captures:** off (workflow.ui_interaction_capture is false)

---

## Follow-up on December 21, 2026

All three priority findings were resolved on a disposable WordPress 7.1.5 / PHP 8.3.38 site using Chrome 159.0.8154.113. The original October review and scores follow for comparison.

1. **Validation text.** A real invalid submission to `options.php` used the visible “Past shows to include” label and retained the previous value. The settings suite also checks the label on seven malformed inputs.
2. **Responsive layout.** A simulated longer German button label initially widened a 375px page to 441px. The button now wraps within its cell. At both tested widths the document matched the viewport width, all Feeds controls fit, and the longer labels and help wrapped. The single-line URL remains selectable and scrollable. The minimum measured text contrast was 4.85:1. Enter on the Feeds jump link focused the heading with a 2px outline. The tab sequence reached the copy button and the history control had a visible focus ring.
3. **Copy feedback.** With a controlled pending clipboard write, rapid clicks produced one write and no premature status change. The button became available again after resolution, rejection or a synchronous error. Missing clipboard support used the legacy fallback. Failed copies selected the full URL for manual copying. These checks exercised the rendered page with simulated clipboard outcomes.

[1440px desktop](feeds-1440-default.png) · [375px mobile](feeds-375-default.png) · [375px with longer German strings](feeds-375-long.png)

## Original review of October 14, 2026

### Pillar Scores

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

### Original priority findings

1. **Replace the internal option key in the invalid-cap error** — administrators can see `ical all past limit` instead of the label they used — pass the translated label `Past shows to include` to the validation message in `gigpress_sanitize_settings()`.
2. **Run a rendered WordPress-admin visual pass at desktop and narrow widths** — no local server was available, so contrast, table overflow, long localized-copy wrapping, and focus visibility remain unverified — capture the Feeds section at 1440px and 375px after starting the plugin's compatible test/admin environment.
3. **Prevent repeated Copy URL actions while clipboard access is pending** — rapid repeat clicks can produce competing live-region messages — disable the button until `navigator.clipboard.writeText()` settles, then restore it before announcing the outcome.

---

### Original detailed findings

### Pillar 1: Copywriting (3/4)

- **WARNING:** The new control uses the locked, specific label `Past shows to include` and the required explanatory copy in [admin/settings.php](../../../../admin/settings.php#L46). The DOM contract also verifies the exact strings in [administration-settings.php](../../../../tests/compat/administration-settings.php#L130).
- **WARNING:** Invalid submissions use `str_replace('_', ' ', $key)` in [gigpress.php](../../../../gigpress.php#L619), producing an error such as “The value for ical all past limit could not be saved.” This leaks a storage-oriented name rather than the visible label. Map editable settings keys to their display labels before constructing the error.

### Pillar 2: Visuals (2/4)

- **WARNING:** The Feeds section has a clear semantic hierarchy: section heading, labeled native number input, and linked description in [admin/settings.php](../../../../admin/settings.php#L72) and [admin/settings.php](../../../../admin/settings.php#L120). The cap is correctly placed after the title and URL rows in [admin/settings.php](../../../../admin/settings.php#L133).
- **WARNING:** No screenshot could be captured because no compatible local server was running. The source cannot prove that the title, long helper copy, URL, and cap row remain scannable together at the required viewports. Capture the actual WordPress admin screen before release.

### Pillar 3: Color (2/4)

- **WARNING:** The Phase 08 control introduces no hard-coded colors or custom accent classes; it inherits WordPress-admin and existing plugin styling through `regular-text`, `description`, and `button` in [admin/settings.php](../../../../admin/settings.php#L120) and [admin/settings.php](../../../../admin/settings.php#L139).
- **WARNING:** There is no Phase 08 color token, error-color, focus-color, or contrast assertion. The only relevant focus styling is inherited/current-color based in [gigpress-admin.css](../../../../css/gigpress-admin.css#L302). With no rendered capture, contrast, status visibility, and any 60/30/10 distribution cannot be verified.

### Pillar 4: Typography (3/4)

- **WARNING:** The new row follows the existing `form-table` and `regular-text` conventions in [admin/settings.php](../../../../admin/settings.php#L74) and [admin/settings.php](../../../../admin/settings.php#L120), avoiding arbitrary font sizes or weights in the Phase 08 implementation.
- **WARNING:** The helper sentence is long enough to wrap, and no live narrow-width capture exists to confirm that its line length, relation to the input, and localized variants remain readable. Validate this in a rendered admin viewport rather than relying on the source structure.

### Pillar 5: Spacing (3/4)

- **WARNING:** The current settings system uses a small, repeatable scale: jump links use `.5em`/`1.5em`, sections use `2em`, and focused headings use a `.3em` offset in [gigpress-admin.css](../../../../css/gigpress-admin.css#L290). The cap row reuses this layout rather than adding arbitrary spacing.
- **WARNING:** Phase 08 added a third consecutive all-dates row but no visual regression capture for the Feeds table. Check its row rhythm and whether the readonly URL control, copy button, and long cap description create crowding at narrow widths.

### Pillar 6: Experience Design (3/4)

- **WARNING:** The cap has a native numeric control with `min="0"`, `step="1"`, a programmatic label, and linked help in [admin/settings.php](../../../../admin/settings.php#L120). Invalid values retain the previous setting and add a Settings API error in [gigpress.php](../../../../gigpress.php#L615); the behavior is covered for malformed values in [administration-settings.php](../../../../tests/compat/administration-settings.php#L185).
- **WARNING:** The Copy URL flow has a clipboard fallback and polite live region in [gigpress-admin.js](../../../../scripts/gigpress-admin.js#L94), but the button remains enabled while `writeText()` is unresolved. Disable it for the promise lifetime to avoid repeated requests and overwritten status announcements.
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
