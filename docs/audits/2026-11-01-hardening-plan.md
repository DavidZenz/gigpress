# GigPress 2.4.0 hardening implementation

User request: implement and validate the November source audit, prioritizing security/data preservation and completing usability, measured performance, and release preparation. Active goal created on 2026-11-01. Implementation branch: `codex/hardening-release-2.4.0`.

## Scope and decisions

- Preserve earlier CSV authorization, conversion journals, calendar escaping, public shortcode/template contracts, and pending Phase 08 human calendar UAT.
- Use the existing `tests/compat` Docker/WordPress runner, adding hardening cases rather than a second test system.
- Default uninstall to retaining plugin data; an administrator must explicitly opt into removal. Recognized interrupted removal must be recoverable without touching unrelated tables/posts.
- Users lacking WordPress publishing rights receive a draft related post. Existing post associations require edit permission.
- CSV venue conflicts stop that row before writes and are reported distinctly; existing related records are never overwritten implicitly.
- Benchmark public grouping and feeds before/after. Prefer stateless conditional HTTP revalidation over a persistent content cache unless measurements justify more complexity; current data must determine each response.
- Version 2.4.0; prepare and inspect a clean ZIP. Publishing/pushing is not part of this request.
- Preserve the existing dirty README/changelog drafts and other unrelated local files. Do not rewrite historical audit/acceptance evidence as a fresh pass.

## Work checklist

- [x] Extend compatibility harness with fail-closed hardening cases and behavioural regressions.
- [x] A01/A02/A04: shared public input normalization, SQL direction allowlists, safe menu URLs/IDs, named/malformed date handling.
- [x] P3: labelled native GET date form with keyboard/no-JavaScript operation and retained filters/errors.
- [x] A03/A06: related-post capability checks/drafts, authorized associations, ordered date-range validation.
- [x] CSV: explicit venue-conflict outcome before writes, permission-aware direct Edit/View results including past records.
- [x] A05: intentional retained-data uninstall default, verified opt-in cleanup, interruption/reinstall recovery.
- [x] A07/A08: complete buffered/spooled calendar response, explicit failures, fractional RSS offsets.
- [x] P4: baseline and final grouped-list/feed measurements; implement only supported optimizations; document revalidation/invalidation/concurrency behaviour.
- [x] Run focused cases, preservation/full-workflow checks, supported WordPress 7.0/7.1 × PHP 8.3/8.4/8.5 matrix where practical, PHP lint, security/regression review.
- [x] Version/header/changelog/docs/update identity and clean production package verification.
- [x] Record final outcomes, evidence, commit IDs, compatibility considerations, and remaining limitations; mark active goal complete only when required work is done.

## Skill handling

The GSD audit-fix skill was read for its scoped-fix/test/commit method. Its dispatcher only accepts `audit-uat`, while this request explicitly names the November source audit and authorizes all implementation work. Implementation therefore proceeds directly; its default five-finding limit and manual-only deferrals do not constrain the user's broader request.

## Progress

- `6b69fb8`: public input boundaries and native date form.
- `eee4278`: post capabilities, date ordering, CSV conflicts and direct record links.
- `27ba79a`: checked uninstall/reinstall with recovery locking, atomic/revalidated feeds, timezone fixes, grouped query batching and regression cases.
- Focused cases and legacy CSV/public suites passed on WordPress 7.1.3 / PHP 8.3.35. Final six-runtime matrices are being reconciled in the release evidence; preliminary failures were corrected and are not counted as passes.
- All 84 PHP source/test files passed syntax checks on PHP 8.3.35, 8.4.26 and 8.5.11.
- Local package tooling verifies a 97-member production ZIP and per-file source equality.

## Final validation

- All 30 primary matrix cells and six final lifecycle cells passed across WordPress 7.0.7/7.1.3 and PHP 8.3.35/8.4.26/8.5.11. Bulk-trash and conversion-retry follow-ups passed after cached-confirmation invalidation.
- `672f480` adds the retained random confirmation guard and mixed external-cache/database transient cleanup.
- Final performance: grouped listing 110.553 ms / 52 queries to 74.609 ms / 3 queries on the same 500-show fixture.
- Final package: 97 members, 485,655 bytes, SHA-256 `15119dec773e464784342d7d9f824d61e6f51bcd13a5a857e844416188200b63`. Repeated builds matched.
- Detailed report: `docs/audits/2.4.0-hardening-release.md`; checks and source hashes: `docs/audits/2.4.0-validation.json`.
- Prior Phase 08 human calendar-client cancellation UAT remains pending. No push or publication performed.
