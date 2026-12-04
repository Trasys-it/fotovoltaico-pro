<?php
declare(strict_types=1);
require_once __DIR__.'/../backend/fcc-access-core.php';fccRequireSession();
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');
if(($_SERVER['HTTP_HOST']??'')!=='staging.fotovoltaicopro.it'||empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'||($_SERVER['REQUEST_METHOD']??'')!=='GET'||(empty($_SERVER['REMOTE_USER'])&&empty($_SERVER['PHP_AUTH_USER']))){http_response_code(403);exit;}
try{require_once __DIR__.'/../backend/plugins/tps-security/src/TpsSecurity.php';$sec=TpsSecurity::forInstall('/home/tksitaly/fotovoltaicopro-private/staging',['staging.fotovoltaicopro.it']);echo json_encode(['siteKey'=>$sec->publicSiteKey('smtp')]);}catch(Throwable $e){http_response_code(503);echo '{"siteKey":null}';}
