# Project log

## One runtime MySQL account

The owner confirmed that every PHP route must use one MySQL login. The route-specific logins described below added a second credential to configure and rotate. Setup now grants one account per-procedure `EXECUTE`. PHP checks the administrator session before allowing service management. See the [owner's correction](chats/principles-reconciliation.md#runtime-database-account) and the [upgrade for existing installations](docs/database.md#upgrading-from-two-runtime-logins).

On disposable MySQL 8.4.13, both a fresh installation and an upgrade from `a9a32c8` passed the HTTP integration suite using one runtime login. MySQL denied direct table access and exposed exactly the 21 procedures used by the models.

## Database administrator and runtime permissions

The [installer](bin/setup.php) uses the existing database administrator as the routine definer. After setup the application retains only API and web administration connections with per-procedure EXECUTE grants. This supersedes the earlier locked-owner design. The [database guide](docs/database.md) covers existing installations.

## Apply file and naming principles across the implementation

[Owner request](chats/principles-reconciliation.md#implementation-follow-up).
Replaced ambiguous service and user identifiers in the active five-table
schema and carried their names through MySQL routines, PHP, browser fields
and tests. The public JSON contract stays stable. See the [transfer guide](docs/database.md#moving-data-from-the-previous-five-table-schema)
for existing installations and [form changes](docs/services.md) for automation.

The [maps](PROJECT_MAP.md) now trace HTTP dispatch, authorization, model
calls, writes and failures. The tests compare model signatures with installed
procedures and verify that denied database calls reveal no internal details.
The saved task and historical drafts retain their original wording.

## File organization and PHP responsibilities

The [file organization discussion](chats/principles-reconciliation.md)
clarified that KISS applies to file boundaries. Keep related steps together
and document the execution path. Added [general file rules](PRINCIPLES.md#file-organization-and-traceability)
and [PHP responsibilities](PRINCIPLES.md#php-file-structure-and-responsibilities).
This guidance change leaves existing files and workflows in place.

## Reconciliation after d3da21c

The [map and chat discussion](chats/principles-reconciliation.md) identified
rules that were difficult to find after reorganizing the principles. Compared
both guidance files across main history with sections 11 and 12 of the saved
task. Restored map creation, conversation handling, decision tracking and
portability in [general principles](PRINCIPLES.md#project-maps). Restored the
[responsibility table](docs/architecture.md#where-to-change-a-rule) from
15d12ce and checks for denied database operations in [AGENTS.md](AGENTS.md).

The stored procedure design and implemented setup supersede the early
hosting assumptions and template-only instructions. See [design](docs/design.md)
and [setup](README.md). Session timing remains in [session design](docs/sessions.md).
The full conversation export is still missing.

## Principles and design

Apply KISS first, then single responsibility. Preserve one searchable name per concept. Compare branches before revising shared rules. Keep [system decisions](docs/design.md) separate from [principles](PRINCIPLES.md).

## Single responsibility in application code

Apply the [same ownership rule](PRINCIPLES.md#single-responsibility) across languages. Keep state changes explicit and separate from rendering.

## Cross-machine documentation

Synchronize reviewed principles, agent instructions and session records with GitHub. See the [decision summary](chats/engineering-decisions.md).

## Engineering guidance update

Added single responsibility, clear naming, minimal dependencies and comment quality to [the principles](PRINCIPLES.md). Business workflows can remain in application code. Each rule has one authoritative implementation.

## Current database policy

The owner confirmed support for stored procedures. Runtime calls require them. The decision to avoid explicit transactions and manual locks is independent of host support. See [principles](PRINCIPLES.md) for role boundaries and the pending password migration.

## Historical records, superseded where they conflict with the current policy

Chronological summaries; these do not replace original conversations. All entries
below are dated 2026-09-18; exact message timestamps are unavailable.

- Initial review: service-specific users, backend service access and 15-day sliding
  sessions clarified. [Initial summary](chats/01-initial-design.md).
- Scaffold created, then database helper imported unchanged at user request.
  [Structure](chats/02-project-structure.md), [database context](chats/03-database-helper.md).
- Authentication clarified: local passwords only now; six-month advisory, no forced
  change. Future external-provider accounts must not have local passwords.
  [Authentication summary](chats/04-authentication-decisions.md).
- Documentation clarified: small selective maps and indexes reduce context loading.
  [Navigation summary](chats/05-documentation-navigation.md).
- Saved expanded technical task located: section 11 requires root PRINCIPLES.md,
  PROJECT_MAP.md, PROJECT_LOG.md, focused maps and separate original conversations.
  Added those documents; preserved earlier summaries and labelled history gaps.
  [Available transcript excerpt](chats/2026-09-18-documentation-conversation.md).
- Saved task explicitly prohibits transaction/stored-procedure dependencies and
  introduces pending service registration and approval. Earlier conflicting
  assistant defaults are superseded. No application code was changed.

- Documentation reconciliation: retained the saved task unchanged and integrated
  its requirements with prior discussion in focused design documents. Preserved
  local-only passwords, password_set_at/advisory, per-user count default and the
  imported helper/class pattern. Removed obsolete transaction, fixed-grace and
  provider-schema requirements from current docs. Earlier extra admin/API features
  are labelled optional. [Conversation excerpt](chats/2026-09-18-documentation-conversation.md).

- Database task: user authorized a normalized design document, full field and index
  explanations, and MySQL server installation SQL. Generated revision 001 with
  services, users, user sessions and administrators; no server connection or PHP
  edits. Selected provisional MyISAM for the no-transactions hosting constraint;
  asked for server/version support. Design sources are small and indexed.
  [Request record](chats/2026-09-18-documentation-conversation.md),
  [schema design](docs/database.md). Static checks passed; no local MySQL runtime
  is available, so execution remains unverified.

- Hosting clarification: user instructed us to assume the worst for free hosting.
  Adopted MyISAM as the baseline, control-panel import as the primary route, and
  no dependency on shell, remote access, privileged features or scheduled jobs.
  Retained the existing simple DDL; no server deployment performed.

- Replaced the tracked helper with a [placeholder template](src/Database/README.md).
  The working copy is ignored. Earlier commits still contain the original settings.

## Implementation update

The owner authorized code and tests. Current requirements supersede the original hosting assumptions. Runtime SQL uses stored procedures with restricted accounts, without explicit transactions or record locking. Composer creates the first administrator. Rotation allows a ten-second overlap, with optional IP rules and password plus email recovery.

Implementation choices include MySQL 8.4, PHP 8.6.1, portable Argon2id hashes, 15-minute recovery links and multiple services per email. The [API](docs/api.md) defines the delegated contracts. The current [schema](database/schema.sql) replaces draft 001 for fresh installations. Git history was rewritten. Keep any credentials from other projects out of this deployment.

Tests ran locally. Live server configuration, SMTP delivery and deployment remain unverified. Password changes, user logout, external login and bulk revocation remain outside this release.

## Naming and responsibility revision

Split service administration, session operations, registration, recovery and authentication into named procedures. Installer permissions follow the procedure group. PHP entry points are indexed in [architecture](docs/architecture.md). This is a fresh-install release. Replacing the PHP files alone does not upgrade a database from the previous build.

## Database verification and form separation

Composer installs the [SQL password function](docs/passwords.md) within the application schema. No server extension is needed. Rendering accepts prepared data. Counts leave sessions untouched. Successful login and refresh trigger due cleanup.

## PHP source organization

Controllers route requests. Services coordinate business decisions. Models own procedure calls. See the [source guide](src/README.md) for a session example. HTTP contracts and SQL definitions are unchanged.

## Step 0 verification at c05a3a3

All 39 tracked PHP files passed lint. Both Composer suites passed with PHP
8.4.28 and disposable MySQL 8.4.13 over a local socket. The Docker build
ran out of disk space, so PHP and Composer ran outside the container.
No application or test changes were needed.

## Policy and maintenance fixes following c05a3a3

The [review discussion](chats/policy-review.md) established that operational
limits must be adjustable independently of deployment. The [principles](PRINCIPLES.md)
now describe portable documentation and naming objectives. The administrator
uses the shared runtime account with explicit authorization.

Added [13 settings and an upgrade](docs/policy.md). Session and previous-token
deadlines survive policy changes. Recovery email uses the deadline saved by
MySQL. Renamed configuration and form inputs, shared service ID validation,
clarified operation names and contracts, and moved duplicate handling to
registration. Expired admin actions redirect without consuming a login attempt.
The JSON API is unchanged. Service state rules and historical database example
filenames remain open for separate review.

PHP 8.4.28 lint passed for 41 files. Both Composer suites passed with
96 integration checks on disposable MySQL 8.4.13. An upgrade rehearsal
using the c05a3a3 schema retained live and expired session status and an
expired previous token. All relative Markdown file links resolved.

## Transferable engineering practices

Added [general principles](PRINCIPLES.md#general-engineering-principles)
and objectives for small MVC components, reusable HTML rendering, configurable
rules, readable stored procedures and consistency across contributors.
The [discussion](chats/policy-review.md#transferable-practices) explains why
these standards must stand on their own. This guidance leaves the current
templates, SQL and proposed service action mapping unchanged.

## Chat branches and testing

[Workflow changes](chats/user-api-workflow.md) isolate each chat on its own branch, retain `main` for publication and reuse the existing testing environment.
