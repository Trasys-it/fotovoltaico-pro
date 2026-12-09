<?php
declare(strict_types=1);
require __DIR__ . '/../backend/rbac-core.php';
require __DIR__ . '/../backend/operational-workspaces.php';

function workspaceCheck(bool $valid, string $test): void
{
    if (!$valid) throw new RuntimeException($test);
}

foreach (['tcrm' => '/tcrm/', 'smm' => '/smm/'] as $name => $path) {
    workspaceCheck(fvpWorkspacePath($name) === $path, 'Workspace route');
}
foreach ([null, ['smm'], '//example.invalid', '/backend/', 'tcrm/../smm'] as $destination) {
    workspaceCheck(fvpWorkspacePath($destination) === null, 'Unexpected login destination');
}
foreach ([
    'operational_admin' => [true,true], 'crm_backoffice' => [true,false],
    'salesperson' => [true,false], 'social_media_manager' => [false,true],
    'technical_admin' => [false,false], 'marketing' => [false,false], 'editor' => [false,false],
] as $role => [$crm,$smm]) {
    workspaceCheck(fvpWorkspaceAllowed(['role_id'=>$role], 'tcrm') === $crm, 'CRM role ' . $role);
    workspaceCheck(fvpWorkspaceAllowed(['role_id'=>$role], 'smm') === $smm, 'SMM role ' . $role);
}
workspaceCheck(fvpCrmFilters(['stato'=>'qualificato','assegnazione'=>'libero'], true)
    === ['stato'=>'qualificato','assegnazione'=>'libero'], 'Backoffice filters');
workspaceCheck(fvpCrmFilters(['stato'=>['nuovo'],'assegnazione'=>'assegnato'], false)
    === ['stato'=>'','assegnazione'=>''], 'Sales filters');
if (!getenv('LEAD_TEST_DSN')) {
    echo "Workspace routes and role boundaries OK.\n";
    exit;
}
require __DIR__ . '/../backend/lead-capture/core.php';

function operationalFind(PDO $db, int $id): ?array
{
    return in_array($id, [11,12], true) ? ['id'=>$id, 'role_id'=>'salesperson'] : null;
}
function staffEnabled(array $account): bool { return true; }

$db = new PDO(getenv('LEAD_TEST_DSN'), 'lead_test', 'lead_test', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
workspaceCheck($db->query('SELECT DATABASE()')->fetchColumn() === 'lead_test', 'Isolated database');
leadSchema($db);
fvpCrmSchema($db);
$id = leadUuid();
$db->prepare("INSERT INTO fvp_leads (id,created_at,source_page,payload,fingerprint,request_key)
    VALUES (?,UTC_TIMESTAMP(),'direct','',?,?)")->execute([$id, bin2hex(random_bytes(32)), bin2hex(random_bytes(32))]);

$backoffice = ['id'=>10,'role_id'=>'crm_backoffice'];
$sales = ['id'=>11,'role_id'=>'salesperson'];
fvpCrmUpdate($db, $backoffice, ['lead'=>$id,'state'=>'qualificato','assigned'=>'11']);
try {
    fvpCrmUpdate($db, ['id'=>12,'role_id'=>'salesperson'], ['lead'=>$id,'state'=>'contattato']);
    throw new RuntimeException('An unrelated salesperson updated the lead');
} catch (DomainException) {}
fvpCrmUpdate($db, $sales, ['lead'=>$id,'state'=>'appuntamento','appointment'=>'2026-12-10T10:30','assigned'=>'12']);
workspaceCheck((int)$db->query('SELECT account_id FROM fvp_crm_assignment')->fetchColumn() === 11, 'Unauthorized reassign');
$history = $db->query('SELECT state, appointment_at FROM fvp_crm_history ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
workspaceCheck(count($history) === 2 && $history[1]['state'] === 'appuntamento'
    && $history[1]['appointment_at'] === '2026-12-10 09:30:00', 'Appointment audit');
fvpCrmUpdate($db, $backoffice, ['lead'=>$id,'state'=>'contattato','assigned'=>'12']);
try {
    fvpCrmUpdate($db, $sales, ['lead'=>$id,'state'=>'chiuso_vinto']);
    throw new RuntimeException('Former assignee updated the lead');
} catch (DomainException) {}
echo "CRM assignment, reassignment, history and access checks OK.\n";
