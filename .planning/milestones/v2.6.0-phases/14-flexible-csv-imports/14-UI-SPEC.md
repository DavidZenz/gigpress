---
phase: "14"
status: approved
created: "2026-12-23"
---

# Phase 14 · Custom CSV import

## Design system and components

Use the existing WordPress Import/Export page. Keep the CSV template and native submit action. Share the file picker, upload limits and related-post opt-in. Add a secondary **Map custom CSV** action. During mapping and review, keep the current step prominent and the export section available below it.

## Spacing, typography and color

Use the administration font, section headings and WordPress buttons. Keep the existing 72em maximum section width and 1em spacing. Use the standard striped table, neutral borders, blue primary action, and text notices for warnings and errors. Wrap long values and stack field groups on small screens. Preserve visible focus. Meaning never relies solely on color.

## Copywriting contract

Label the separator and explicit date choice. Explain ignored columns and required fields. Show up to five records with source labels, column numbers and values. Show original and interpreted values, source row numbers, corrections and the count eligible to import. Provide **Back to mapping**, **Cancel** and explicit **Import** actions. Explain that preview changes no shows.

## UI Considerations

Use native labeled controls, headings, table headers, keyboard-operable disclosures and ordinary POST forms throughout. Focus the returned step when scripts are enabled. Verify 320px and desktop layouts, keyboard operation and a complete JavaScript-disabled workflow. Require a deliberate action on ambiguous dates. Keep mapping errors recoverable. Use the existing display patterns for import results and the native reference table.

## Registry and sign-off

No registry packages. Checked against D-01–D-04, the established CSS and the native browser selectors. Validate the rendered screens against this contract before closing.
