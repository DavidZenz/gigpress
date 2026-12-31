# Phase 36 implementation review

Reviewed the changed fixtures, anonymous browser assertions, upgrade comparisons and release validators against the five roadmap criteria. The changes affect the test and release tools, documentation and planning records. No shipping plugin behavior changed.

- The itinerary uses independent summer offsets. The schedule and expected counts are also checked separately in Python. Site time changes before publication.
- Earlier drafts exposed a duplicate related listing when both a shortcode and automatic insertion were present. The fixture uses automatic insertion once. Every row must match a unique room and its expected action.
- The previous calendar maps carry over to the first sale request. Folded lines are unfolded before searching for restricted contacts. The tests compare the returned body as well as ETags.
- The original 26 rows still undergo a complete normalized comparison. Two separately pinned private rows must retain their data and group. Both pending review checks remain in place.
- The validator rejects stale, missing, reordered and incorrectly typed results. The [first unsuccessful run](36-VALIDATION.md) was discarded. All required evidence comes from one clean rerun.

No blocking issues remain in the phase scope. See [verification](36-VERIFICATION.md).
