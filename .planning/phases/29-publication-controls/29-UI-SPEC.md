# Phase 29 interface contract

December 29, 2026 · WordPress administration · [Approved decisions](29-CONTEXT.md)

| Surface | Required behavior |
| --- | --- |
| Add or copy | Put **Save draft** first as the primary, implicit submit. Show **Publish now** only to publishers. Display both at the top and bottom and explain that visitors cannot see a draft. |
| Edit draft | Identify the state in text. Retain the same actions. Reuse the original show ID and keep performance status independent. |
| Edit public | Show **Update public show** with no action to return to draft. Explain the immediate effect. A contributor can identify a public date in the list and cannot change it. |
| Related article | Label the separate WordPress action. Explain what happens on Save draft. Keep a linked article's status independent. Do not expose an inaccessible title to another editor. |
| Shows and Trash | Distinguish Draft and Published with text alongside the existing status. Keep sold-out and cancellation labels. Use an explicit reason if permission is missing. Confirm what will be removed and preserve visibility on Undo. |
| Alternate writers | Make public creation clear at review. Explain limitations where the user cannot publish. Do not offer a draft publishing workflow for CSV or bulk operations in this phase. |
| Success and failure | A successful submission states the resulting visibility with a link to the saved record. Link validation errors to controls. A stale form directs the editor to reload. Keep refused and preview actions distinct from success. |

Use native WordPress system fonts, colors, button styles, labels, notices, visible focus and translatable strings. Reuse the sticky save bar and existing layout spacing. Wrap long text at 320 CSS pixels and avoid obscuring fields on mobile. Show visibility without color cues. The full form must work with a keyboard and JavaScript disabled. Check anonymous visitors in a separate session. Do not change theme markup to hide draft data.
