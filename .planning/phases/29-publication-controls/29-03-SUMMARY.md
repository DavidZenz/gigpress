---
phase: 29-publication-controls
plan: "03"
subsystem: publication
tags: [wordpress, shows, publication]
provides: ["Save drafts and publish individual shows deliberately"]
key-files:
  modified: [admin/entry-publication.php, admin/handlers.php, admin/timezones.php, admin/db.php, tests/compat/hardening-uninstall.php, tests/compat/hardening-admin.php, tests/compat/probe.php, tests/compat/administration-settings.php, lib/publication.php, admin/new.php, admin/shows.php, css/gigpress-admin.css, tests/compat/administration-entry.php, tests/compat/publication-entry.php, tests/compat/timezones.cjs]
requirements-completed: [DRAFT-01, DRAFT-02, DRAFT-04]
completed: 2026-12-29
---

# Phase 29 plan 03 · Save drafts and publish individual shows deliberately

Add and Copy start with Save draft. Authorized managers can publish an individual draft or explicitly update a public show. Both save bars share the same actions. The Shows list separates publication from performance status. Bind each rendered form to one editor, site, session and exact saved row. Consume after validation and time review under the data lock. Save new articles privately first and apply timing only to a newly requested article after a verified public write.

Implementation commits — `2919f0b`, `d8258aa`.

## Verification

The initial entry test exposed unauthorized, repeated and missing publication actions. All eight administration cases then passed on WordPress 7.1.5 / PHP 8.3.38, including 29 publication checks. Hardening permissions and uninstall passed separately. Confirmed the future post has a scheduled event on the specified date and the linked draft has none.

## Deviations from plan

A draft leaves shared entry defaults unchanged to avoid copying private suggestions into other forms. WordPress clears a draft date unless [wp_update_post](https://developer.wordpress.org/reference/functions/wp_update_post/) receives the explicit edit-date flag. Added that flag for the show date. Old requests without a form ticket can still save privately.

## Self-Check: PASSED
