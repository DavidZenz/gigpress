---
phase: 10-calendar-subscription-management
reviewed: 2026-12-22T08:30:59Z
status: passed
source_revision: 786c639
---

# Calendar builder browser acceptance

The [Playwright test](../../../../tests/compat/calendar-builder.cjs) passed on WordPress 7.1.5, PHP 8.3.38 and headless Chromium 149.0.7827.55. The disposable site contained synthetic data. The [fixture guide](../../../../tests/compat/ADMIN-BROWSER.md#calendar-builder-acceptance) describes how to repeat this check.

| Viewport | Observed result |
| --- | --- |
| [1440 px](10-desktop.png) | A search above the long artist list, three aligned selectors and both copy actions fit. The three filters produced a URL and shortcode with matching IDs. The public download contained the 26 previewed events. |
| [375 px](10-mobile.png) | Reset restored the full list and site-wide URL. Fields and copy actions stack. Text stays inside the panel. |
| [320 px](10-narrow.png) | A long unbroken name wraps in the heading. The native select clips the name to its available width. A valid empty selection shows zero events and still offers both outputs. |

## Interaction checks

- The default is All dates. Upcoming shows hides the shortcode and uses the saved upcoming limit. Reset filters preserves the selected scope and clears search text. Unsaved title and limit edits survived live previews and disappeared on reload. No preview submitted the options form.
- Tab and Enter activated Copy URL. A pending write blocked repeat activation and did not report premature success. Pointer activation copied the shortcode. Denial selected the entire field, returned focus and displayed manual instructions for each field. Legacy copying also succeeded. The test simulated these responses without changing the system clipboard.
- Holding an old request during a selection change left the latest URL intact. A simulated HTTP 503 removed stale targets and allowed retry. A missing artist on initial load recovered both fields after reset.
- With script execution disabled, Update preview returned the correct filtered URL and all-dates shortcode. Switching to Upcoming shows returned only a URL. With scripts enabled, no uncaught page errors were recorded.
- A separate 20-check settings smoke run saved through WordPress and verified persisted data. Both disposable sites reported successful removal of services and volumes.

The browser test checks focus, visible feedback and selected text. It does not evaluate speech output in an assistive technology or a native calendar app.
