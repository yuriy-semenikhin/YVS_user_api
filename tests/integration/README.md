# Integration test requirements

Test procedure calls on a disposable MySQL instance. Verify service isolation, session expiry, concurrent token rotation and grants. Confirm that each role is denied direct table access and calls outside its assigned procedures.
