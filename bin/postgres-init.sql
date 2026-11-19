-- Databases created on first start of the compose volume. Tasks that need isolation
-- (concurrency tests, parallel lanes) create their own wk_* database and pass it with DB_DATABASE.
CREATE DATABASE wk_waybill_safe;
CREATE DATABASE wk_waybill_safe_test;
CREATE DATABASE wk_input_run;
CREATE DATABASE wk_input_run_test;
CREATE DATABASE wk_package_test;
