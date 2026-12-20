# Working on User API

Read [PRINCIPLES.md](PRINCIPLES.md) for the architecture and its rationale. Use [the project map](PROJECT_MAP.md) to find the relevant component. Read its focused documentation and check [the project log](PROJECT_LOG.md) for prior decisions. Generate application code only when explicitly requested.

## Before editing

Explain what will change, why it is needed and which component owns the rule. Trace one existing call from entry point to result. Identify the caller, required permissions and expected behavior before choosing where to edit.

## When changing a database operation

1. Reuse an existing procedure if its purpose and permissions match. Otherwise define one narrowly named operation, following the style of `procedure_refresh_active_user_session`. Document inputs, permitted rows, output and failure behavior.
2. Keep workflow decisions in the application. Use a fixed procedure name and bind values through the database helper. Never accept a procedure name or raw SQL from a request.
3. Enforce ownership and state conditions in the database operation. Return only required fields. Grant execution only to the appropriate role. Keep schema installation and grants separate from runtime calls.
4. Use names that explain what happens. Add a comment wherever a future maintainer needs to know why a constraint or unusual step exists.

## Before handing back the work

Finish the rewrite before testing. Exercise the intended operation, invalid input and denied access. For permission changes, verify the runtime account cannot read tables directly or call unrelated procedures. Report what you changed, why, what you verified and any untested assumptions.

Update affected specifications, maps and the project log together. Keep links relative. Distinguish current requirements, implementation gaps and historical decisions. When publishing documentation separately, check the actual target branch for conflicting guidance.

Preserve available conversations separately from summaries, one file per conversation. Keep wording, speakers, order and available timestamps. Mark gaps and redactions, never invent history or copy credentials, and keep sensitive material out of public commits. Maintain the [conversation index](chats/CHAT_HISTORY.md).
