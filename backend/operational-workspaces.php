<?php
declare(strict_types=1);

function fvpWorkspacePath(mixed $area): ?string
{
    return match ($area) {
        'tcrm' => '/tcrm/',
        'smm' => '/smm/',
        default => null,
    };
}

function fvpWorkspaceAllowed(array $account, string $area): bool
{
    $role = $account['role_id'] ?? '';
    return match ($area) {
        'tcrm' => roleAllows($role, 'crm.manage') || roleAllows($role, 'crm.qualify') || roleAllows($role, 'crm.leads'),
        'smm' => $role === 'operational_admin' || roleAllows($role, 'smm.view'),
        default => false,
    };
}

function fvpCrmCanAssign(array $account): bool
{
    return roleAllows($account['role_id'], 'crm.manage') || roleAllows($account['role_id'], 'crm.qualify');
}

const FVP_CRM_STATES = [
    'nuovo' => 'Nuovo', 'qualificato' => 'Qualificato', 'contattato' => 'Contattato',
    'appuntamento' => 'Appuntamento', 'chiuso_vinto' => 'Chiuso con esito positivo',
    'chiuso_perso' => 'Chiuso senza esito',
];

function fvpCrmSchema(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS fvp_crm_assignment (
        lead_id CHAR(36) CHARACTER SET ascii NOT NULL PRIMARY KEY, account_id INT UNSIGNED NOT NULL,
        INDEX (account_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS fvp_crm_history (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, lead_id CHAR(36) CHARACTER SET ascii NOT NULL,
        actor_id INT UNSIGNED NOT NULL, state VARCHAR(24) NOT NULL,
        assigned_account INT UNSIGNED NULL, appointment_at DATETIME NULL,
        created_at DATETIME NOT NULL, INDEX (lead_id, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function fvpCrmUpdate(PDO $db, array $account, array $input): void
{
    $id = $input['lead'] ?? '';
    $state = $input['state'] ?? '';
    $canAssign = fvpCrmCanAssign($account);
    $sales = roleAllows($account['role_id'], 'crm.leads');
    if ((!$canAssign && !$sales) || !is_string($id) || !preg_match('/^[a-f0-9-]{36}$/D', $id)
        || !is_string($state) || !isset(FVP_CRM_STATES[$state])) {
        throw new InvalidArgumentException('Dati della richiesta non validi.');
    }
    $appointment = null;
    if ($state === 'appuntamento') {
        $raw = $input['appointment'] ?? '';
        $date = is_string($raw) ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $raw, new DateTimeZone('Europe/Rome')) : false;
        if (!$date || $date->format('Y-m-d\TH:i') !== $raw) {
            throw new InvalidArgumentException('Indica data e ora dell’appuntamento in sede.');
        }
        $appointment = $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
    $db->beginTransaction();
    try {
        $q = $db->prepare('SELECT commercial_state FROM fvp_leads WHERE id=? AND is_test=0 FOR UPDATE');
        $q->execute([$id]);
        if ($q->fetchColumn() === false) throw new DomainException('Lead non accessibile.');
        $q = $db->prepare('SELECT account_id FROM fvp_crm_assignment WHERE lead_id=?');
        $q->execute([$id]);
        $assigned = (int) $q->fetchColumn();
        if (!$canAssign && $assigned !== (int) $account['id']) throw new DomainException('Lead non accessibile.');
        if ($canAssign) {
            $target = filter_var($input['assigned'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($target === false) throw new InvalidArgumentException('Seleziona un commerciale valido.');
            if ($target > 0) {
                $user = operationalFind($db, $target);
                if (!$user || !staffEnabled($user) || $user['role_id'] !== 'salesperson') {
                    throw new InvalidArgumentException('Il commerciale selezionato non è attivo.');
                }
                $db->prepare('INSERT INTO fvp_crm_assignment VALUES (?,?) ON DUPLICATE KEY UPDATE account_id=?')
                    ->execute([$id, $target, $target]);
            } else {
                $db->prepare('DELETE FROM fvp_crm_assignment WHERE lead_id=?')->execute([$id]);
            }
            $assigned = $target;
        }
        $db->prepare('UPDATE fvp_leads SET commercial_state=? WHERE id=?')->execute([$state, $id]);
        $db->prepare('INSERT INTO fvp_crm_history (lead_id,actor_id,state,assigned_account,appointment_at,created_at)
            VALUES (?,?,?,?,?,UTC_TIMESTAMP())')->execute([$id, $account['id'], $state, $assigned ?: null, $appointment]);
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function fvpCrmFilters(array $input, bool $canAssign): array
{
    $state = $input['stato'] ?? '';
    $assigned = $input['assegnazione'] ?? '';
    $entry = $input['ingresso'] ?? '';
    return [
        'stato' => is_string($state) && isset(FVP_CRM_STATES[$state]) ? $state : '',
        'ingresso' => in_array($entry, ['sito', 'campagna'], true) ? $entry : '',
        'assegnazione' => $canAssign && in_array($assigned, ['libero', 'assegnato'], true) ? $assigned : '',
    ];
}

function fvpWorkspace(PDO $pdo, string $dir, string $area, array $account): never
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'GET' && !($method === 'POST' && $area === 'tcrm')) {
        header('Allow: ' . ($area === 'tcrm' ? 'GET, POST' : 'GET'));
        http_response_code(405);
        exit;
    }
    require_once __DIR__ . '/lead-capture/core.php';
    $key = keyRead($dir);
    leadSchema($pdo);
    $page = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]) ?: 1;
    $rows = [];
    $total = 0;
    $titled = ['tcrm' => 'Trasys CRM', 'smm' => 'Social Media Management'];
    if ($area === 'tcrm') {
        fvpCrmSchema($pdo);
        $canAssign = fvpCrmCanAssign($account);
        $filters = fvpCrmFilters($_GET, $canAssign);
        $pageUrl = static fn(int $number): string => '?' . http_build_query([...array_filter($filters), 'pagina' => $number]);
        if ($method === 'POST') {
            if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
                http_response_code(403);
                exit('Operazione non autorizzata.');
            }
            try {
                if (($_POST['action'] ?? '') === 'import_native') {
                    if (!$canAssign) throw new DomainException();
                    $file = $_FILES['leads'] ?? [];
                    if (($file['error'] ?? null) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 500000
                        || !is_uploaded_file($file['tmp_name'])) {
                        throw new InvalidArgumentException('Seleziona un CSV valido, fino a 500 kB.');
                    }
                    require_once __DIR__ . '/operational-lead-import.php';
                    $csv = fopen($file['tmp_name'], 'rb');
                    if ($csv === false) throw new InvalidArgumentException('Il file non è leggibile.');
                    try {
                        [$added, $duplicates] = fvpNativeLeadImport($pdo, $key, $csv);
                    } finally {
                        fclose($csv);
                    }
                    $_SESSION['crm_notice'] = "$added richieste importate, $duplicates già presenti.";
                } else {
                    fvpCrmUpdate($pdo, $account, $_POST);
                    $_SESSION['crm_notice'] = 'Richiesta aggiornata.';
                }
            } catch (InvalidArgumentException $error) {
                $_SESSION['crm_notice'] = $error->getMessage();
            } catch (DomainException $error) {
                http_response_code(403);
                exit('Richiesta non accessibile.');
            }
            header('Location: /tcrm/' . $pageUrl($page), true, 303);
            exit;
        }
        $notice = $_SESSION['crm_notice'] ?? null;
        unset($_SESSION['crm_notice']);
        $staff = [];
        if ($canAssign) {
            $ids = $pdo->query("SELECT id FROM twc_pending_accounts WHERE role_id='salesperson'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $id) {
                $person = operationalFind($pdo, (int) $id);
                if ($person && staffEnabled($person)) $staff[(int) $id] = $person['username'];
            }
        }
        $offset = ($page - 1) * 25;
        $conditions = ['l.is_test=0'];
        $params = [];
        if (!$canAssign) {
            $conditions[] = 'a.account_id=?';
            $params[] = (int) $account['id'];
        }
        if ($filters['stato'] !== '') {
            $conditions[] = 'l.commercial_state=?';
            $params[] = $filters['stato'];
        }
        if ($filters['ingresso'] !== '') {
            $conditions[] = $filters['ingresso'] === 'campagna'
                ? "l.source_page='native_form'" : "l.source_page<>'native_form'";
        }
        if ($filters['assegnazione'] !== '') {
            $conditions[] = $filters['assegnazione'] === 'libero' ? 'a.account_id IS NULL' : 'a.account_id IS NOT NULL';
        }
        $query = $pdo->prepare("SELECT l.id, l.payload, l.commercial_state, a.account_id FROM fvp_leads l
            LEFT JOIN fvp_crm_assignment a ON a.lead_id=l.id
            WHERE " . implode(' AND ', $conditions) . " ORDER BY l.created_at DESC, l.id DESC LIMIT 26 OFFSET $offset");
        $query->execute($params);
        $history = $pdo->prepare('SELECT state, assigned_account, appointment_at, created_at
            FROM fvp_crm_history WHERE lead_id=? ORDER BY id DESC LIMIT 10');
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            $history->execute([$row['id']]);
            $rows[] = [leadDecode($row['payload'], $key), $row, $history->fetchAll(PDO::FETCH_ASSOC)];
        }
        $more = count($rows) > 25;
        $rows = array_slice($rows, 0, 25);
    } else {
        fvpCrmSchema($pdo);
        $days = filter_var($_GET['periodo'] ?? 30, FILTER_VALIDATE_INT);
        if (!in_array($days, [7, 30, 90], true)) $days = 30;
        $query = $pdo->query("SELECT l.payload, EXISTS (
                SELECT 1 FROM fvp_crm_history h WHERE h.lead_id=l.id AND h.appointment_at IS NOT NULL
            ) AS has_appointment
            FROM fvp_leads l WHERE l.is_test=0 AND l.created_at >= UTC_TIMESTAMP() - INTERVAL $days DAY");
        while ($record = $query->fetch(PDO::FETCH_ASSOC)) {
            $data = leadDecode($record['payload'], $key);
            $campaign = $data['campaign']['code'] ?? 'Senza campagna';
            $rows[$campaign] ??= ['leads' => 0, 'native' => 0, 'appointments' => 0];
            ++$rows[$campaign]['leads'];
            $rows[$campaign]['native'] += (int) (($data['source_page'] ?? '') === 'native_form');
            $rows[$campaign]['appointments'] += (int) $record['has_appointment'];
            ++$total;
        }
        ksort($rows);
    }
    require __DIR__ . '/operational-workspace-view.php';
    exit;
}
