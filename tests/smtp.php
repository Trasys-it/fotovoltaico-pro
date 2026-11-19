<?php
require __DIR__.'/../backend/smtp-core.php';
if(smtpPublicIp('127.0.0.1')||smtpPublicIp('10.0.0.1')||smtpPublicIp('169.254.169.254')||!smtpPublicIp('8.8.8.8'))throw new RuntimeException('IP guard');
$c=['host'=>'smtp.example.com','port'=>'587','username'=>'fixture','password'=>'synthetic','from'=>'fixture@example.com','reply'=>''];
smtpValidate($c);$c['port']='25';try{smtpValidate($c);}catch(InvalidArgumentException $e){exit(0);}throw new RuntimeException('port guard');
