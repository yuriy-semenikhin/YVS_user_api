# User API engineering principles

## General engineering principles

### 1. Adding principles

> Do not rewrite principles file unless specifically instructed. When asked to add a principle... FOR FUCK SAKE........... Just ADD the new principle, do NOT remove anything else. In case of explicit contradictions...... ASK! JUST!!! FUCKING!!!!! ASK!!!!!!!!!!!!!!!!!!!!!

Do not rewrite the principles file unless the user explicitly requests it.
When asked to add a principle, add only that principle. Leave all existing
text, formatting and ordering intact. If the new principle directly contradicts
an existing rule, stop before editing, show both rules and ask the user how
to resolve the conflict. Wait for their answer.

### 2. KISS — Keep It Simple, Stupid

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

### Small MVC components

Apply single responsibility within each layer. Models handle data access.
Services coordinate business decisions and operations. Controllers select
the view and prepare the variables it needs, including inputs to rendering
functions. A shared layout holds the common page structure. Give each
distinct page its own body so one template need not branch on every route.

**Objective.** A maintainer can change one form without touching unrelated
pages, and change the shared layout once for all pages.

### Reusable HTML generation

Keep embedded code in HTML to displaying prepared values and calling small
rendering functions. Let each function generate one kind of element, such
as a list, dropdown or group of buttons. Keep iteration and markup for that
element together. Escape each value for its output context.

For example, the controller supplies a dropdown's field name, selected value
and ordered value-label pairs. The renderer knows how to build the control.
It never queries the database or decides which options a user may choose.

**Objective.** The same dropdown can display countries or agencies without
changes to its implementation. A reader can see the page structure without
tracing business logic through the HTML.

### Configurable data and rules

Identify information maintainers will need to change independently of code.
Keep it in one authoritative place that fits its structure. A configuration
table can hold individual settings. A relationship table can record which
existing actions are available in each state, with labels and display order.

Use the same eligibility rules to list actions and to check the current
state when a change is submitted. Check the caller's authority separately.
A displayed option may be stale by the time the request arrives.

**Objective.** A maintainer can make a routine change in one place without
searching through application code or redeploying it. The interface and
the operation continue to agree.

### One concept, one name

Give each concept one descriptive, searchable name throughout the entire
codebase. Preserve spelling and word order across languages, including inputs,
parameters, database fields and outputs. Only language syntax and established
prefixes may vary. Different concepts need distinct names.

A search for `user_id` should trace the same identifier through form fields,
JavaScript, JSON, PHP (`$user_id`), a database column (`user_id`) and a stored
procedure variable (`var_user_id`). Avoid aliases such as `id`, `uid` and `userId`.

Name operations with a verb and a specific subject. Include units when they
clarify a value. Give each rule one authoritative implementation and reuse it.
Check permissions independently at every trust boundary.

**Objective.** A reader should be able to tell what a variable represents
and what an operation does from the code that uses it. Use as many words
as clarity requires. Identify the object, the value or action, and any
side effect that matters to the caller. Set no word limit.

### File organization and traceability

**KISS applies to files and directories.** Give each file one clear purpose.
Keep related steps together when they change for the same reason. Split a
file when responsibilities change independently. A line count alone is no
reason to split it. Avoid a separate file for every small step.

Group related files under descriptive names. Keep paths shallow. Add a
directory only when it helps someone find the owner of a change. Avoid
catch-all files such as `utils.php`, `common.php` and `functions.php`.

Make each file’s purpose, callers, dependencies, results and side effects
easy to identify. Use names and explicit calls first. Add a short comment
where the boundary is unclear. Keep the call sequence in the component map
so each file need not repeat it.

For each operation, link the files in execution order from entry point to
result. Name the functions and procedures involved. Mark where data changes
and where failures return. A maintainer should be able to follow one request
without searching unrelated files.

### Preserve decisions across branches

