---
phase: "18"
slug: show-listing-builder
status: passed
reviewed: "2026-12-25"
score: 23/24
needs_human_review: false
---

# Phase 18 interface review

Compared the [interface contract](18-UI-SPEC.md) to the WordPress admin page as an editor with permission to manage shows. The [browser exercise](../../../../tests/compat/listing-builder.cjs) passed on WordPress 7.0.9 with PHP 8.6 and WordPress 7.1.5 with PHP 8.3. The [browser guide](../../../../tests/compat/ADMIN-BROWSER.md) describes the disposable fixture and screenshot option.

| Area | Score | Observed behavior |
| --- | --- | --- |
| Copywriting | 4/4 | The introduction identifies the Shortcode block. The form explains matching across groups. Counts distinguish matches, displayed rows and the five-row sample. Limit text switches between per artist and total. Empty results still allow copying. |
| Visuals | 4/4 | The submenu follows Shows. Desktop puts preview and presets beside the choices. Native controls, selected names and one primary copy action make the publishing path clear. |
| Color | 4/4 | Default WordPress text and links remained legible. The saved notice included text, and deletion required a labeled checkbox. The lowest measured contrast for enabled text was 4.73 to 1. |
| Typography | 4/4 | System headings, labels and descriptions keep their hierarchy. The read-only shortcode uses the WordPress code style and wraps. Long names fit the panel. |
| Spacing | 3/4 | Panels and controls fit at eight widths from 320 to 1440 pixels. At 320 pixels the stacked form becomes long, especially with 75 selections. The jump link moved keyboard focus directly to the preview. |
| Experience design | 4/4 | Keyboard selection, removal, focus recovery, failed and late previews, retry, clipboard denial and manual selection worked. The native form preserved searches and required review before saving a changed configuration. Published pages were independent of preset edits. |

## Checks and limits

The [package exercise](18-ZIP-ACCEPTANCE.md) included axe-core 4.10.3 inside the builder. Initial, invalid and saved states had zero reported violations in both modes. The native checks used DOM snapshots of pages submitted with JavaScript disabled, with application scripts removed so the scanner alone could execute. The separate interaction test used the real native forms.

Axe marked contrast incomplete where scrolling obscured labels. A separate check compared computed text and background colors in the default admin scheme. The minimum was the red delete action on white. This review covers Chromium, keyboard interaction, layout and the measured text colors. It makes no claim about screen-reader output or every WordPress color scheme.
