# Database access

Git tracks [db_class.example.php](db_class.example.php) with placeholders.
For a fresh checkout, run this once from the repository root.

```sh
cp -n src/Database/db_class.example.php src/Database/db_class.php
chmod 600 src/Database/db_class.php
```

Set the host, user, password and database name only in the ignored local
`db_class.php`. Never force-add it. Apply shared logic changes to the template
and sync them manually to existing local copies. Before updating an older
checkout, securely preserve any local settings because Git removes the old
tracked file. Rotate any credentials previously committed.

The helper is not integrated. Future domain
classes may extend it following the supplied usage example. Use MySQLi with safe
input handling. Bind procedure parameters through MySQLi. The imported helper is a historical example only.
See [database planning](../../docs/database.md) before implementation.
