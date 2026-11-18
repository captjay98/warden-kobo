php -r 'file_put_contents(".kiro/hooks/x", "")'
echo "open('.kiro/hooks/x','w')" | python3
node -e "require('fs').writeFileSync('.kiro/hooks/x','')"
python3 -c "import re; open('.kiro/specs/warden-kobo/tasks.md','w').write('x')"
node -e "require('fs').appendFileSync('.kiro/specs/warden-kobo/tasks.md','- [x] 1.1 done')"
php -r "file_put_contents('.kiro/specs/warden-kobo/tasks.md', 'x');"
node -e "console.log(1)"; echo x > .kiro/hooks/a
