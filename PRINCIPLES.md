# User API engineering principles

## Project purpose

Provide independent service backends with registration, local password authentication and sliding sessions. Keep each service’s users and credentials isolated.

## Coding style preferences

Preserve existing behavior unless a change is requested. Match nearby code and use plain PHP, HTML, CSS and JavaScript. Prefer explicit control flow when shorthand obscures intent. Keep changes small enough to review independently.

## Design and UI principles

Keep service registration, approval and recovery forms simple and server-rendered. Display new service tokens only to the intended recipient. Keep service tokens out of end-user browsers.

## Architecture decisions

Use object-oriented PHP, MySQLi and MySQL. Keep versioned JSON routes separate from admin forms. Business code decides which operation to request. The database enforces ownership and state conditions. Follow the [HTTP contract](docs/api.md) and [service lifecycle](docs/services.md).

## Readability and maintenance

A maintainer should be able to follow a request from input to outcome, predict what it changes and locate the rule behind each decision. Clear names show what happens. Comments preserve the reasons and constraints a future maintainer might otherwise miss.

Judge responsibility by what can change independently. Several steps can serve one purpose, and even a short function can hide unrelated work. A mismatch between layers deserves investigation before anyone treats it as an architectural choice.

## Single responsibility

**Apply single responsibility in PHP, SQL, JavaScript, Python and every other language.** Give each module or class one reason to change and each function, method or procedure one clearly named job. A change to one rule should have one obvious place to make it.

A workflow may coordinate several steps. Keep their order visible and delegate details that change independently. Name actions so callers can tell which ones write data, send messages or redirect. Keep related steps together when splitting them would only force readers to jump between files.

A method named `render` should only display prepared data. Make state changes explicit in the request handler before rendering. Changing cookie policy should leave the page template and service approval logic untouched.

A session check must never revive an expired session. The procedure matches the service, user and session and checks expiry in the update itself. PHP decides whether to prompt for login from the result. Counting sessions is a separate read that never refreshes activity.

## Database design and access

**Treat the database as a black-box API. Separate data access from business logic by giving each endpoint one responsibility.**

The application decides which operation to call and when. Each endpoint defines who may call it, what inputs it accepts, what it returns or changes, and how it reports failure. Callers can rely on that contract even when the underlying tables or queries change.

All runtime SQL goes through named stored procedures. Use `DB_class::call_stored_procedure` with a fixed procedure name and bound values. Keep API, administrator and shared routines in separate groups so setup can grant each account only the calls it needs.

### Why use stored procedures

**Limit access.** Grant each runtime account `EXECUTE` only on the procedures it needs. Keep table privileges with a restricted routine owner. A compromised connection can still call granted routines, so each routine must restrict the rows, state changes and fields it exposes. The application must authenticate the caller before invoking it.

**Keep a rule in one place.** PHP and future clients can call the same database operation. A change to its internal query should leave callers alone when its inputs and results stay the same.

**Reduce round trips.** Keep related database work for one operation together. A conditional update and its result can travel in a single call. Measure performance when it matters. Combining unrelated actions behind an operation flag adds complexity without that benefit.

### How to call a procedure

Choose the procedure in code. Validate input, authorize the caller and pass typed values through the helper. Apply row and state restrictions inside the procedure. Return only the fields needed for that operation. Database-generated JSON can go directly to an API client when it matches the response contract and contains no internal data.

## User API decisions

- **All runtime database access goes through stored procedures.** Use object-oriented PHP with MySQLi and `DB_class`. The API and administrator accounts have separate routine grants. Composer setup uses separate privileges to install the schema, create accounts and bootstrap the first administrator. Keep installation credentials out of runtime configuration.
- **Concurrency is a separate decision.** Use conditional writes for the current operations. For example, rotate a token only if the expected generation still matches. Let MySQL handle ordinary statement locking. Avoid explicit transactions and manual locks for these flows. Revisit this decision if a future workflow requires several writes to succeed or fail together.
- **Credential handling is a design requirement.** Centralize password derivation and verification in database routines so language clients never receive salts or password hashes. Use a vetted password derivation function with a fresh salt per password. A single SHA-256 digest is unsuitable. Use [ordinary schema routines](docs/passwords.md) on stock MySQL. Never require server extensions, native plugins or a compiler. Keep password verification inside database procedures.
- **Isolation.** Scope users and sessions to a service. Keep service tokens on the backend. Approval precedes access. Rotate on the first authenticated call after three hours. For ten seconds the old token retrieves the same replacement. Recovery requires the service password and registered email confirmation. IP restrictions are optional.
- **User accounts.** Support local passwords. Suggest a change after six months. Allow multiple sessions per user. A successful check extends activity, while counting never does. Enforce 15 days of inactivity independently of per-user cleanup every 24 hours. External login remains future work.

## Security principles

Keep deployment credentials outside Git. Never trust a submitted identifier as proof of ownership. Check permissions on the server even when the interface hides an action. Escape output for its HTML context and keep passwords, tokens and personal data out of logs, fixtures and session notes.

## Naming conventions

Use descriptive snake_case methods and parameters. Name procedures `procedure_verb_subject`. Use `procedure_refresh_active_user_session` and `service_id`. Keep session creation, refresh, cleanup and counting separate.

## Writing good comments

Document each new helper or model operation near its definition. Explain its purpose, expected inputs, output, side effects and any unusual conventions. Describe why a safeguard exists. Explain why a rotation retry retrieves the replacement another request already issued. A second rotation would invalidate the first response. Update comments with the behavior they describe.

## Things to avoid

Protect uncommitted work. Avoid broad refactors, duplicate helpers, unrelated operations hidden behind an action flag and new dependencies without approval. Keep workstation-specific memory files private.

## Testing and verification

Run `php -l` on changed PHP files when available and lint the broader affected tree after larger edits. In an implementation checkout, run `composer test` and `composer test-integration` against a disposable MySQL instance. Check cross-service denial, expiry, rotation overlap, recovery replay and denied direct SQL. A documentation-only checkout cannot run these suites. Report any checks that could not run and why.

## User preferences

Explain what changed and why. Synchronize `PRINCIPLES.md`, `AGENTS.md` and [reviewed session records](chats/engineering-decisions.md) through GitHub for continuity across machines. Keep these paths tracked. Review every public change for sensitive information before pushing.
