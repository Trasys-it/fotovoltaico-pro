<?php
declare(strict_types=1);
// Staging migration planner only. No DDL or data changes.
require_once __DIR__.'/../site-config.php';
function tpsFvpMigrationPlan(PDO $pdo): array {
 $db=(string)$pdo->query('SELECT DATABASE()')->fetchColumn();
 if(!preg_match(webCoreSiteDefinition()['environments']['staging']['db_name_pattern'],$db))throw new RuntimeException('Not a staging database');
 $q=$pdo->query("SELECT TABLE_NAME,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME");
 $tables=[];foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$tables[$row['TABLE_NAME']]=$row['TABLE_TYPE'];
 $known=['admin','admin_profile','security_audit','security_sessions','pending_accounts','account_invites','operational_auth','staff_state','staff_sessions','staff_profiles','user_nicknames','staff_history','staff_session_audit','backup_runs'];
 $plan=[];$conflicts=[];$unclassified=[];
 foreach($known as $suffix){
  $old='fvp_'.$suffix;$new='twc_'.$suffix;
  if(!isset($tables[$old]))continue;
  if(isset($tables[$new])||$tables[$old]!=='BASE TABLE'){$conflicts[]=$old;continue;}
  $plan[]=['source'=>$old,'destination'=>$new];
 }
 foreach($tables as $name=>$type)if(str_starts_with($name,'fvp_')&&!in_array(substr($name,4),$known,true))$unclassified[]=$name;
 return ['database'=>$db,'candidates'=>$plan,'conflicts'=>$conflicts,'unclassified'=>$unclassified,'execution_enabled'=>false];
}
