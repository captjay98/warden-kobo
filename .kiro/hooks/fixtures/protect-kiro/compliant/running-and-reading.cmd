php .kiro/hooks/tests/run.php
php .kiro/hooks/tests/ready.php
php .kiro/hooks/tests/ready.php --strict
php .kiro/hooks/scripts/post-task-verify.php
php .kiro/hooks/scripts/post-task-verify.php --dry-run
php .kiro/hooks/scripts/build-state.php
php -l .kiro/hooks/scripts/lib.php
php .kiro/hooks/tests/run.php > /tmp/hooks.out 2>&1
php .kiro/hooks/tests/run.php 2>&1 | tail -5
php .kiro/hooks/tests/run.php 2>&1 | grep FAIL
cat .kiro/hooks/scripts/lib.php
head -50 .kiro/hooks/tests/run.php
ls .kiro/hooks
ls -la .kiro/hooks/logs
grep -rn "hook_block" .kiro/hooks/scripts
grep -c . .kiro/hooks/logs/blocks.jsonl
tail -3 .kiro/hooks/logs/blocks.jsonl
wc -l .kiro/hooks/logs/sessions.jsonl
sed -n 1,20p .kiro/hooks/scripts/lib.php
sed -n '1,20p' .kiro/specs/warden-kobo/tasks.md
cat .kiro/specs/warden-kobo/tasks.md
grep -c '\[x\]' .kiro/specs/warden-kobo/tasks.md
git status .kiro/hooks
git diff .kiro/hooks
git diff --stat
git log --oneline -n 5 -- .kiro/hooks
cd .kiro && cat specs/warden-kobo/tasks.md
cd .kiro; ls hooks
cd .kiro && grep -n hook hooks/scripts/lib.php
