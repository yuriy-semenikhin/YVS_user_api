# Application source

Start at [public/index.php](../public/index.php) to see how dependencies are connected. The [class map](bootstrap.php) lists the runtime files.

| Directory | Responsibility |
| --- | --- |
| [Controllers](Controllers/) | Route API requests and form submissions |
| [Services](Services/) | Coordinate business operations such as login, token recovery and session refresh |
| [Models](Models/) | Map named operations to stored procedures and their parameters |
| [Database](Database/) | Execute bound calls and read results through DB_class |
| [Security](Security/) | Enforce password, network, rate and form policies and protect tokens |
| [Http](Http/) | Parse requests, render pages and send JSON |
| [Helpers](Helpers/) | Validate service IDs and deliver recovery email |

Follow a session check from [ApiRouter](Controllers/ApiRouter.php) through [UserSessions](Services/UserSessions.php) and [SessionModel](Models/SessionModel.php) to [the SQL procedures](../database/api_procedures.sql). The service requests cleanup after a successful refresh. Counting reads the active total without changing sessions.
