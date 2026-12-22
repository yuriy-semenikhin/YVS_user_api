# Verification

Follow [the setup guide](../README.md) from the project root.
The unit suite checks class filenames and database boundaries. The integration
suite verifies that setup creates one MySQL account, that its grants match the model procedures, and that service approval requires an administrator session. It submits the browser fields,
checks malformed session IDs and temporarily revokes a routine grant to verify
a generic HTTP failure. The child PHP server receives only PHP configuration
and library path settings from its parent.

- [Unit tests](unit/run.php) check password length boundaries, authenticated encryption and IPv4/IPv6 rules.
- [Integration tests](integration/run.php) install a random schema, verify PBKDF2 interoperability, independent salts, read-only counts and denied privileges and exercise real HTTP forms and JSON routes. A privileged fixture connection changes timestamps to check exact expiry rules without waiting days. Recovery mail is captured locally. No deployed service is contacted.
- Automated checks do not prove external email delivery, proxy configuration or live TLS. Verify those separately on staging. No production data is needed.

Policy tests change limits and timing through the fixture connection. They
check missing settings, invalid overlap, stored deadlines, email content,
duplicate registration and expired admin actions. To rehearse the
[upgrade](../docs/policy.md#upgrade-from-c05a3a3), use a separate disposable
copy of c05a3a3 with live and expired sessions. Compare expiry against the
old function and previous-token issue time before and after the migration.
