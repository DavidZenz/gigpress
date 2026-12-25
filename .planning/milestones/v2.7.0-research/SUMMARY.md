# GigPress 2.7.0 research summary

Public Show Listings and WordPress Integration · December 24, 2026

## Recommendation

Build one way to select shows and reuse it across the shortcode, preview, editor block and public controls. Keep the existing PHP templates and let each surface adapt its inputs. Published pages and calendar links should work independently of private editor preferences.

## What the starting point revealed

The published [2.6.0 release](https://github.com/DavidZenz/gigpress/releases/tag/2.6.0) passed 125 jobs. Its selection support applies to all-dates calendars. A disposable WordPress 7.1.5 site with PHP 8.3.38 demonstrated why listings need separate work. Of 26 shows, 25 belonged to either of two selected artists. A two-ID shortcode displayed all 26. One ongoing event appeared in the upcoming list while the date menu counted it as past. These are starting observations for Phase 17.

| Phase | Deliverable | How to tell it works |
| --- | --- | --- |
| 17 | Multi-selection show listings and release preparation | Filtered lists, group headings and date counts agree. Earlier Linux checks and an upgrade from the verified 2.6.0 installation protect existing sites. |
| 18 | Show listing builder | An editor can preview a schedule, reopen a preset and publish the same shows by copying a shortcode. |
| 19 | Native WordPress block | A post saved using the installed plugin displays current shows and the same theme overrides as the shortcode. |
| 20 | Visitor experience and accessibility | A visitor can narrow, share and reset one schedule and subscribe to its selected entities using an accessible interface. |

## Decisions to settle

For Phase 17, settle list syntax and invalid selections, grouping and limits, date membership and subscription behavior. Later discussions should cover builder placement and preset ownership, editor preview fidelity and public controls on pages with several listings. A combined selection identifies entities. A date scope, row limit or calendar history setting can still give different totals.

## Evidence and limits

The release inventory, package and offline tests were checked locally. A temporary copy of the proposed 2.6.0 pin passed the same 26 offline tests. Phase 17 still needs the actual stored pin and native upgrade exercise. The new block, visitor controls and real calendar-client behavior need their own acceptance runs.

[Technology and official sources](STACK.md) · [User journeys](FEATURES.md) · [Code and packaging](ARCHITECTURE.md) · [Acceptance risks](PITFALLS.md)
