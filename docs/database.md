# Database design

See [current access rules](../PRINCIPLES.md#why-use-stored-procedures) and [deployment requirements](deployment.md). The table-only draft below predates the required procedure interface. Do not deploy it.

## Archived revision 001

| Focused source | Contents |
| --- | --- |
| [Normalization and choices](database/normalization.md) | Relationships, 1NF–3NF, storage and tradeoffs |
| [Table dictionary](database/tables.md) | Every field, type, null rule and meaning |
| [Indexes and access](database/indexes.md) | Every index and the queries it supports |
| [Writes and invariants](database/operations.md) | Approval, rotation, expiry and failure handling |
| [Installation](database/installation.md) | Server prerequisites, import and validation |
| [Initial SQL](../database/migrations/001_initial_schema.sql) | Four CREATE TABLE statements |
