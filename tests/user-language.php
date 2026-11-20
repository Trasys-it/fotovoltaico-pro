<?php
require __DIR__.'/../backend/i18n.php';require __DIR__.'/../backend/user-language.php';require __DIR__.'/../backend/rbac-core.php';
$_SERVER['HTTP_ACCEPT_LANGUAGE']='en';$GLOBALS['twc_user_language']='it';if(webCoreLanguage()!=='it'||webCoreLanguage('en')!=='en')throw new RuntimeException('override');
$GLOBALS['twc_user_language']='auto';if(webCoreLanguage()!=='en')throw new RuntimeException('automatic');
if(backendActionPermission('user_language_save')!=='profile.self')throw new RuntimeException('permission');
echo "User language checks passed\n";