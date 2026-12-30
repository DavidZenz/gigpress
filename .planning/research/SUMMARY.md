# Project Research Summary

GigPress 2.11.0 · Ticket Availability and Sales Scheduling · December 30, 2026

## Executive Summary

Keep ticket availability independent of show publication, performance status and local performance time. A public listing may announce a show long before it can offer a link. The existing provider remains responsible for checkout, access control and inventory. No new runtime or external service is needed.

## Key Findings

All eight [installed combinations](../phases/33-ticket-availability-foundations/33-BASELINE.md) agreed on GigPress 2.10.0. An upcoming sold-out show had no purchase link in the listing body, yet its URL remained in structured data and both CSV selections. Calendar descriptions contained the phone and price. Drafts exposed none of the measured fields. Treat each output as a separate test, including the underlying plain values that an override receives.

A sale window can change the next response without a database update. Derive eligibility once per request. Reuse the previous milestone's local time resolution and review protection. Keep public sales data separate from raw editable data. The anonymous requester must never receive a timed destination early, even when a publisher changes the show through an older workflow.

## Implications for Roadmap

- **33** — Establish storage, single-show editing and safe eligibility before any timed link can be saved. Settle the four [open choices](../phases/33-ticket-availability-foundations/33-BASELINE.md#decisions-for-phase-33) in discussion.
- **34** — Add the presale window and explicit destination. Extend selection, review, retry and Undo to preserve distinct dates and ticket links.
- **35** — Complete the public states, time labels and accessible actions. Confirm calendar, RSS, metadata and transfers respect the same decision.
- **36** — Exercise the installed package across an international tour and four upgrade paths. Retain the existing 131 checks and new evidence. Distinguish the fresh response from a cached viewer.

## Confidence Assessment

High confidence in released behavior for the tested shortcode, feeds and export selection. The measurements do not establish third-party cache freshness or behavior of arbitrary themes. Presale overlap, end defaults and disclosure rules are product choices. They remain open until discussed.

## Sources

[Stack and clock semantics](STACK.md) · [Feature boundaries](FEATURES.md) · [Code integration](ARCHITECTURE.md) · [Failure cases and standards](PITFALLS.md) · [Published release](https://github.com/DavidZenz/gigpress/releases/tag/2.10.0) · [Upgrade pin](../../tools/release/baseline.json)
