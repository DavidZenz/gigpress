# Ticket timing · organizer and visitor needs

GigPress 2.11.0 · December 30, 2026

A Monday tour announcement can precede a Wednesday presale and Friday general sale by several days. A listener should learn when to return and see only an actionable destination. An organizer should be able to postpone Friday without republishing the tour. Access codes, buyer eligibility and transactions stay with the provider.

| Phase | Existing behavior | New outcome |
| --- | --- | --- |
| 33 | [Show entry](../../admin/new.php) accepts one link, a phone and price. [Show publication](../../lib/publication.php) determines when the performance becomes public. | Set optional ticket boundaries without moving the show or its announcement. Check the resolved instant and catch impossible times before saving. |
| 34 | [Bulk editing](../../admin/bulk-fields.php) can set or clear the same ticket URL on several rows. | Keep individual links while changing timing, prepare a separate presale and review exact changes with safe Undo. |
| 35 | The active purchase action, raw template values, calendar payload and offer metadata have separate consumers. | Show the next relevant time and correct action. Keep hidden ticket details out of source, metadata, feeds and transfers. |
| 36 | The installed tour already verifies a publication deadline across 30 dates. | Extend that journey through sale transitions, schedule changes and cancellation, then upgrade sites with an existing schedule. |

## Boundaries for discussion

The milestone covers one public presale and one general-sale destination per performance, with distinct times. Treat the presale as a provider-hosted link, never as a place to store credentials. Do not promise secrecy after a URL has been published, downloaded or cached. Arbitrary URLs in author-written notes and external sites are outside the ticket fields. A provider remains responsible for authorization and actual inventory.

Discuss which information is visible early, when sales stop without an explicit end and how edits to a scheduled show interact with ticket timing. Keep an existing ticket link useful immediately for sites that opt out. A blank price and a free show are different. Do not infer a currency, price or inventory count from [free-text values](../../admin/new.php).
