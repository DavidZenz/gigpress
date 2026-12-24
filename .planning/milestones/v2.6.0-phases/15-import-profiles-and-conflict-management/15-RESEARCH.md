# Phase 15 research · 2026-12-23

## Current paths

- [Upload and parsing](../../../../admin/csv.php) and [mapping](../../../../admin/csv-mapping.php) already produce canonical values and validate every destination. Preserve the native header check. Save an ordered header fingerprint, the mapping, format and separator separately from temporary source data. Compare the newly parsed layout exactly, including repeated labels. If it differs, start from new suggestions and require review. Keep related-post permission a choice on every upload.
- [User and site ownership](../../../../admin/csv-preview.php) already handles older pending reviews, exact consumption and expiration. Reuse its ownership boundary for profiles and correction reports. Keep durable preferences separate from both temporary records. Extend site cleanup.
- [Existing venue detection](../../../../admin/csv.php) has both sets of values available. The [preview](../../../../admin/csv-preview.php) also has the earlier row when the same venue is encountered twice. Retain the source of the conflict and differing fields. A duplicate with a show ID is an existing show. An earlier row number identifies a duplicate in the file.
- The [review](../../../../admin/csv-custom-view.php) uses 25-row pages. Posting 5,000 inputs at once risks truncation. Post one page, check the page and a final marker, and store the resulting choices on the server. Rotate the token when saving changes. Preserve pre-upgrade reviews with no selection field. Only a selected ready row reaches the existing locked write.
- [Native export](../../../../admin/csv-export.php) is a transfer format. Keep reports separate, with row numbers and diagnostic text, excluding source cells and tokens. Use the existing authenticated download pattern. Include new conflicts discovered during confirmation.

## Validation Architecture

Run the import-preview case on disposable WordPress installations. Check actual row and metadata changes, 5,000 records, missing inputs, wrong owner, expired data and old pending reviews. Extend the existing Playwright transfer checks for real keyboard and script-disabled flows. Compare the native and mapped export bytes through Calc. Keep the release inventory unchanged.
