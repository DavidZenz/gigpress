---
phase: 31
slug: scheduled-announcements
status: planned
nyquist_compliant: true
wave_0_complete: true
---

# Phase 31 validation

The Phase 30 baseline passed the disposable administration list cell on WordPress 7.1.5 and PHP 8.3. All five WordPress archives match the prior recorded SHA-256 values. The existing browser fixture, Chromium, axe, LibreOffice and release tooling are available.

| Plan | Requirements | Fast feedback | Acceptance |
| --- | --- | --- | --- |
| 31-01 | ANN-03 ANN-05 | upgrade-preservation | Old shows and private records retain their state. A malformed column or journal blocks the upgrade. A valid scheduled row crosses once. Empty or malformed states and unrelated drafts stay private. |
| 31-02 | ANN-01 ANN-02 | administration-workflows | Vienna resolves to 08:00 UTC. Gaps, overlaps and malformed input are distinguished. An offset is never chosen silently. Resolving a time does not change any show. |
| 31-03 | ANN-01 ANN-02 ANN-03 | administration-workflows | Only eligible reviewed drafts can enter the group. Lost access, a stale page or a replay fails. Failed writes and concurrent changes leave the entire selection untouched. Review expiry and delayed cron cannot move a confirmed release. |
| 31-04 | ANN-01 ANN-04 ANN-05 | administration-workflows | The original instant is inert. No cancellation changes a performance, post or calendar identity. Concurrent decisions and late submissions fail. A venue change needs a current review and rotates the group. New or restored copies cannot inherit a release. |
| 31-05 | ANN-01 ANN-02 ANN-04 ANN-05 | administration-workflows | A publisher schedules one or many dates with scripts off or on. An organizer without publishing rights cannot submit a schedule. Users can find, revise and cancel pending announcements with the keyboard. Long values fit a narrow screen. |
| 31-06 | ANN-01 ANN-02 ANN-03 ANN-04 ANN-05 | public-publishing | Exact eligible IDs appear together with original named-zone times. No duplicate, private or cancelled announcement is exposed. A clean candidate passes every required job. Keep release approval, tags and dispatch separate. |

## Execution

Run the focused installed cell per change and rerun affected cells after integration. Check E1 through E8 with native form submissions, keyboard navigation, both script modes, narrow layouts and publisher and contributor roles. Use real origin requests on an isolated site with WP-Cron disabled. Compare one second before and exactly at the chosen UTC instant. Exercise a slow feed, a quiet site, failed writes, replay and a later site timezone. Run the full release rehearsal on a clean commit. Keep credentials, cookies and local paths out of committed results.
