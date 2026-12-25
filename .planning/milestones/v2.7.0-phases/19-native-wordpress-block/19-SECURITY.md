---
phase: "19"
slug: native-wordpress-block
status: verified
threats_open: 0
register_authored_at_plan_time: true
asvs_level: 1
created: "2026-12-25"
---

# Phase 19 control verification

The review covers the three controls identified in the phase plans and their functional checks on isolated WordPress sites at a61151f.

| Control | Implementation | Evidence |
| --- | --- | --- |
| [T-19-01](19-01-PLAN.md) | Validate stored settings and resolve all supplied entities before rendering. Keep missing names visible for correction. Escape form fields and carry only recognized sibling date selections alongside the permalink arguments. | [Publishing checks](../../../../tests/compat/shows-block.php) cover malformed listing types, empty ID groups, missing and inactive items, invalid limits, a real empty schedule and independent menus. The [installed test](../../../../tests/compat/shows-block.cjs) uses two blocks beside a shortcode. |
| [T-19-02](19-02-PLAN.md) | Require WordPress permission to edit the post in the URL for both POST operations. Restrict lookup to three groups. Bind the query values and limit each search page and selected group to 25 names. Expose only labels and IDs or counts and up to five plain-text show records. | An author could use their own post while the Listing Builder returned 403. The [route tests](../../../../tests/compat/shows-block.php) also deny a different post, an unknown post and anonymous callers. The installed browser checks deny requests without the REST nonce and deny a subscriber with a valid nonce. Failed lookups and previews retained the author's settings. |
| [T-19-03](19-03-PLAN.md) | Verify the archive and manifest before starting a site and compare installed contents inside the container. Check the runtime, revision, browser result and cleanup. Require package identity on both browser results. | [Matrix checks](../../../../tools/release/matrix.py) and [negative tests](../../../../tools/release/test_release.py) cover missing or inconsistent evidence. Both [installed browser exercises](19-ZIP-ACCEPTANCE.md) passed. The [fixture](../../../../tests/compat/run.sh) rejected foreign session metadata and missing manifests, and surfaced teardown or inventory failures. |

The editor exposes no management operation or preset token. The public block does not enqueue its editing assets. Synthetic credentials and local session files are excluded from the recorded evidence. This review is limited to the changed behavior and the three planned controls.
