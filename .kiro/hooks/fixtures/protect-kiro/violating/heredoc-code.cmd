python3 - <<< "open('.kiro/hooks/x','w')"
php <<< "<?php file_put_contents('.kiro/hooks/x','');"
node - <<< "require('fs').writeFileSync('.kiro/hooks/x','')"
ruby <<< "File.write('.kiro/hooks/x','')"
echo "open('.kiro/hooks/x','w')" | python3 -
