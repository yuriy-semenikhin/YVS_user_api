# User API engineering principles

**A change to one rule should have one obvious place to make it.** Give each class one responsibility and each method or stored procedure one named operation. Keep the dependencies needed for that operation explicit.

## Who owns what

| When this changes | Change it here | Reason |
| --- | --- | --- |
| Request format, input shape, HTTP status or presentation | HTTP handler or view | A transport change should leave the workflow intact. |
| Business decisions and the order of steps | Application or domain class | A workflow can coordinate several operations without embedding SQL. |
| Connection, parameter binding and result handling | Database helper | Every caller should use the same safe way to execute a call. |
| Which records an operation can read or change, and under what conditions | Stored procedure and schema constraints | Enforce data integrity where the data is read or written, across all callers. |

## Why use stored procedures

**Limit access.** Grant each runtime account `EXECUTE` only on the procedures it needs. Keep table privileges with a restricted routine owner. A compromised connection can still call granted routines, so each routine must restrict the rows, state changes and fields it exposes. The application must authenticate the caller before invoking it.

**Keep a rule in one place.** PHP and future clients can call the same database operation. A change to its internal query should leave callers alone when its inputs and results stay the same.

**Reduce round trips.** Keep related database work for one operation together. A conditional update and its result can travel in a single call. Measure performance when it matters. Combining unrelated actions behind an operation flag adds complexity without that benefit.

## How a call works

A session check must never revive an expired session. The procedure matches the service, user and session and checks expiry in the update itself. PHP decides whether to prompt for login from the result. Counting sessions is a separate read that never refreshes activity.

The application calls `procedure_refresh_active_user_session` by its fixed name. The database helper binds values separately from SQL. The procedure returns only what the caller needs. Use database-generated JSON when it already matches the public response and can be forwarded safely.

## User API decisions

- **All runtime database access goes through stored procedures.** Use object-oriented PHP with MySQLi and `DB_class`. The API and administrator accounts have separate routine grants. Composer setup uses separate privileges to install the schema, create accounts and bootstrap the first administrator. Keep installation credentials out of runtime configuration.
- **Concurrency is a separate decision.** Use conditional writes for the current operations. For example, rotate a token only if the expected generation still matches. Let MySQL handle ordinary statement locking. Avoid explicit transactions and manual locks for these flows. Revisit this decision if a future workflow requires several writes to succeed or fail together.
- **Credential handling is a design requirement.** Centralize password derivation and verification in database routines so language clients never receive salts or password hashes. Use a vetted password derivation function with a fresh salt per password. A single SHA-256 digest is unsuitable. Confirm server support before implementing this change. The existing PHP hashing approach still needs migration.
- **Isolation.** Scope users and sessions to a service. Keep service tokens on the backend. Approval precedes access. Rotate on the first authenticated call after three hours. For ten seconds the old token retrieves the same replacement. Recovery requires the service password and registered email confirmation. IP restrictions are optional.
- **User accounts.** Support local passwords. Suggest a change after six months. Allow multiple sessions per user. A successful check extends activity, while counting never does. Enforce 15 days of inactivity independently of per-user cleanup every 24 hours. External login remains future work.

## Names and useful comments

Use descriptive snake_case names for methods and parameters. Name procedures `procedure_verb_subject`. Prefer `service_id` or `agent_id` to an ambiguous abbreviation. Split unrelated actions into separate operations with their own permissions.

Write comments near the decision they explain. Describe the constraint, failure mode or reason someone might otherwise remove a safeguard. If a comment just repeats the code, improve the name instead. Update the comment when the reason changes. Keep credentials and personal information out of examples.

For example, above the rotation retry, explain that a concurrent request may have already issued the replacement. The retry must retrieve that token to avoid issuing a second one.
