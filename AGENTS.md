# Working on User API

## Start here

Read [PRINCIPLES.md](PRINCIPLES.md) and check Git status before editing. Use [PROJECT_MAP.md](PROJECT_MAP.md) to select the relevant component and [PROJECT_LOG.md](PROJECT_LOG.md) to check decisions. Generate application code only on explicit request. Distinguish the published design from the implementation checkout.

## Make the change

Explain the intended behavior, why it is needed and where the rule belongs. Trace an existing example before changing a shared interface. Preserve unrelated work. For a database change, identify the caller, inputs, authorized rows, results, side effects and required grants. Write comments explaining unusual constraints beside the code.

For each stored procedure, check the exact `procedure_verb_subject` name and which roles have `EXECUTE`. Verify that the application handles a denied call safely.

Review responsibilities in every language you touch. Trace one operation from its entry point. Check whether the names reveal side effects, whether an unrelated policy change would require editing the same function, and whether the same rule is implemented elsewhere.

## Verify and synchronize

Finish the requested rewrite before testing. Follow the [project checks](PRINCIPLES.md#testing-and-verification). Report actual results and remaining uncertainty.

Update affected maps, specifications and the project log together. Preserve available conversations separately from summaries, one file per conversation. Retain wording, roles, order and available timestamps. Mark gaps and redactions. Keep sensitive originals private and maintain the [conversation index](chats/CHAT_HISTORY.md).

Record meaningful decisions in `chats/`. Review the staged diff for secrets, personal details and unrelated changes. Synchronize reviewed guidance and notes with GitHub. Verify the destination branch contains the intended files. Keep unpublished application changes separate from documentation-only updates.
