<?php
declare(strict_types=1);
// Dynamic public pages, staging only. No user-supplied HTML is rendered.
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; base-uri 'none'; frame-ancestors 'none'");
header('Content-Type: text/html; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow');
if(($_SERVER['HTTP_HOST']??'')!=='staging.fotovoltaicopro.it'||empty($_SERVER['HTTPS'])||$_SERVER['HTTPS']==='off'){http_response_code(403);exit;}
$slug=$_GET['slug']??'';
if(!is_string($slug)||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)||strlen($slug)>120){http_response_code(404);exit('Pagina non trovata');}
try{
 $cfgPath='/home/tksitaly/fotovoltaicopro-private/staging/config.json';
 if(!is_file($cfgPath))throw new RuntimeException('config');
 $cfg=json_decode((string)file_get_contents($cfgPath),true,512,JSON_THROW_ON_ERROR);
 if(($cfg['environment']??'')!=='staging'||!is_array($cfg['database']??null))throw new RuntimeException('config');
 $db=$cfg['database'];
 if(($db['host']??'')!=='localhost'||($db['name']??'')!=='tksitaly_fv_stage')throw new RuntimeException('database');
 $pdo=new PDO('mysql:host=localhost;dbname=tksitaly_fv_stage;charset=utf8mb4',(string)$db['user'],(string)$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
 $q=$pdo->prepare("SELECT title,summary,body,published_at FROM fvp_pages WHERE slug=? AND status='published' LIMIT 1");
 $q->execute([$slug]);$page=$q->fetch(PDO::FETCH_ASSOC);
 if(!$page){http_response_code(404);exit('Pagina non trovata');}
}catch(Throwable $ex){error_log('FVP page unavailable');http_response_code(503);exit('Pagina temporaneamente non disponibile');}
function pageEscape(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function pageParagraphs(string $body):string{
 $items=preg_split('/\\R\\s*\\R/u',trim($body))?:[];
 return implode("\n",array_map(static fn($v)=>'<p>'.nl2br(pageEscape(trim($v)),false).'</p>',$items));
}
?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="description" content="<?=pageEscape($page['summary'])?>"><title><?=pageEscape($page['title'])?> | Fotovoltaico Pro</title><link rel="icon" href="/favicon.svg"><style>
*{box-sizing:border-box}body{margin:0;color:#17372f;background:#fbfcf8;font:17px/1.7 system-ui,sans-serif}header{background:#123c34;color:white;padding:22px max(24px,calc((100vw - 1060px)/2))}header a{color:white;text-decoration:none;font-weight:700}main{max-width:860px;margin:55px auto;padding:0 24px}h1{line-height:1.2;font-size:clamp(2rem,4vw,3rem)}p{white-space:normal;margin:1.3em 0}main .lead{font-size:1.18em;color:#47675d}footer{margin-top:90px;padding:24px;text-align:center;border-top:1px solid #d6e0d9}a{color:#166747}
</style></head><body><header><a href="/">Fotovoltaico Pro</a></header><main><p><a href="/#guida">← Torna alle guide</a></p><article><h1><?=pageEscape($page['title'])?></h1><?php if($page['summary']!==''):?><p class="lead"><?=pageEscape($page['summary'])?></p><?php endif;?><?=pageParagraphs($page['body'])?></article></main><footer>Fotovoltaico Pro · Trasys S.r.l.</footer></body></html>