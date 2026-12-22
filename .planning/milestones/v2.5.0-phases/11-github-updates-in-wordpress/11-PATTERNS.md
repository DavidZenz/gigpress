# Integration points

- [Bootstrap](../../../../gigpress.php) registers procedural WordPress callbacks after the runtime guard. Keep release checks in a dedicated library. Preserve translated messages and scoped hooks.
- [Package builder](../../../../tools/package-release.py) owns the contents allowlist. Extend its existing JSON output without changing ZIP layout.
- [Browser fixture](../../../../tests/compat/browser-bootstrap.php) seeds known users and relationships. Use an isolated writable plugin volume for replacement, leaving the checkout read-only.
- [CSV previews](../../../../admin/csv-preview.php) belong to a user and blog. Snapshot an unexpired review and calendar identity values across both steps.
