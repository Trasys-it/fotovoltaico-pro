<?php
declare(strict_types=1);
// Pass the trusted installation hostname, not the request Host header.
function authenticatorIssuer(string $domain,string $role,string $environment):string{
 if(!preg_match('/^(?=.{1,253}$)(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/D',$domain))throw new InvalidArgumentException('domain');
 $catalog=roleCatalog();if(!isset($catalog[$role])||!in_array($environment,['production','staging','development'],true))throw new InvalidArgumentException('identity');
 return strtolower($domain).' - '.$catalog[$role][0].($environment==='production'?'':' ('.$environment.')');
}
