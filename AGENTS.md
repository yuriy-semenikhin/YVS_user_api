# Working on User API

## Start here

Read [PRINCIPLES.md](PRINCIPLES.md) and check Git status before editing. Compare guidance with the current default branch before editing. Keep system decisions in [system design](docs/design.md). Use [PROJECT_MAP.md](PROJECT_MAP.md) to select the relevant component and [PROJECT_LOG.md](PROJECT_LOG.md) to check decisions. Generate application code only on explicit request. Distinguish the published design from the implementation checkout.

Follow the [map and record rules](PRINCIPLES.md#project-maps). Start at the
root map and load only relevant component maps. Consult indexed conversations
when prior decisions matter. Identify proposals, unresolved questions and
implementation gaps separately from confirmed requirements.

Create a new Git branch from current `main` for each chat. When publishing to GitHub, merge the chat branch into `main` and push `main`.

## Make the change

Explain the intended behavior, why it is needed and where the rule belongs. Trace an existing example before changing a shared interface. Preserve unrelated work. For a database change, identify the caller, inputs, authorized rows, results, side effects and required grants. Write comments explaining unusual constraints beside the code.

For each stored procedure, check the exact `procedure_verb_subject` name and whether the runtime account needs `EXECUTE`. Verify that the application handles a denied call safely.

Reuse an existing procedure when its purpose and permissions match. Otherwise
define a narrowly named operation. Never accept raw SQL or procedure names from
a request. Keep installation and grants separate from runtime calls. See the
[responsibility table](docs/architecture.md#where-to-change-a-rule).

## Review the implementation

Read the complete implementation of the operation before judging it. Trace inputs, decisions, side effects and failure paths across every layer. Follow a session check from the route through the procedure to the response. Compare its writes with the read-only session count.

Check names and comments against actual behavior. Identify where each rule lives and what would need to change if that rule changed. Use project decisions, tests and history to distinguish deliberate design from unfinished work or later maintenance changes. Flag uncertain intent explicitly.

Compare equivalent workflows using the same criteria. Read both complete implementations before making a project-wide comparison. If coverage is partial, name what you reviewed and limit conclusions to that scope.

## Verify and synchronize

Use the existing User API testing environment. If it is unavailable, report the access issue and leave the test setup unchanged.

Finish the requested rewrite before testing. Follow the [project checks](PRINCIPLES.md#testing-and-verification). Report actual results and remaining uncertainty.

Exercise the intended operation, invalid input and denied access. For permission
changes, verify that the runtime account can execute only model procedures and is denied direct table access.

Create missing maps and update responsibilities, interfaces, dependencies
and paths when they change. Verify relative links. Append available messages
to the correct conversation file and record gaps, topics and completeness in
the index. Import available exports without inventing missing history.

Update affected maps, specifications and the project log together. Preserve available conversations separately from summaries, one file per conversation. Retain wording, roles, order and available timestamps. Mark gaps and redactions. Keep sensitive originals private and maintain the [conversation index](chats/CHAT_HISTORY.md).

Record meaningful decisions in `chats/`. Review the staged diff for secrets, personal details and unrelated changes. Synchronize reviewed guidance and notes with GitHub. Verify the destination branch contains the intended files. Keep unpublished application changes separate from documentation-only updates.
