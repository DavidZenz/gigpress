---
phase: 16-advanced-calendar-subscriptions
status: approved
---

# Calendar builder UI contract

Extend GigPress → Settings → Feeds using native WordPress fields, button styles, focus rings, admin colors and existing responsive grid. No new UI framework or navigation.

1. Keep the scope radios. Explain any within a group, all across groups, and the single choice per group for Upcoming. Use labeled fieldsets and checkboxes, search and reset. Search hides only unselected results. Long names wrap and choices stay keyboard accessible at 320px.
2. Show selected names, count breakdown, limit and up to three matching shows. Clear outdated output immediately and allow retry on failure. The URL and all-dates shortcode remain read-only and manually selectable.
3. Identify presets as private and explain that edits leave shared links unchanged. Use explicit native actions and a confirmed delete. Keep preset writes out of the WordPress options form. Handle duplicate names, invalid selections, missing entities and storage errors visibly.
4. Verify native Update preview, keyboard navigation, reset, copying and preset management on the same fixtures used for scripted interactions.
