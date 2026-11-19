<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { http_response_code(405); exit; }
function stopCheck(string $message): never { http_response_code(503); echo $message, "\n"; exit; }
$dir='/home/tksitaly/fotovoltaicopro-private/staging';
$file=$dir.'/config.php';
try {
 if (!is_dir($dir) || !is_readable($file) || is_link($file) || realpath($dir)!==$dir || realpath($file)!==$file) stopCheck('FVP CHECK 01: private configuration inaccessible');
 if ((fileperms($dir)&0777)!==0700 || (fileperms(dirname($dir))&0777)!==0700 || (fileperms($file)&0777)!==0600) stopCheck('FVP CHECK 02: private permissions incorrect');
 ob_start();
 try { $cfg=require $file; } finally { ob_end_clean(); }
 $db=$cfg['database']??null;
 if (!is_array($cfg)||($cfg['environment']??null)!=='staging'||!is_array($db)||($db['name']??null)!=='tksitaly_fv_stage'||($db['user']??null)!=='tksitaly_fv_stage'||($db['host']??null)!=='localhost'||($db['port']??null)!==3306||($db['charset']??null)!=='utf8mb4'||!is_string($db['password']??null)||$db['password']===''||$db['password']==='INSERISCI_PASSWORD_MYSQL') stopCheck('FVP CHECK 03: staging configuration incomplete');
 if (!is_writable($dir)||!extension_loaded('sodium')||!defined('PASSWORD_ARGON2ID')) stopCheck('FVP CHECK 04: private storage or crypto unavailable');
 $pdo=new PDO('mysql:host=localhost;port=3306;dbname=tksitaly_fv_stage;charset=utf8mb4',$db['user'],$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>5]);
 if ($pdo->query('SELECT DATABASE()')->fetchColumn()!=='tksitaly_fv_stage') stopCheck('FVP CHECK 05: database mismatch');
 $pdo->exec('CREATE TEMPORARY TABLE fvp_readiness_probe (id INT PRIMARY KEY, value VARCHAR(32) NOT NULL) ENGINE=InnoDB');
 try {
 $q=$pdo->prepare('INSERT INTO fvp_readiness_probe (id,value) VALUES (?,?)'); $q->execute([1,'ready']);
 if($pdo->query('SELECT value FROM fvp_readiness_probe WHERE id=1')->fetchColumn()!=='ready') stopCheck('FVP CHECK 06: read/write test failed');
 } finally { $pdo->exec('DROP TEMPORARY TABLE IF EXISTS fvp_readiness_probe'); }
 echo "FVP backend database ready\n";
} catch(Throwable $e) { stopCheck('FVP CHECK 07: database or configuration verification failed'); }
