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

function fvpWorkspaceAllowed(array $account): bool
{
    return ($account['role_id'] ?? null) === 'operational_admin';
}

function fvpWorkspace(PDO $pdo, string $dir, string $area): never
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Allow: GET');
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
        $offset = ($page - 1) * 25;
        $query = $pdo->query("SELECT payload, commercial_state FROM fvp_leads
            WHERE is_test=0 ORDER BY created_at DESC, id DESC LIMIT 26 OFFSET $offset");
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            $rows[] = [leadDecode($row['payload'], $key), $row['commercial_state']];
        }
        $more = count($rows) > 25;
        $rows = array_slice($rows, 0, 25);
    } else {
        $query = $pdo->query('SELECT payload FROM fvp_leads WHERE is_test=0 AND created_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY');
        while ($payload = $query->fetchColumn()) {
            $data = leadDecode($payload, $key);
            $campaign = $data['campaign']['code'] ?? 'Senza campagna';
            $rows[$campaign] = ($rows[$campaign] ?? 0) + 1;
            ++$total;
        }
        ksort($rows);
    }
    require __DIR__ . '/operational-workspace-view.php';
    exit;
}
