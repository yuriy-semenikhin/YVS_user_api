# Security boundaries

Only expose public/ over TLS. Use a dedicated schema and local socket. Keep deployment secrets, runtime session files and backups private. The old imported helper and example are excluded from runtime use. Rotate any credentials previously disclosed.

[Database routines](passwords.md) verify passwords. PHP enforces IP restrictions, password policy and administrator sessions. A compromised web process or stolen database account can abuse the procedures it can execute. Routine grants limit direct SQL access but cannot replace application authentication. Every route connects with the same MySQL login. The administrator session authorizes service management actions in PHP.

Use a trusted REMOTE_ADDR. Ignore client-supplied forwarding headers. Rate limits use [configurable windows](policy.md) of five minutes by default per source IP for forms and per source IP and service for password operations. Add perimeter limits for public traffic. Keep service tokens on the backend. Treat setup, admin and recovery displays as secrets. PHP mail requires a configured local mail transport. Test delivery and restrict access to the registered mailbox.
