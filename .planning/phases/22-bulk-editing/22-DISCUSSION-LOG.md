# Phase 22 discussion · December 26, 2026

The administrator approved all four recommendations together and requested planning and implementation. The [approved context](22-CONTEXT.md) guides the work.

| Question | Selected recommendation |
| --- | --- |
| Which fields can change? | Offer status, existing tour, existing venue, price, ticket URL and ticket phone. Default each to Keep unchanged. Permit explicit Set and Clear where appropriate. A venue stays required. |
| What does the administrator confirm? | Open Edit selected shows from Shows. Compare current and proposed values per performance and highlight differences. Require explicit confirmation within 15 minutes. Cancel returns to the same selection and filters. Keep keyboard and no-script operation. |
| How should a mixed result behave? | Apply valid changes. Skip shows changed since review. Report changed, unchanged, conflicting and failed rows individually. Allow a new review and retry of failures without repeating successful work. |
| What can the administrator recover? | Keep a private 24-hour history for each bulk operation, separate from Trash Undo. Restore each verified show’s original values once. Skip shows edited subsequently. |

No additional feature was requested. The details of storage, validation and tests remain implementation choices.
