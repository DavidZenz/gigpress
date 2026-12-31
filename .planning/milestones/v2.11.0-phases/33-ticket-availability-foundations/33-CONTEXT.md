# Phase 33 · Ticket Availability Foundations

**Approved** · December 30, 2026 · [Roadmap](../../v2.11.0-ROADMAP.md#phase-33-ticket-availability-foundations) · [Requirements](../../v2.11.0-REQUIREMENTS.md#ticket-availability-foundations)

## Decisions

- **D-01** Default to immediate availability. Support a start, an end or both. Include the opening instant, exclude the close and respect the existing upcoming rule even without a close.
- **D-02** Default to the performance zone. Offer an independent override and preview local time and UTC. Reject missing wall times and ask which occurrence to use during an overlap. Save resolved instants.
- **D-03** Show price and opening time before sales begin. Withhold provider URL and box-office phone until eligible on every channel, including data for templates, feeds, metadata and transfers. Block purchases on sold-out, cancelled and past performances. Preserve legacy behavior for untimed sales.
- **D-04** Moving a performance or announcement keeps sale instants fixed. Surface conflicts for review. Require deliberate confirmation before copying timing. A discarded restriction must never turn a timed destination into an immediate one by accident.

## Scope

Retain existing capabilities and private publication. Reuse the [installed evidence](33-BASELINE.md) and [integration map](../../../research/ARCHITECTURE.md). Presale and tour-wide editing belong to 34, expanded visitor UX to 35 and final qualification to 36. No change to payment providers, WordPress minimums or release approval.
