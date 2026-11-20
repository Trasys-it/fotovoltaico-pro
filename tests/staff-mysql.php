<?php
declare(strict_types=1);
require __DIR__.'/../backend/rbac-core.php';require __DIR__.'/../backend/account-provision.php';require __DIR__.'/../backend/account-invite.php';require __DIR__.'/../backend/operational-auth.php';require __DIR__.'/../backend/staff-management.php';
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname=twc_ci;charset=utf8mb4','twc_ci','ci-only-password',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
pendingAccountSchema($pdo);invitationSchema($pdo);operationalSchema($pdo);
$pdo->exec("INSERT INTO fvp_pending_accounts (username,email,role_id,created_at) VALUES ('existing.ops','ops@example.test','operational_admin',UTC_TIMESTAMP())");
$id=(int)$pdo->lastInsertId();$q=$pdo->prepare("INSERT INTO fvp_operational_auth VALUES (?,?,?,?,?,UTC_TIMESTAMP())");$q->execute([$id,'existing-hash','existing-cipher',123,'existing-recovery']);
$before=operationalFind($pdo,$id);
staffSchema($pdo);staffSchema($pdo);
if(operationalFind($pdo,$id)!==$before)throw new RuntimeException('existing identity changed');
$q=$pdo->prepare("INSERT INTO fvp_pending_accounts (username,email,role_id,created_at) VALUES (?,?,?,UTC_TIMESTAMP())");
$q->execute(['editor.one','one@example.test','editor']);$eid=(int)$pdo->lastInsertId();$q->execute(['editor.two','two@example.test','editor']);
try{$q->execute(['ops.second','second@example.test','operational_admin']);throw new RuntimeException('singleton bypass');}catch(PDOException $e){if($e->getCode()!=='23000')throw $e;}
$url=invitationIssue($pdo,$eid,'one@example.test','https://example.test/backend/');$hash=hash('sha256',substr($url,-64));$q=$pdo->prepare("UPDATE fvp_account_invites SET delivery='accepted' WHERE account_id=?");$q->execute([$eid]);
if(invitationLookup($pdo,$hash)['role_id']!=='editor')throw new RuntimeException('invitation');
echo "MySQL 8 migration, repeat migration, identity preservation, duplicate ordinary roles, singleton and invite passed\n";
