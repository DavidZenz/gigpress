# Phase 32 research

December 30, 2026 · [Decisions](32-CONTEXT.md) · [Roadmap](../../v2.10.0-ROADMAP.md#phase-32-publication-integrity-and-release-qualification)

## Connect the organizer and subscriber

The [draft check](../../../../tests/compat/publication.cjs) imports CSV rows through the WordPress screen and checks a private selection from two pages. The [announcement check](../../../../tests/compat/announcements.cjs) starts with 30 rows already in storage. Keep both. Add a dedicated visitor fixture per WordPress line so prior tests changing settings, time and identities cannot alter the counts. Insert controls only. Use the exported template and the contributor's default draft action. Select the same shows on three pages, preview, hand off to a publisher and keep a fixed expected list by ID. Include named zones, a venue change and two-day intervals to check both calendar endpoints.

The [fixture clock](../../../../tests/compat/fixtures/announcements.php) lives in a disposable site and only changes through the owned CLI session. Its query observer can advance time between 100-row pages. Exercise that edge and a separate quiet interval. Include a tied history cap, an unrelated draft and an existing public show. Advance the site timezone without changing named performance zones. Compare the body and ETag using identity encoding, including an unchanged private change and first conditional requests. Inspect the active theme override, filter options, sidebar and machine-readable times, in addition to the public HTML.

## Persistent reader evidence

The [current adapters](../../../../tests/compat/calendar/clients.cjs) maintain separate calendars on one artist URL with one profile per client and zone. Their recorder and [display function](../../../../tests/compat/calendar/reader.py) assume twelve distinct rooms by one artist. Give this scenario deterministic, distinct room names and an artist with a public control from the start. A private tour filter by itself can return 404. Retain the strict twelve-show assertions and add a separate verification path for the one-to-31 transition. Compare the provider's original UID on each route independently of any locally assigned identifier. Avoid saving URLs, profiles, calendar IDs and account details. Replay retained observations against the tested candidate and independent date arithmetic.

## Native upgrade and package

The [updater](../../../../tests/compat/updates/browser.cjs) already tests installed files, rejected ZIP and retry, controls, presets, an old pending review and subscriptions on both installation types. Add explicit observations of the publication defaults and public output after recovering the review. Check all four paths in the [matrix](../../../../tools/release/matrix.py). The pinned ZIP and manifest match [the baseline](../../../../tools/release/baseline.json). The [candidate builder](../../../../tools/release/candidate.py) runs two clean Git exports, checks the inventory and compares both files byte for byte. Its rehearsal mode leaves tracked version metadata alone.

## Validation Architecture

Keep all 129 current jobs and add two named publication jobs using the existing visitor installation and file verification. Require exact stage evidence, matching hashes and commit, and reject partial, stale or duplicated results. Run server checks in CI without local client credentials. Locally require both existing and new reader reports and the 16 earlier route checks before phase sign-off. [The validation strategy](32-VALIDATION.md) tracks each exercise. Do not treat a nominally successful compatibility status as proof of the additional client checks.
