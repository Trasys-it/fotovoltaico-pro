<?php
require __DIR__.'/../backend/rbac-core.php';require __DIR__.'/../backend/authenticator-label.php';
if(authenticatorIssuer('fotovoltaicopro.it','editor','production')!=='fotovoltaicopro.it - Editor')throw new RuntimeException('label');
if(authenticatorIssuer('example.org','operational_admin','staging')!=='example.org - Amministratore Operativo (staging)')throw new RuntimeException('environment');
foreach([['bad/host','editor','production'],['example.org','invalid','production']] as $x){try{authenticatorIssuer(...$x);throw new RuntimeException('invalid accepted');}catch(InvalidArgumentException $e){}}
echo "Authenticator label checks passed\n";
