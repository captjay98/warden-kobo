php artisan test && php .kiro/hooks/tests/run.php
php artisan test; php .kiro/hooks/tests/run.php
node -e "console.log(1)" && php .kiro/hooks/tests/run.php
python3 -c "print(1)"; ls .kiro/hooks
php -r "echo 1;" && cat .kiro/hooks/scripts/lib.php
cd waybill-safe && composer test && cd .. && php .kiro/hooks/tests/run.php
python3 -c "print(open('.kiro/specs/warden-kobo/tasks.md').read())"
node -e "console.log(require('fs').readFileSync('.kiro/specs/warden-kobo/tasks.md','utf8'))"
php -r "echo substr_count(file_get_contents('.kiro/specs/warden-kobo/tasks.md'), '[ ]');"
