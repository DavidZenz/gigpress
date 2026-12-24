---
phase: "16"
slug: advanced-calendar-subscriptions
status: passed
reviewed: "2026-12-24"
---

# Phase 16 browser acceptance

Compared the [UI contract](16-UI-SPEC.md) with the [browser exercise](../../../../tests/compat/calendar-builder.cjs) on WordPress 7.1.5, PHP 8.3 and Chromium 149.0.7827.55. Reviewed desktop and narrow captures from disposable synthetic data.

- At 1440px the three fieldsets share a row. At 375px and 320px controls stack, a long artist name wraps and the read-only outputs stay within the panel.
- Searching preserves checked artists. Space changes selections, Enter operates actions, and the radio group works by arrow key. An incompatible Upcoming selection explains how to recover.
- An older response cannot replace newer choices. A failed response hides outputs until retry. The copy buttons have keyboard and manual paths.
- Preset management remains separate from the settings save form. A private selection reopened after navigating away, a zero-match edit survived a second visit, and deletion worked with scripts off. The previously shared URL still returned the 26 original events.
- With scripts off the preview updates by form submission. Refresh the preview before saving a preset. The page warns that preset actions reload the form.

These checks cover Chromium with keyboard and both script modes. They do not measure screen-reader output or calendar-client refresh schedules.
