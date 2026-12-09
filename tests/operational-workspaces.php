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
    === ['stato'=>'qualificato','ingresso'=>'','assegnazione'=>'libero'], 'Backoffice filters');
workspaceCheck(fvpCrmFilters(['stato'=>['nuovo'],'ingresso'=>'campagna','assegnazione'=>'assegnato'], false)
    === ['stato'=>'','ingresso'=>'campagna','assegnazione'=>''], 'Sales filters');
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

require __DIR__ . '/../backend/operational-lead-import.php';
$key = random_bytes(32);
$csv = fopen('php://temp', 'w+b');
fputcsv($csv, FVP_NATIVE_LEAD_COLUMNS, ',', '"', '');
$fixture = ['fb-autoconsumo-ads', bin2hex(random_bytes(6)), '2026-12-01T10:00:00+01:00',
    'meta-informativa-1', 'yes', 'Azienda sintetica', 'Bergamo', 'BG', 'Referente test', 'demo@example.invalid', '0000000000'];
fputcsv($csv, $fixture, ',', '"', '');
rewind($csv);
workspaceCheck(fvpNativeLeadImport($db, $key, $csv) === [1,0], 'Import campaign lead');
rewind($csv);
workspaceCheck(fvpNativeLeadImport($db, $key, $csv) === [0,1], 'Import is idempotent');
$q = $db->query("SELECT * FROM fvp_leads WHERE source_page='native_form' ORDER BY created_at DESC LIMIT 1");
$row = $q->fetch(PDO::FETCH_ASSOC);
$q->closeCursor();
$payload = leadDecode($row['payload'], $key);
workspaceCheck($row['smtp_state'] === 'disabled' && $row['created_at'] === '2026-12-01 09:00:00'
    && $payload['privacy']['notice_version'] === 'meta-informativa-1'
    && $payload['campaign']['code'] === 'fb-autoconsumo-ads', 'Native acquisition metadata');
ftruncate($csv, 0);
rewind($csv);
fputcsv($csv, FVP_NATIVE_LEAD_COLUMNS, ',', '"', '');
$fixture[1] = 'new-fixture';
fputcsv($csv, $fixture, ',', '"', '');
$fixture[4] = 'no';
fputcsv($csv, $fixture, ',', '"', '');
rewind($csv);
try {
    fvpNativeLeadImport($db, $key, $csv);
    throw new RuntimeException('Imported a file with undocumented privacy evidence.');
} catch (InvalidArgumentException $expected) {
    workspaceCheck(str_contains($expected->getMessage(), 'Riga 3'), 'CSV error line');
}
workspaceCheck((int)$db->query("SELECT COUNT(*) FROM fvp_leads WHERE source_page='native_form'")->fetchColumn() === 1,
    'Reject entire file on invalid row');
fclose($csv);
echo "Native funnel campaign attribution, import validation and deduplication OK.\n";
