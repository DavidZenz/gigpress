# Deferred Items

**Resolved on December 21, 2026.** The 2.4.4 [release results](../../../../docs/audits/2.4.4-validation.json) cover the eleven upgrade cases across both WordPress lines. A new aggregate run also passed `show-lifecycle` on WordPress 7.1.3 and PHP 8.3.38. The original observation below refers to an earlier build.

## Original observation

- **Found during:** Plan 05-04 verification
- **Issue:** `upgrade-preservation --case all` fails only `show-lifecycle`; the same isolated failure occurs on the pre-05-04 baseline commit. The case reports that post-upgrade show lifecycle semantics are not preserved.
- **Scope:** Existing compatibility failure, not caused by the tour conversion changes.
- **Evidence:** WordPress 7.1.2 / PHP 8.3.35, `show-lifecycle` fails on both current code and the archived `HEAD^` baseline.
