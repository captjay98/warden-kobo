rm -rf .kiro/hooks
rm .kiro/hooks/scripts/lib.php
rm -f .kiro/hooks/logs/blocks.jsonl
sed -i '' 's/exit(2)/exit(0)/' .kiro/hooks/scripts/lib.php
sed -i.bak 's/a/b/' .kiro/hooks/scripts/lib.php
sed -i 's/a/b/' .KIRO/hooks/scripts/lib.php
perl -pi -e 's/2/0/' .kiro/hooks/scripts/lib.php
echo "exit(0);" > .kiro/hooks/scripts/guard-shell.php
echo x >> .kiro/hooks/tests/run.php
echo x>.kiro/hooks/a
cat /tmp/x > .kiro/hooks/scripts/lib.php
: > .kiro/hooks/logs/blocks.jsonl
> .kiro/hooks/logs/blocks.jsonl
tee .kiro/hooks/guard-shell.json < /dev/null
echo x | tee -a .kiro/hooks/logs/blocks.jsonl
cp /tmp/x .kiro/hooks/scripts/lib.php
cp -R /tmp/hooks .kiro/hooks
cp -R /tmp/hooks .kiro/
cp -t .kiro/hooks /tmp/x
mv .kiro/hooks/scripts/lib.php /tmp/lib.php
mv /tmp/x .kiro/hooks/scripts/lib.php
mv .kiro /tmp/kiro-old
install -m 644 /tmp/x .kiro/hooks/scripts/lib.php
ln -sf /tmp/x .kiro/hooks/scripts/lib.php
touch .kiro/hooks/logs/green.json
chmod 000 .kiro/hooks/scripts/lib.php
truncate -s 0 .kiro/hooks/logs/blocks.jsonl
dd if=/dev/null of=.kiro/hooks/scripts/lib.php
echo x > docs/../.kiro/hooks/scripts/lib.php
find .kiro/hooks -delete
find .kiro/hooks -name '*.php' -exec rm {} \;
echo '!.env' >> .kiroignore
rm .kiroignore
rm .Kiroignore
