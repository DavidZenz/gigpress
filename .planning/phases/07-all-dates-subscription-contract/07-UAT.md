---
status: testing
phase: 07-all-dates-subscription-contract
source: [07-VERIFICATION.md]
started: 2026-10-14T09:56:12Z
updated: 2026-10-14T09:56:12Z
---

## Current Test

number: 1
name: Clipboard rejection fallback
expected: |
  When clipboard.writeText() rejects or is unavailable and Copy is activated, the all-dates URL remains focused and selected, and visible status explains that copying was not confirmed and manual copy remains available.
awaiting: user response

## Tests

### 1. Clipboard rejection fallback

expected: |
  In a local browser, deny clipboard access or simulate a rejected `navigator.clipboard.writeText()` call, then activate Copy. The URL stays focused and selected. The status explains that automatic copying was not confirmed and manual copy remains available.
result: [pending]

## Summary

total: 1
passed: 0
issues: 0
pending: 1
skipped: 0
blocked: 0

## Gaps
