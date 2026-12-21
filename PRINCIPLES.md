# User API engineering principles

## General engineering principles

### 1. KISS — Keep It Simple, Stupid

Apply KISS first in every project. Choose the simplest readable solution that
meets the requirements. Justify added complexity with a concrete need.
Preserve existing behavior unless a change is requested. Match nearby code,
prefer explicit control flow when shorthand obscures intent and keep changes
small enough to review independently.

### Single responsibility

**Apply single responsibility in PHP, SQL, JavaScript, Python and every other language.** Give each module or class one reason to change and each function, method or procedure one clearly named job. A change to one rule should have one obvious place to make it.

A workflow may coordinate several steps. Keep their order visible and delegate details that change independently. Name actions so callers can tell which ones write data, send messages or redirect. Keep related steps together when splitting them would only force readers to jump between files.

Give each variable one meaning throughout its lifetime. Keep rendering separate
from state changes. A method named `render` should only display prepared data.
Make changes explicit in the request handler before rendering.

### One concept, one name

Give each concept one descriptive, searchable name throughout the entire
codebase. Preserve spelling and word order across languages, including inputs,
parameters, database fields and outputs. Only language syntax and established
prefixes may vary. Different concepts need distinct names.

A search for `user_id` should trace the same identifier through form fields,
JavaScript, JSON, PHP (`$user_id`), a database column (`user_id`) and a stored
procedure variable (`var_user_id`). Avoid aliases such as `id`, `uid` and `userId`.

### Preserve decisions across branches

Before editing shared guidance, fetch the current default branch and compare
its guidance with the working branch and their common ancestor. Preserve
independent changes and resolve contradictions explicitly. Never replace
newer guidance with an outdated branch copy. Verify the destination branch
and its contents after pushing.

Keep general principles separate from project rules. Put system behavior,
timing, configuration and implementation choices in design documentation.

### Readability and maintenance

A maintainer should be able to follow a request from input to outcome, predict what it changes and locate the rule behind each decision. Clear names show what happens. Comments preserve the reasons and constraints a future maintainer might otherwise miss.

Judge responsibility by what can change independently. Several steps can serve one purpose, and even a short function can hide unrelated work. A mismatch between layers deserves investigation before anyone treats it as an architectural choice.

### Writing good comments

Document each new helper or model operation near its definition. Explain its
purpose, inputs, output, side effects and unusual conventions. Explain why
safeguards exist and update comments when behavior changes.

### Security principles

Keep deployment credentials outside Git. Never trust a submitted identifier as proof of ownership. Check permissions on the server even when the interface hides an action. Escape output for its HTML context and keep passwords, tokens and personal data out of logs, fixtures and session notes.

### Scope and review

Protect uncommitted work. Avoid broad refactors, duplicate helpers, unrelated operations hidden behind an action flag and new dependencies without approval. Keep workstation-specific memory files private.

## User API project principles

Apply the general principles above to every layer of this project.
See [system design](docs/design.md) for architecture, behavior and policy.

### Service isolation

Keep each service’s users and credentials isolated. Check ownership on every
operation. Keep service tokens on the backend and disclose new credentials
only to the intended recipient.

### Database access

**Treat the database as a black-box API. Separate data access from business logic by giving each endpoint one responsibility.**

The application decides which operation to call and when. Each endpoint defines who may call it, what inputs it accepts, what it returns or changes, and how it reports failure. Callers can rely on that contract even when the underlying tables or queries change.

### Naming conventions

Use descriptive snake_case methods and parameters. Name procedures
`procedure_verb_subject`, for example `procedure_refresh_active_user_session`.
Keep the subject recognizable across operations. Use `service_id` for the
service identifier. Give session creation, refresh, cleanup and counting
separate names and responsibilities.

### Testing and verification

Run `php -l` on changed PHP files when available and lint the broader affected tree after larger edits. In an implementation checkout, run `composer test` and `composer test-integration` against a disposable MySQL instance. Check cross-service denial, expiry, rotation overlap, recovery replay and denied direct SQL. A documentation-only checkout cannot run these suites. Report any checks that could not run and why.

### User preferences

Explain what changed and why. Synchronize `PRINCIPLES.md`, `AGENTS.md` and [reviewed session records](chats/engineering-decisions.md) through GitHub for continuity across machines. Keep these paths tracked. Review every public change for sensitive information before pushing.
