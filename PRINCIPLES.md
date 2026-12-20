# Project principles

## Single responsibility and clear naming

A change to one rule should have one obvious place to make it.

- Give each class one reason to change and each function, method or stored procedure one clear operation. Split unrelated actions selected by a flag or operation code into named operations.
- Name operations with a verb and a specific subject. Name parameters and variables for what they represent, including units when relevant. Follow the project's naming conventions.
- Keep workflow decisions in the application layer, request and response handling at the HTTP boundary, and data integrity and access restrictions in the database. Keep connection helpers focused on database calls. Choose one authoritative implementation for each rule and have callers reuse it.
- Keep dependencies small and explicit. Add an abstraction only when it solves a concrete problem. Preserve independent permission checks at each trust boundary.

## Writing good comments

Explain why a decision matters where a future maintainer might reasonably change it. Document surprising constraints, security assumptions, side effects and edge cases close to the code they affect. Use clear names for routine steps. Update or remove stale comments whenever behavior changes. Keep secrets and personal data out of examples.

## Project example

Keep service approval and rejection separate. A rule for how long a previous token remains valid belongs in one token validation operation. A useful comment explains why the overlap exists, for example `// Concurrent requests may still carry the previous token while the client saves its replacement.` Keep the duration in the implementation so the comment cannot drift from it.

## Project requirements

Current sources: [technical task](technical_task.md) and explicit user corrections
recorded in the [project log](PROJECT_LOG.md). Proposals remain proposals.

1. Generate no application code without explicit instruction. Database design and MySQL DDL are now explicitly authorized; PHP application
   implementation is not yet requested.
2. Keep implementation simple for the owner's personal services and stated low
   concurrency; add no architecture or features without a demonstrated need.
3. Use object-oriented PHP, MySQL and MySQLi; no PDO. Choose and record the latest
   stable PHP version when implementation starts.
4. Do not depend on transactions or stored procedures: hosting does not support them.
5. Isolate every user and session by service. Backend service credentials must
   never become browser credentials.
6. Support local passwords only now. Store password hashes and password_set_at;
   suggest a change after six months without enforcing it. External login is
   future scope only; those future accounts must not have a local password.
7. Sessions expire after 15 days of inactivity; validate expiry independently of
   cleanup, which is checked per user after 24 hours.
8. Keep knowledge portable using project-relative links, focused maps and a compact
   root index. Load only sources relevant to the task.
9. Preserve original conversations separately from summaries. Mark missing history
   explicitly; never reconstruct missing wording. Keep secrets out of shared records.
10. Keep confirmed requirements, assistant defaults, proposals and open decisions
    distinct. Update affected maps and the project log when they change.

11. Combine the saved specification with explicit conversation decisions; omissions
    in the saved task do not erase password-age or local-only scope decisions.
12. Track only the DB_class template with placeholders. Keep db_class.php local.
    Follow its simple domain-class usage pattern; safe SQL handling is required,
    but a prepared-statement rewrite is not mandated.
13. Count active sessions per user within a service as the delegated default;
    service-wide metrics are outside current scope. This is not a benchmark claim.
14. Pending service requests require administrator approval before credentials
    allow API access. Admin bootstrap remains open.

The saved task proposes token confirmation and endpoint contracts; they are not
finalized. See [open decisions](PROJECT_LOG.md#outstanding-decisions).
Earlier [design notes](docs/legacy-design-notes.md) are historical, not authoritative.

Schema revision 001 is generated, not deployed. Its engine assumption, field
definitions, normalized relationships and index rationale are in
[the database design](docs/database.md). Assume restricted free hosting: MyISAM,
control-panel import, no privileged features or background jobs. Actual execution
is unverified; do not require further server details to advance this design.
