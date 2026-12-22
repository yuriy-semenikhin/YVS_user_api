# User API system design

## Project purpose

Provide independent service backends with registration, local password authentication and sliding sessions. Keep each service’s users and credentials isolated.

## Interface and architecture

Use plain PHP, HTML, CSS and JavaScript. Changing cookie policy should leave
the page template and service approval logic untouched.

Keep service registration, approval and recovery forms simple and server-rendered. Display new service tokens only to the intended recipient. Keep service tokens out of end-user browsers.

## Architecture decisions

Use object-oriented PHP, MySQLi and MySQL. Keep versioned JSON routes separate from admin forms. Business code decides which operation to request. The database enforces ownership and state conditions. Follow the [HTTP contract](api.md) and [service lifecycle](services.md).

See the [request flow](architecture.md) for controller, service and model responsibilities.

## Runtime database access

All runtime SQL goes through named stored procedures. Use `DB_class::call_stored_procedure` with a fixed procedure name and bound values. Every route uses the same MySQL account and the same `connection` entry in `config/local.php`.

### Why use stored procedures

**Limit access.** Grant the runtime account `EXECUTE` on each procedure called by a PHP model. The existing database administrator defines the routines during installation. Its credentials are removed from the application after setup. A compromised connection can still call granted routines, so each routine must restrict the rows, state changes and fields it exposes. The application must authenticate the caller before invoking it.

**Keep a rule in one place.** PHP and future clients can call the same database operation. A change to its internal query should leave callers alone when its inputs and results stay the same.

**Reduce round trips.** Keep related database work for one operation together. A conditional update and its result can travel in a single call. Measure performance when it matters. Combining unrelated actions behind an operation flag adds complexity without that benefit.

### How to call a procedure

Choose the procedure in code. Validate input, authorize the caller and pass typed values through the helper. Apply row and state restrictions inside the procedure. Return only the fields needed for that operation. Database-generated JSON can go directly to an API client when it matches the response contract and contains no internal data.

## Installation and concurrency

- **All runtime database access goes through stored procedures.** Use object-oriented PHP with MySQLi and `DB_class`. Setup uses the existing MySQL administrator to install the schema, create the runtime account and bootstrap the first application administrator. Keep installation credentials out of runtime configuration.
- **Concurrency is a separate decision.** Use conditional writes for the current operations. For example, rotate a token only if the expected generation still matches. Let MySQL handle ordinary statement locking. Avoid explicit transactions and manual locks for these flows. Revisit this decision if a future workflow requires several writes to succeed or fail together.

## Operational policy

Use the [database settings](policy.md) for timing and attempt limits. Durations below describe installation defaults. Store credential deadlines when issued and check them before renewal.

## Credentials and service lifecycle

- **Credential handling is a design requirement.** Centralize password derivation and verification in database routines so language clients never receive salts or password hashes. Use a vetted password derivation function with a fresh salt per password. A single SHA-256 digest is unsuitable. Use [ordinary schema routines](passwords.md) on stock MySQL. Never require server extensions, native plugins or a compiler. Keep password verification inside database procedures.
- **Isolation.** Scope users and sessions to a service. Keep service tokens on the backend. Approval precedes access. Rotate on the first authenticated call after three hours. For ten seconds the old token retrieves the same replacement. Recovery requires the service password and registered email confirmation. IP restrictions are optional.

A rotation retry retrieves the replacement another request already issued.
A second rotation would invalidate the first response. Explain that safeguard
where the retry is handled. See [services](services.md).

## Accounts and sessions

Support local passwords and suggest a change after six months. External login
remains future work. See [authentication](authentication.md).

A session check must never revive an expired session. The procedure matches the service, user and session and checks expiry in the update itself. PHP decides whether to prompt for login from the result. Counting sessions is a separate read that never refreshes activity.

See [sessions and cleanup](sessions.md) for the inactivity limit, cleanup
interval, multiple sessions and counting rules.
