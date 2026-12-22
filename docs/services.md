# Service lifecycle

Request a service at / with a name, recovery email, password and optional list of IP addresses or CIDRs. Each name/email pair is unique. An email can serve multiple independent services. The numeric request ID becomes usable only upon approval.

Browser form fields use `service_name`, `recovery_email`, `allowed_networks`,
`service_id`, `csrf_token`, `administrator_login` and `recovery_code`. Reload forms after
deploying this revision. Existing automation posting the earlier `name`, `email`,
`networks`, `id`, `login` or `code` fields must use the corresponding new names.
The `networks` action still saves the allowlist. Existing administrator sessions
require a new login. The recovery URL fragment format is unchanged.

Use /admin for approval, rejection, disabling, enabling, replacement and saving IP restrictions. Save network edits separately before approval. Disabling blocks all API calls. Enabling or resetting issues a fresh token with no overlap. Existing user sessions retain their own expiry.

With the [default settings](policy.md), at three hours, the next authenticated call conditionally replaces the current token. The generation check makes competing requests converge on the same replacement. The database clock starts the ten-second overlap at issuance. Previous-token calls receive the current token without extending that window. See [client requirements](api.md).

For a missed rotation use /recover with the service ID and password. The registered address receives a single-use link with its exact UTC deadline (15 minutes by default). The browser reads the fragment locally. An explicit POST invalidates both prior tokens and displays the replacement once. A newer recovery request supersedes the earlier one. IP policy applies to API traffic. Recovery does not change it. Contact the administrator if recovery fails.
