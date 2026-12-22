# HTTP requests

1. [public/index.php](../public/index.php) loads [bootstrap.php](../src/bootstrap.php),
   checks installation and HTTPS, then opens the configured database connection for any route.
   Setup in progress returns 503. Insecure production requests return 403.
2. [ApiRouter::dispatch_api_request](../src/Controllers/ApiRouter.php) checks the path and method
   (404 or 405), then runs [service authentication and rotation](services.md#api-access).
3. [ApiRequest::read_json_body](../src/Http/ApiRequest.php) checks POST media type,
   body size and JSON (415 or 400). Registration and login record a
   [password attempt](database.md#attempts) before `read_password`. Login and session checks use `read_user_id`.

| Route under `/api/v1` | Next operation |
| --- | --- |
| POST /users | [Register](authentication.md#registration) |
| POST /sessions | [Log in](authentication.md#login) |
| POST /sessions/check | [Refresh](sessions.md#refresh) |
| GET /users/{user_id}/sessions/count | [Count](sessions.md#count) directly from the path |

The front controller catches [Problem](../src/Http/Problem.php) and hides
unexpected errors behind 500. [JsonResponse::send_json_response](../src/Http/JsonResponse.php)
includes any rotated `new_token` even on failure. See the [API contract](../docs/api.md).
Browser requests follow the [form path](operations.md#forms).
