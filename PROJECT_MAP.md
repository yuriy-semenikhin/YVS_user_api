# Project map

PHP/MySQLi API for service-scoped local-password accounts and sliding sessions,
plus service requests and admin approval. See [setup and tests](README.md).

Start with [principles](PRINCIPLES.md) and [system design](docs/design.md). Load only the relevant map.

Trace a request from [HTTP dispatch](maps/api.md) or [form handling](maps/operations.md#forms).
Follow the operation to its model and [database call](maps/database.md#runtime).

For map maintenance, decision history and conversation records, follow the
[documentation map](maps/documentation.md).

| Component map | Responsibility |
| --- | --- |
| [API](maps/api.md) | Request/response contracts and HTTP handling |
| [Services](maps/services.md) | Registration, approval and token rotation |
| [Authentication](maps/authentication.md) | Local passwords and future-scope context |
| [Sessions](maps/sessions.md) | Activity, expiry, cleanup and counts |
| [Database](maps/database.md) | Setup, model calls, grants and rate limits |
| [Operations](maps/operations.md) | Admin, deployment and verification |
| [Documentation](maps/documentation.md) | Records and navigation |

[Technical task](technical_task.md) · [Project log](PROJECT_LOG.md) ·
[Conversation index](chats/CHAT_HISTORY.md)
