# Phase 10 implementation research

December 22, 2026 · [Decisions](10-CONTEXT.md) · [Existing architecture](../../v2.5.0-research/ARCHITECTURE.md)

## Read path

The public feed joins each non-deleted show to its artist and venue. The optional tour join does not exclude unassigned shows. Use the same three prepared ID predicates, database date boundary and validated entities. Group by whether the show has ended before today, then apply the appropriate saved cap to the counts. A multi-day show ending today is current. Cancelled and sold-out events count. Preserve the existing default upcoming maximum of 100 and unlimited all-dates history when blank or zero.

A preview needs only aggregates and labels. Do not fetch pages, generate an ICS file or call the event revision writer. The administration handler must use the same manage_options capability as the settings page and its own AJAX nonce. Never turn a deleted or malformed selection into a public link.

## Integration

Use the existing Feeds URL row, title and history-limit order. The surrounding form submits to WordPress options.php. Give builder controls their own GET form owner by ID to keep them out of saved settings. Retain a server-rendered update path. Use the existing native selectors, progressive search, clipboard fallback and revision-checked preview pattern. An asynchronous result must update name, counts and both copy targets together.

## Validation Architecture

Extend settings-sections to render the builder, compare preview counts against anonymous calendar downloads and follow generated shortcodes. Check real settings saves and AJAX in a disposable browser fixture. Exercise a stale response, empty selection, long names, clipboard failure, keyboard and small viewports. Rerun the public calendar and administration suites on both supported WordPress lines. The current repository contents supersede the older codebase map for release docs.
