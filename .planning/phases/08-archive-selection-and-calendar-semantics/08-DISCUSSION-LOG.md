# Phase 08: Archive Selection and Calendar Semantics - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-10-14
**Phase:** 08-Archive Selection and Calendar Semantics
**Areas discussed:** History cap setting, Cancellation display, Past-show cap membership

---

## History cap setting

### Where should owners find the cap?

| Option | Description | Selected |
|--------|-------------|----------|
| Same Feeds section | Directly below the all-dates URL and title | ✓ |
| Separate All-dates archive settings section | Give archive settings their own section | |
| Other location | User supplies another location | |

### What should the numeric field be called?

| Option | Description | Selected |
|--------|-------------|----------|
| Past shows to include | Names the count as past shows only | ✓ |
| Past-history limit | General limit label | |
| Other wording | User supplies wording | |

### What helper text should appear under the field?

| Option | Description | Selected |
|--------|-------------|----------|
| Full inclusion guidance | “Leave blank or enter 0 to include all past shows. Ongoing and future shows are always included.” | ✓ |
| Short limit guidance | “Limit the number of past shows. Ongoing and future shows are not limited.” | |
| Other wording | User supplies wording | |

### When the cap is unlimited, what should the field show?

| Option | Description | Selected |
|--------|-------------|----------|
| Blank | Leave the field empty | ✓ |
| Zero | Show `0` | |
| Other value or display | User supplies a value or display | |

**User's choice:** Keep the setting in Feeds beneath the all-dates URL/title, label it “Past shows to include,” use the full inclusion helper text, and show a blank value for unlimited.
**Notes:** Blank and zero remain equivalent unlimited values when submitted.

---

## Cancellation display

### How should the feed present a cancelled show?

| Option | Description | Selected |
|--------|-------------|----------|
| Original title and details | Rely on the calendar app's native cancellation status | ✓ |
| Prefix the title | Add “Cancelled” to the original title | |
| Replace details | Show a short cancellation notice instead | |

### Should the cancelled item keep its original schedule and venue?

| Option | Description | Selected |
|--------|-------------|----------|
| Keep scheduled details | Preserve its date, time, and venue | ✓ |
| Remove scheduled details | Show only cancellation information | |
| Other | User supplies another behavior | |

### Should the cancelled event keep its show-page link?

| Option | Description | Selected |
|--------|-------------|----------|
| Keep original page link | Retain the link for context | ✓ |
| Remove the link | Omit it from cancelled events | |
| Other | User supplies another behavior | |

### If a cancelled show becomes active again, what should subscribers see?

| Option | Description | Selected |
|--------|-------------|----------|
| Restore the same event | Keep the same calendar identity | ✓ |
| Treat it as a new event | Create a new identity | |
| Other | User supplies another behavior | |

**User's choice:** Use native cancellation status while retaining the original title, details, date, time, venue, and page link. If restored to active, it remains the same event.
**Notes:** No cancellation prefix or replacement notice is wanted.

---

## Past-show cap membership

### How should older cancelled past shows be handled with a positive cap?

| Option | Description | Selected |
|--------|-------------|----------|
| Count toward the cap | Keep the cap a firm limit on past shows | ✓ |
| Include beyond the cap | Preserve older cancellation entries even if the feed exceeds N | |
| Other | User supplies another behavior | |

### Should past sold-out shows count toward the cap?

| Option | Description | Selected |
|--------|-------------|----------|
| Count within the cap | Apply the cap consistently to past shows | ✓ |
| Keep beyond the cap | Exempt sold-out past shows | |
| Other | User supplies another behavior | |

### How should a multi-day show be classified if its end date is today or later?

| Option | Description | Selected |
|--------|-------------|----------|
| Include until it ends | Treat it as ongoing and outside the cap | ✓ |
| Past after it starts | Count it as past once its start date passes | |
| Other | User supplies another behavior | |

### How should multi-day past shows be ranked when selecting the most recent N?

| Option | Description | Selected |
|--------|-------------|----------|
| By end date | Rank by when each show finished | ✓ |
| By start date | Rank by when each show began | |
| Other | User supplies another behavior | |

**User's choice:** Cancelled and sold-out past shows count toward N. A multi-day show stays ongoing through its end date, and past shows are ranked by end date.
**Notes:** The returned feed still needs deterministic chronological order under the roadmap criteria.

---

## the agent's Discretion

No explicit “you decide” responses. Technical choices remain open to research and planning within the decisions recorded in `08-CONTEXT.md`.

## Deferred Ideas

None.
