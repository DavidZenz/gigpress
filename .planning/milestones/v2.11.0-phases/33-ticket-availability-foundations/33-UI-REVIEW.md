---
phase: 33-ticket-availability-foundations
status: passed
reviewed: "2026-12-30"
---

# Ticket timing interface review

The [interface specification](33-UI-SPEC.md) calls for optional, keyboard-operable controls within the existing disclosure. Checked the label and error associations, escaped preview text, occurrence fieldsets and server-rendered fallback. The [browser checks](../../../../tests/compat/sales.cjs) used Chromium with JavaScript enabled and disabled.

- The opening, closing and sale zone controls fit a 320 CSS pixel viewport on reopening a saved show.
- Keyboard submission reached Preview time, Update public show and draft save. A skipped minute showed an error. The repeated minute offered two offset choices and previewed the selected UTC time. An inverted interval left the stored show unchanged.
- The editor retained the price, URL and phone through correction. The independent sale zone survived a change to the WordPress timezone. Both draft copy choices persisted the expected details.
- A date moved ahead of opening displayed a warning before save. Clearing timing previewed immediate availability. The 30-show announcement workflow displayed the closing conflict before postponement.

This review covers Chromium and the WordPress markup. Native picker behavior in other browsers and spoken output from assistive technology were not independently tested.
