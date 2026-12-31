# Handoff to Phase 34

- Keep the empty sale field compatible with untimed shows. Reuse the public row and request-time checks in [lib/sale.php](../../../../lib/sale.php) for each eligible destination.
- The editor stores one zone and two optional UTC instants. Decide how presale and general-sale times and links interact before extending this representation. Keep the date, announcement and sale clocks independent.
- Carry both the destination and restriction through review, stale checks and Undo. Keep timed contacts out of the existing CSV layouts. Check drafts, pending announcements and public dates separately.
- Extend the [installed deadline tests](../../../../tests/compat/sales.cjs). Preserve the single-show cases, including no-script saves, expired permissions, DST choices, provider contacts, transfer rules and the closing instant.
