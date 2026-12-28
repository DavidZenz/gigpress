# Phase 28 patterns

| Responsibility | Reuse | Extension |
| --- | --- | --- |
| Upgrade checks | [Browser](../../../../tests/compat/updates/browser.cjs), [database snapshot](../../../../tests/compat/updates/site.php), [fixture archives](../../../../tests/compat/updates/fixtures.py) | Keep the 26-show comparison, verify each actual URL twice and follow an additional tour from the baseline. |
| Organizer actions | [Multiple dates](../../../../tests/compat/multiple-date-scheduling.cjs), [mixed clocks](../../../../tests/compat/international-tours.cjs) and [Undo](../../../../tests/compat/rescheduling.cjs) | Use normal administrator forms and read independently saved values. Do not write show changes directly. |
| Publication | [Event parser](../../../../tests/compat/tour-calendars.cjs), [public examples](../../../../tests/compat/fixtures/public-clocks.php) | Compare exact identities against each route and compare displayed dates to separate expectations. |
| Client refresh | [Read-only profiles](../../../../tests/compat/tour-client.py) | Retain separate state per client and zone through all changes. Use only a local test endpoint and fresh databases. Validate unchanged rereads and restrict the retained record. |
| Qualification | [Validation](../../../../tools/release/matrix.py), [negative tests](../../../../tools/release/test_release.py) and [candidate builds](../../../../tools/release/candidate.py) | Test missing and invalid observations. Require matching artifacts and keep tag and deployment actions separate. |
