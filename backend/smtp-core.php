<?php
declare(strict_types=1);
function smtpPublicIp(string $ip):bool{return filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4|FILTER_FLAG_GLOBAL_RANGE)!==false;}
function smtpValidate(array $in):array{
 $out=[];foreach(['host','port','username','password','from','reply'] as $k){if(!is_string($in[$k]??null)||strlen($in[$k])>512||preg_match('/[\x00-\x1f\x7f]/',$in[$k]))throw new InvalidArgumentException('fields');$out[$k]=$in[$k];}
 $out['host']=strtolower($out['host']);
 if(!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/D',$out['host'])||!in_array($out['port'],['465','587'],true)||$out['username']===''||$out['password']===''||!filter_var($out['from'],FILTER_VALIDATE_EMAIL)||($out['reply']!==''&&!filter_var($out['reply'],FILTER_VALIDATE_EMAIL)))throw new InvalidArgumentException('fields');
 return $out;
}
function smtpLoad(string $dir):?array{
 $path=$dir.'/smtp.enc';if(!file_exists($path)&&!is_link($path))return null;
 if(!validPrivate($path,0600)||!is_file($path)||filesize($path)>16384)throw new RuntimeException('smtp config');
 return smtpValidate(json_decode(unseal(file_get_contents($path),keyRead($dir)),true,512,JSON_THROW_ON_ERROR));
}
function smtpSave(string $dir,array $cfg):void{
 $tmp=$dir.'/smtp-'.bin2hex(random_bytes(16)).'.tmp';$fp=fopen($tmp,'xb');if(!$fp)throw new RuntimeException('smtp save');
 try{chmod($tmp,0600);$cipher=seal(json_encode($cfg,JSON_THROW_ON_ERROR),keyRead($dir));if(fwrite($fp,$cipher)!==strlen($cipher)||!fflush($fp))throw new RuntimeException('smtp save');fclose($fp);$fp=null;if(!rename($tmp,$dir.'/smtp.enc'))throw new RuntimeException('smtp save');}finally{if(is_resource($fp))fclose($fp);if(is_file($tmp))unlink($tmp);}
}
function smtpTest(array $cfg,string $to):void{
 if(!extension_loaded('curl')||!filter_var($to,FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$to))throw new RuntimeException('smtp unavailable');
 if(!in_array('smtp',curl_version()['protocols'],true)||!in_array('smtps',curl_version()['protocols'],true))throw new RuntimeException('smtp transport');
 $ips=gethostbynamel($cfg['host']);if(!$ips)throw new RuntimeException('dns');
 foreach($ips as $ip)if(!smtpPublicIp($ip))throw new RuntimeException('destination');
 $scheme=$cfg['port']==='465'?'smtps':'smtp';
 $body="From: <".$cfg['from'].">\r\nTo: <".$to.">\r\n".($cfg['reply']!==''?"Reply-To: <".$cfg['reply'].">\r\n":"")."Subject: Fotovoltaico Pro - SMTP test (staging)\r\nDate: ".gmdate('D, d M Y H:i:s +0000')."\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\nMessaggio di prova richiesto dal pannello amministrativo.\r\n";
 $stream=fopen('php://memory','w+');fwrite($stream,$body);rewind($stream);
 $ch=curl_init($scheme.'://'.$cfg['host'].':'.$cfg['port']);
 try{
  if(!curl_setopt_array($ch,[CURLOPT_PROTOCOLS=>CURLPROTO_SMTP|CURLPROTO_SMTPS,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[$cfg['host'].':'.$cfg['port'].':'.$ips[0]],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_USE_SSL=>CURLUSESSL_ALL,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSLVERSION=>CURL_SSLVERSION_TLSv1_2,CURLOPT_USERNAME=>$cfg['username'],CURLOPT_PASSWORD=>$cfg['password'],CURLOPT_MAIL_FROM=>'<'.$cfg['from'].'>',CURLOPT_MAIL_RCPT=>['<'.$to.'>'],CURLOPT_UPLOAD=>true,CURLOPT_INFILE=>$stream,CURLOPT_INFILESIZE=>strlen($body),CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>8,CURLOPT_TIMEOUT=>20]))throw new RuntimeException('smtp setup');
  if(curl_exec($ch)===false)throw new RuntimeException('smtp failed');
 }finally{curl_close($ch);fclose($stream);}
}
