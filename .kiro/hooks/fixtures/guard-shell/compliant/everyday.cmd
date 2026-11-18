composer test
composer install
php artisan test
php artisan migrate
php .kiro/hooks/tests/run.php
php .kiro/hooks/tests/ready.php
npx playwright test
npx playwright test e2e/waking-waybill.spec.ts
npm run build
grep -rn "DROP TABLE" packages/
rg "TRUNCATE" packages
cat database/migrations/x.php | grep -i drop
echo "DROP TABLE is blocked" > /tmp/note.txt
truncate -s 0 /tmp/x.log
rm file.txt
rm -f /tmp/x.txt
rm -rf /tmp/wk-hooks-live
rm -rf /private/tmp/x/y
rm -rf node_modules
rm -rf waybill-safe/vendor
rm -rf packages/warden-kobo/vendor/composer
rm -rf .build/waybill-safe
rm -rf waybill-safe/bootstrap/cache/views
rm -rf waybill-safe/storage/framework/views/*
rm -rf test-results
docker compose up -d
docker compose ps
git status && git diff --stat | head -5
git status; php .kiro/hooks/tests/run.php
true || false
ls -la | grep -v x
rm -rf node_modules 2>/dev/null
rm -r /tmp/wk-scratch 2>&1
rm -rf vendor > /tmp/rm.out
rm -rf waybill-safe/vendor 2> /dev/null
rm -rf .build/waybill-safe >/dev/null 2>&1
