# Security requirements

Require HTTPS. Keep backend credentials, passwords, session identifiers and recovery codes out of logs. Protect admin forms against CSRF and use secure session cookies. Composer setup creates the first administrator.

Use the [stored procedure access model](../PRINCIPLES.md#why-use-stored-procedures). Verify service authentication before invoking a user operation. Scope every affected row to its owner. Use secure random tokens, enforce expiry in the database and never expose internal errors. Test both successful calls and denied operations.

Database-side password verification remains a target requirement. Validate a vetted password derivation function on the server before migrating. Treat current PHP verification as an implementation gap.
