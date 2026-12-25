# Phase 19 implementation references

| Work | Existing implementation | How to reuse it |
| --- | --- | --- |
| Registration | [Plugin bootstrap](../../../../gigpress.php) | Use init and editor-only assets with explicit WordPress dependencies. |
| Saved choices | [Listing settings](../../../../lib/listing-preview.php) | Keep the same choice keys, defaults, positive limits and error paths. Never replace invalid selections with defaults. |
| Selection | [Calendar selection](../../../../lib/calendar-selection.php) | Validate lists and active tours, cap groups at 25 and prepare SQL values. |
| Preview | [Builder](../../../../admin/listing-builder.php) | Share counts and sample order. Separate the post permission and exclude preset metadata. |
| Publication | [Shows](../../../../output/gigpress_shows.php) and [public input](../../../../lib/public-input.php) | Pass date context to the renderer and menu explicitly. Preserve classic defaults. |
| Compatibility | [Layouts](../../../../tests/compat/public-layout.php), [browser](../../../../tests/compat/listing-builder.cjs), [matrix](../../../../tools/release/matrix.py) | Compare exact IDs, exercise a real post and make results mandatory. |
| Distribution | [Build](../../../../tools/package-release.py), [verification](../../../../tools/release/candidate.py), [browser fixture](../../../../tests/compat/run.sh) | Include only production assets and mount a verified extraction in the disposable site. |
