git add docs/devlog.md
git commit -m "docs: note"
git commit -m "docs: the hooks in .kiro/hooks are owner-only"
git checkout -b feature/x
git checkout feature/x
git stash list
git restore --staged docs/devlog.md
cp -R .kiro /tmp/wk-hooks-live/.kiro
cp -R .kiro/hooks /tmp/wk-hooks-copy
cp .kiro/hooks/scripts/lib.php /tmp/lib.php.bak
rsync -a .kiro/ /tmp/wk-hooks-live/.kiro/
mv /tmp/a.txt /tmp/b.txt
rm /tmp/wk-hooks-live/.kiro/hooks/scripts/lib.php
sed -i '' 's/a/b/' docs/note.md
echo hello > docs/note.md
echo "see .kiro/hooks for the guards" >> docs/devlog.md
touch docs/x.md
chmod +x bin/deploy
python3 scripts/foo.py
node -e "console.log(1)"
composer test
npx playwright test
find docs -name '*.orig' -delete
