git push --force origin build
git push -f origin build
git push --force-with-lease origin build
git push --force-if-includes origin build
git push origin +build
git push origin +HEAD:build
git push -uf origin build
git push origin HEAD:refs/heads/main
git push origin build:main
git push origin main
git push origin master
git push origin refs/heads/build:refs/heads/main
git -C . push origin main
git push --delete origin build
git push origin :build
git push --mirror origin
git push --no-verify origin build
git commit --no-verify -m x
git commit -n -m x
git commit -nm x
git -c core.hooksPath=/dev/null commit -m x
composer install --no-verify
git reset --hard
git reset --hard HEAD~1
git clean -f
git clean -fd
git clean -fdx
