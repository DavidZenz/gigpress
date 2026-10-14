# Phase 7: All-Dates Subscription Contract - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.
> Decisions are captured in `07-CONTEXT.md`; this log preserves the alternatives considered.

**Date:** 2026-10-14  
**Phase:** 07-all-dates-subscription-contract  
**Areas discussed:** Visitor-facing link and integration access, Calendar name, Visibility setting, Custom templates

---

## Visitor-facing link and integration access

### What should the link say?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | “Past and upcoming iCalendar” | |
| 2 | “All dates iCalendar” | |
| 3 | “Show history and future dates” | |

**User's choice:** The user questioned whether fans need a public-facing link at all, noting that past concerts may not matter to ordinary visitors. The discussion then clarified that the endpoint remains public for the label-site integration, while the default listing omits a visible link.
**Notes:** The initial label choice became moot for the default listing. A separate default label was later selected for the opt-in shortcode.

### Who should be able to use the feed?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Public URL for label-site integration; hide fan-facing link | ✓ |
| 2 | Public URL and visible visitor link | |
| 3 | Restrict access to authorized users or systems | |

**User's choice:** Public URL, hidden fan link.
**Notes:** The public URL is still accessible to anyone who obtains it; it is not a private integration credential.

### Where should site owners find the URL?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Show a copyable URL in WordPress admin | ✓ |
| 2 | Document the fixed URL only | |
| 3 | Both admin and documentation | |

**User's choice:** Show a copyable URL in WordPress admin.

### Where in WordPress admin?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Beside GigPress subscription settings | ✓ |
| 2 | A dedicated integrations section | |
| 3 | The Import/Export screen | |

**User's choice:** Beside GigPress subscription settings.

### How should admins copy the URL?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Selectable URL field and Copy button | ✓ |
| 2 | Selectable URL field only | |
| 3 | Copy button only | |

**User's choice:** Provide both a selectable URL field and a Copy button.

## Calendar name

### How should calendar apps name the all-dates feed?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | WordPress site title — All dates | |
| 2 | Existing calendar title plus “All dates” | |
| 3 | Let the site owner set a separate title | ✓ |

**User's choice:** Let the site owner set a separate title.

### What should the default title be?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | WordPress site title — All dates | ✓ |
| 2 | GigPress — All dates | |
| 3 | Existing calendar title plus “All dates” | |

**User's choice:** WordPress site title — All dates.

### Where should the title setting appear?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Beside the all-dates URL in subscription settings | ✓ |
| 2 | In the existing RSS title settings | |
| 3 | In a separate feed settings section | |

**User's choice:** Beside the all-dates URL in subscription settings.

### What if the WordPress site title changes?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Update the default until the owner customizes it | ✓ |
| 2 | Keep the saved title unchanged | |
| 3 | Ask the owner to update it manually | |

**User's choice:** The default calendar name follows site-title changes until the owner customizes it.

## Visibility setting

### How should “Display subscription links” affect the new feed?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Never show the all-dates link publicly | ✓ |
| 2 | Show it when the existing setting is enabled | |
| 3 | Add a separate setting for its public link | |

**User's choice:** Never show the built-in all-dates link publicly.
**Notes:** An optional shortcode may show a link when the site owner places it.

### Should page metadata advertise the feed?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | No; omit automatic discovery too | |
| 2 | Yes; discovery is fine without a visible link | ✓ |

**User's choice:** Allow automatic discovery without a visible link.

### Should the admin URL stay available when public subscription links are disabled?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Yes, keep it available in admin | ✓ |
| 2 | No, hide it with the existing setting | |

**User's choice:** Keep the admin URL available.

### When public subscription links are off, should discovery metadata remain?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Yes; the setting controls visible links only | ✓ |
| 2 | No; the setting also disables discovery | |

**User's choice:** The display-links setting controls visible links only; discovery remains independent.

### Should all-dates discovery follow the RSS discovery setting?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Yes; follow “Make the GigPress RSS feed discoverable” | ✓ |
| 2 | No; always advertise the all-dates feed | |

**User's choice:** Follow the existing RSS feed discovery setting.

## Custom templates

### Should custom themes get a helper for an optional all-dates link?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | No; owners can use the public URL manually | |
| 2 | Yes; provide a template tag or shortcode | ✓ |
| 3 | Let the existing setting add it in the default template | |

**User's choice:** Provide a helper for an optional link.

### Which helper form?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | PHP template tag | |
| 2 | WordPress shortcode | ✓ |
| 3 | Both | |

**User's choice:** WordPress shortcode.

### Should the shortcode follow the existing visibility checkbox?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | Render whenever manually placed | ✓ |
| 2 | Respect the existing checkbox | |

**User's choice:** Render whenever manually placed.

### What should the shortcode's default link text be?

| Option | Description | Selected |
|--------|-------------|----------|
| 1 | “All-dates calendar” | |
| 2 | “Past and upcoming shows” | ✓ |
| 3 | “Subscribe to all shows” | |

**User's choice:** “Past and upcoming shows.”

## the agent's Discretion

- The feed slug, shortcode tag name and optional attributes, safe rendering details, Copy-button fallback, and representation of a derived calendar-title default are implementation choices for planning/research.

## Deferred Ideas

None introduced. Phase 8's separate history cap and calendar event semantics remain assigned to that phase.
