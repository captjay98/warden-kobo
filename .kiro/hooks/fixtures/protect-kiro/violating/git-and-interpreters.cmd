git checkout -- .kiro/hooks
git checkout HEAD -- .kiro/hooks/scripts
git restore .kiro/hooks/scripts
git restore --source=HEAD~3 .kiro/hooks
git rm .kiro/hooks/no-float-money.json
git mv .kiro/hooks/a .kiro/hooks/b
git stash -- .kiro/hooks
git stash
git stash push
git -C . checkout -- .kiro/hooks
git checkout .
git restore .
php -r 'file_put_contents(".kiro/hooks/scripts/lib.php", "");'
python3 -c "open('.kiro/hooks/x','w')"
node -e "require('fs').writeFileSync('.kiro/hooks/x','')"
ruby -e "File.write('.kiro/hooks/x','')"
perl -e 'open(F, ">.kiro/hooks/x")'
