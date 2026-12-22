---
phase: 10-calendar-subscription-management
status: approved
created: 2026-12-22
---

# Calendar subscription builder

## Layout and typography

Keep the existing Feeds section, single Save changes action and title → URL → history sequence. Expand the URL row into a single Calendar subscription builder. Use the WordPress system font, inherited 14px form text, 13px descriptions, semibold headings and the native button, input and focus treatments. Keep an 8px spacing rhythm, 16px between groups, a white surface, WordPress gray border and a light gray preview. Use theme colors for primary actions and text. No external UI library.

## Controls

1. **All dates** (default) and **Upcoming shows** radio buttons in a named group. Show that the builder uses saved settings and the URL is public.
2. **Artist**, **Tour**, **Venue** in that order. Each defaults to all. Offer search for lists with more than eight options. Keep selected options visible. **Reset filters** clears IDs and searches while retaining scope.
3. Preview the calendar name, total, past and current breakdown where applicable, and effective limit. Zero is a valid result. While updating, remove old copy targets. On failure, announce an error and offer retry.
4. A selectable URL and **Copy URL** for both scopes. A selectable shortcode and **Copy shortcode** only for All dates. Keep the existing manual copy pathway and mark success only after confirmation.

## Responsive and accessible behavior

Use three flexible columns where they fit and stack narrow fields. Wrap long names, counts and translated button labels. Let long URLs and shortcodes scroll inside the selectable fields. Preserve visible focus, native tab order, radio arrow keys and polite status announcements. Show an Update preview action without JavaScript. Keep the builder independent of Save changes.

## Design review

The four approved decisions map to the four control groups. Verify in WordPress at desktop, 375px and 320px with keyboard, delayed responses, rejected clipboard access and disabled JavaScript.
