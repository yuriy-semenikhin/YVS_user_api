# Engineering decisions

Session summary. Original conversation timestamps were unavailable.

- Keep each rule in one identifiable place. Use descriptive names and explain the purpose and conventions of shared operations.
- All runtime SQL uses procedure calls by design. Application code owns workflows. Database-side password verification remains a migration requirement. The limited-hosting fallback described for Job Search Assistant does not apply here.
- Synchronize reviewed project guidance and session records through GitHub. This decision supersedes the earlier local-only preference. Keep private material outside the public repository.

See [project principles](../PRINCIPLES.md) for the current working conventions.

## Comparing implementations

Trace equivalent workflows across all layers before drawing conclusions. A partial review can support a finding about a specific operation. A project-wide verdict requires reading both projects in full.

## User API implementation

Keep password verification behind procedures for all account types. Separate form submission from rendering and use read-only session counts. See [deployment prerequisites](../docs/passwords.md).

## PHP responsibilities

Keep procedure names and parameter order in models. Services use named model operations. The unit suite checks class loading and flags direct database calls outside models and the database helper.

## Shared principles and project design

Decision summary. Apply KISS first and single responsibility second across
projects. Trace one descriptive name across languages. Reconcile branch
differences before changing guidance. Keep project rules separate from general
principles and record session timing in design documentation.

## Maintaining maps and conversation records

Decision summary. Keep map creation, conversation preservation, decision
tracking and portability explicit in the general principles. Maintain the
indexes with each affected change. See the [excerpt](principles-reconciliation.md).
