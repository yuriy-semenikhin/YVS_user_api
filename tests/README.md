# Verification

Follow [the setup guide](../README.md) from the project root.

- [Unit tests](unit/run.php) check password length boundaries, authenticated encryption and IPv4/IPv6 rules.
- [Integration tests](integration/run.php) install a random schema, verify PBKDF2 interoperability, independent salts, read-only counts and denied privileges and exercise real HTTP forms and JSON routes. A privileged fixture connection changes timestamps to check exact expiry rules without waiting days. Recovery mail is captured locally. No deployed service is contacted.
- Automated checks do not prove external email delivery, proxy configuration or live TLS. Verify those separately on staging. No production data is needed.