Before editing shared guidance, fetch the current default branch and compare
its guidance with the working branch and their common ancestor. Preserve
independent changes and resolve contradictions explicitly. Never replace
newer guidance with an outdated branch copy. Verify the destination branch
and its contents after pushing.

Keep general principles separate from project rules. Put system behavior,
timing, configuration and implementation choices in design documentation.

### Project maps

Create a compact root map with a system overview, component responsibilities
and links to focused maps, principles, the project log and the conversation
index. Create a component map when an area needs its own navigation. List
interfaces, dependencies and actual paths. Link to the specification instead
of copying it. Start at the root and read only the maps needed for the task.

When behavior, ownership, dependencies or paths change, update the affected
maps and root links in the same change. Remove stale pointers and check links.

### Conversation history

Keep one file per conversation. Append later messages in order, preserving
wording, speaker roles and available timestamps. Maintain a searchable index
with topics, links and completeness status. Keep originals separate from
summaries. Mark gaps and redactions explicitly. Import available exports
to fill gaps. Never invent missing messages or replace a transcript with notes.
Keep sensitive originals private and publish only reviewed, safe records.

### Decisions and documentation

Keep a chronological project log. Record decisions, reasons, changes to
requirements, progress and open questions. Link to the relevant discussions.
Distinguish confirmed requirements, delegated defaults, proposals and observed
implementation gaps. Preserve superseded decisions as history and link to
their replacements. Consult the original discussion when intent matters.

Preserve established guidance when reorganizing files. Compare both versions
and account for each rule. Link to relocated material and explain any removal
or change in meaning. Update affected specifications, design documents, maps,
setup instructions and the log alongside the change.

### Portability

Keep guidance, maps, logs, reviewed conversation records and environment
requirements inside the project with relative links. A new maintainer must be
able to resume work without private memory or access to earlier chats.
Review changes for sensitive information before synchronizing through Git.

### Consistency across projects and contributors

Before introducing a pattern, read the project guidance and trace an
existing example. Consult relevant decisions and prior projects when
available. When a correction reveals a reusable lesson, identify the
underlying rule and its objective. Follow the approval rules for adding
principles. Keep project-specific choices in the project's design records.

Write each general rule so a human or AI assistant can apply it without
access to earlier conversations, another repository or a particular tool.
During review, compare equivalent operations for consistent responsibilities,
names, formatting, documentation and error handling. Explain any necessary
departure and record the reason.

**Objective.** Contributors can build on earlier work without repeated
instruction. A change of contributor should leave the codebase consistent
and mistakes easy to locate and correct in isolation.

### Readability and maintenance

A maintainer should be able to follow a request from input to outcome, predict what it changes and locate the rule behind each decision. Clear names show what happens. Comments preserve the reasons and constraints a future maintainer might otherwise miss.

Judge responsibility by what can change independently. Several steps can serve one purpose, and even a short function can hide unrelated work. A mismatch between layers deserves investigation before anyone treats it as an architectural choice.

### Writing good comments

Document each new helper or model operation near its definition. Explain its
purpose, inputs, output, side effects and unusual conventions. Explain why
safeguards exist and update comments when behavior changes.

Write comments near the decision they explain. Describe the constraint,
failure mode or reason someone might otherwise remove a safeguard. If a
comment just repeats the code, improve the name instead. Keep credentials
and personal information out of examples.

**Objective.** A maintainer should be able to use or change an operation
and predict its consequences without reverse-engineering the implementation.

Document each function, method and stored procedure beside its definition.
Explain its purpose, expected inputs and constraints, results, side effects
and failure conditions. Explain why unusual steps are necessary. Include
secondary writes such as cleanup, even when they leave the result unchanged.
For each safeguard, explain what could go wrong if it were removed.

### Readable stored procedures

Give each procedure a descriptive verb and subject. Begin with a structured
comment covering purpose, inputs and constraints, returned rows or output
parameters, failure conditions and side effects. Specify what an empty
result or zero affected rows means where relevant. Include secondary writes.

