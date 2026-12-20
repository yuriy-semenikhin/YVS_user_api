# Deployment requirements

The published design requires MySQL stored procedures and per-routine grants. The earlier control-panel-only deployment plan is obsolete. Do not deploy the revision 001 schema by itself.

Composer setup needs installation privileges to create the schema, routines, locked routine owner, restricted runtime accounts and first administrator. Keep setup credentials separate from runtime configuration. Verify that API and administrator accounts can execute only their respective routines and cannot query tables directly.

Expose only public/ over HTTPS. Keep credentials, logs and private application files outside the web root. Verify the database password derivation capability and mail delivery on the target server before deployment.
