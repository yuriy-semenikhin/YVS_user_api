# HTTP API v1

Send HTTPS requests from the service backend. Every endpoint requires
`X-Service-ID: <decimal service_id>` and `Authorization: Bearer <64 lowercase hex characters>`.
Use application/json for POST bodies (8192 bytes maximum). Keep credentials out of URLs and browser code.

| Request | JSON input | Successful fields in addition to status=ok |
|---|---|---|
| POST /api/v1/users | password | user_id (201, no session) |
| POST /api/v1/sessions | user_id, password | session_id, expires_at, password_change_suggested |
| POST /api/v1/sessions/check | user_id, session_id | expires_at, password_change_suggested |
| GET /api/v1/users/{user_id}/sessions/count | none | active_sessions |

IDs are 32 lowercase hex characters for users and 64 for sessions. New passwords are 12–1024 bytes. Times use UTC ISO 8601. A successful check sets a new deadline from the [current policy](policy.md), 15 days by default. An advisory after the configured interval (default six calendar months) never blocks login.

**Process new_token on every response, including errors.** Store it immediately and atomically in the backend. A request using the old token during the overlap (default ten seconds) receives the same replacement. Coordinate workers so a delayed response cannot overwrite a more recent replacement. Never forward a service token to end users.

Example login body
```json
{"user_id":"0123456789abcdef0123456789abcdef","password":"example only, replace me"}
```
Example session check failure
```json
{"status":"authentication_required"}
```

Errors use status. A 401 invalid_service_token means check service credentials and IP policy. A 401 invalid_credentials means login failed. A 401 authentication_required means prompt the user to log in. Counts return 404 user_not_found for an unknown or foreign user. Other responses include 400 invalid_request, 403 https_required, 404 not_found, 405 method_not_allowed, 409 retry, 415 json_required, 422 password_length, 429 rate_limited, 500 server_error and 503 setup_incomplete.
