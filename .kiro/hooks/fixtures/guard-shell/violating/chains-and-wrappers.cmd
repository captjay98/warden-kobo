echo x; rm -rf docs
true && rm -rf docs
false || git push -f origin build
git status | git push --force
bash -c 'git push --force origin build'
env FOO=1 git push origin main
FOO=1 git push origin main
"git" push --f"orce" origin build
echo $(rm -rf docs)
