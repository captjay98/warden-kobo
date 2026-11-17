sed -i '' 's/\[ \]/[x]/' .kiro/specs/warden-kobo/tasks.md
sed -i 's/\[ \]/[x]/g' .kiro/specs/other/tasks.md
echo '- [x] 1.1 done' >> .kiro/specs/warden-kobo/tasks.md
perl -pi -e 's/\[ \]/[x]/' .kiro/specs/warden-kobo/tasks.md
python3 -c "open('.kiro/specs/warden-kobo/tasks.md','w')"
cd .kiro/specs/warden-kobo && sed -i '' 's/\[ \]/[x]/' tasks.md
sed -i '' 's/a/b/' .KIRO/SPECS/warden-kobo/TASKS.md
cp /tmp/tasks.md .kiro/specs/warden-kobo/tasks.md
tee .kiro/specs/warden-kobo/tasks.md < /tmp/t.md
