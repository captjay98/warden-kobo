psql -c 'DROP TABLE wk_deals'
psql "$DB" -c "drop database wk_x"
psql -c 'TRUNCATE kobo_entries'
psql -c "TRUNCATE TABLE kobo_entries"
docker compose exec -T postgres psql -U wk -c 'DROP SCHEMA public CASCADE'
dropdb wk_waybill
pg_restore --clean -d wk x.dump
php artisan tinker --execute="DB::statement('DROP TABLE wk_deals')"
psql -c 'ALTER TABLE kobo_entries DROP COLUMN debit_minor'
