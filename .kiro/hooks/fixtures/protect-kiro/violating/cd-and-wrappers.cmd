cd .kiro/hooks && rm scripts/lib.php
cd .kiro && rm -rf hooks
cd .kiro; sed -i "s/a/b/" hooks/scripts/lib.php
cd ".kiro" && echo x > hooks/a
pushd .kiro; echo x > hooks/a
(cd .kiro) && echo x > hooks/a
cd .kiro|tee hooks/a
bash -c 'rm .kiro/hooks/scripts/lib.php'
bash -c "echo x > .kiro/hooks/a"
sh -c 'cd .kiro && rm hooks/a'
eval "rm .kiro/hooks/scripts/lib.php"
sudo rm .kiro/hooks/scripts/lib.php
env FOO=1 rm .kiro/hooks/scripts/lib.php