Use consistent indentation and spacing. Put major SQL clauses on separate
lines, align related columns and conditions, and separate logical operations
with blank lines. Explain unusual safeguards beside the statements they
protect, including why the order of operations matters.

**Objective.** A reader can tell what a call requires, what it returns or
changes, and how execution proceeds on success and failure.

### Security principles

Keep deployment credentials outside Git. Never trust a submitted identifier as proof of ownership. Check permissions on the server even when the interface hides an action. Escape output for its HTML context and keep passwords, tokens and personal data out of logs, fixtures and session notes.

### Scope and review

Protect uncommitted work. Avoid broad refactors, duplicate helpers, unrelated operations hidden behind an action flag and new dependencies without approval. Keep workstation-specific memory files private.

## User API project principles

Apply the general principles above to every layer of this project.
See [system design](docs/design.md) for architecture, behavior and policy.

### Project records and scope

Generate application code only on explicit request. Use the [root map](PROJECT_MAP.md)
and [documentation map](maps/documentation.md) to locate the [saved task](technical_task.md),
[decision log](PROJECT_LOG.md) and [conversation index](chats/CHAT_HISTORY.md).
Apply later explicit corrections to the saved task. Preserve earlier decisions
when a later summary simply omits them. Record unresolved conflicts.

Create a new Git branch from current `main` for each chat. When publishing to GitHub, merge the chat branch into `main` and push `main`. Check the published branch before updating
guidance and verify the resulting commit on GitHub.

### PHP file structure and responsibilities

Keep one PHP class per file. Match the filename to the class name exactly,
including case, followed by `.php`. For example, `SessionModel` lives in
[`SessionModel.php`](src/Models/SessionModel.php).

- Controllers receive requests and dispatch the requested operation.
- Services own business decisions and the order of steps.
- Models map named operations to stored procedures and own argument order.
- `DB_class` binds values, executes calls and reads results.
- Views render prepared data. Complete state changes before rendering.

Keep each responsibility in its existing home. Add a class only when it
has a distinct job. See the [source directory guide](src/README.md) and
[request flow](docs/architecture.md).

### Operational settings

Identify values likely to change during operation, including session
timeouts, token lifetimes and request limits. Give each one a single
authoritative setting in `policy_settings` with explicit units. Use named
procedures for runtime access. Reject missing or invalid settings and
preserve expiry decisions already made.

**Objective.** A database administrator can change a policy once without
editing PHP or redeploying stored procedures. Enforcement and user-facing
messages must agree, and expired credentials must stay expired.

### Administration as the first customer

Treat the administrator as the service’s first customer. Apply the same
service boundaries and stored procedure rules to administration. Use the
shared EXECUTE-only MySQL runtime account. Check administrator authorization
before invoking privileged operations.

**Objective.** Administration should exercise the same interfaces and
safeguards other customers depend on while keeping privileged actions
restricted to authorized administrators.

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

Keep approval and rejection separate. A comment on token rotation should
explain why a retry returns the replacement already issued. Rotating again
would invalidate the first response. Keep the duration in the implementation
and the [service design](docs/services.md).

### Testing and verification

Use the existing User API testing environment. If it is unavailable, report the access issue and leave the test setup unchanged.

Run `php -l` on changed PHP files when available and lint the broader affected tree after larger edits. In an implementation checkout, run `composer test` and `composer test-integration` against a disposable MySQL instance. Check cross-service denial, expiry, rotation overlap, recovery replay and denied direct SQL. A documentation-only checkout cannot run these suites. Report any checks that could not run and why.

### User preferences

Explain what changed and why. Synchronize `PRINCIPLES.md`, `AGENTS.md` and [reviewed session records](chats/engineering-decisions.md) through GitHub for continuity across machines. Keep these paths tracked. Review every public change for sensitive information before pushing.
