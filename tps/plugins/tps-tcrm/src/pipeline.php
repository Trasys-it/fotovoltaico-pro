<?php
declare(strict_types=1);

const TPS_TCRM_DEFAULT_POLICY = [
    'nuovo' => [3, 10], 'qualificato' => [7, 30], 'contattato' => [7, 50],
    'appuntamento' => [14, 70], 'chiuso_vinto' => [0, 100], 'chiuso_perso' => [0, 0],
];

function tpsTcrmPipelineSchema(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS twc_p_tps_tcrm_policy (
        stage VARCHAR(24) PRIMARY KEY, max_days SMALLINT UNSIGNED NOT NULL,
        probability TINYINT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS twc_p_tps_tcrm_pipeline (
        lead_id CHAR(36) CHARACTER SET ascii PRIMARY KEY, value_cents BIGINT UNSIGNED NULL,
        expected_close DATE NULL, tags VARCHAR(300) NOT NULL DEFAULT '',
        stage_since DATETIME NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS twc_p_tps_tcrm_exports (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NOT NULL,
        row_count INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function tpsTcrmPipelinePolicy(PDO $db): array
{
    $policy = TPS_TCRM_DEFAULT_POLICY;
    foreach ($db->query('SELECT stage,max_days,probability FROM twc_p_tps_tcrm_policy') as $row) {
        if (isset($policy[$row['stage']])) $policy[$row['stage']] = [(int)$row['max_days'], (int)$row['probability']];
    }
    return $policy;
}

function tpsTcrmSavePolicy(PDO $db, array $account, array $input): void
{
    if (!roleAllows($account['role_id'], 'crm.manage')) throw new DomainException();
    $state = $input['policy_state'] ?? '';
    $days = filter_var($input['days'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>365]]);
    $probability = filter_var($input['probability'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>100]]);
    if (!is_string($state) || !isset(TPS_TCRM_DEFAULT_POLICY[$state]) || $days === false || $probability === false
        || str_starts_with($state, 'chiuso_')) throw new InvalidArgumentException('Impostazioni della fase non valide.');
    $db->prepare('INSERT INTO twc_p_tps_tcrm_policy VALUES (?,?,?) ON DUPLICATE KEY UPDATE max_days=?,probability=?')
        ->execute([$state,$days,$probability,$days,$probability]);
}

function tpsTcrmDealInput(array $input): array
{
    $value = $input['deal_value'] ?? '';
    $close = $input['expected_close'] ?? '';
    $tags = $input['tags'] ?? '';
    if (!is_string($value) || !preg_match('/^(?:\d{1,9}(?:[.,]\d{1,2})?)?$/D', $value)
        || !is_string($close) || !is_string($tags) || strlen($tags) > 300) {
        throw new InvalidArgumentException('Valore, chiusura o etichette non validi.');
    }
    if ($close !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $close);
        if (!$date || $date->format('Y-m-d') !== $close || $close < '1000-01-01') {
            throw new InvalidArgumentException('Data di chiusura non valida.');
        }
    }
    $labels = array_values(array_unique(array_filter(array_map('trim', explode(',', $tags)), static fn(string $tag): bool => $tag !== '')));
    if (count($labels) > 8) throw new InvalidArgumentException('Sono ammesse al massimo 8 etichette.');
    foreach ($labels as $label) {
        if (!preg_match('/^[\pL\pN _-]{1,30}$/uD', $label)) throw new InvalidArgumentException('Etichetta non valida.');
    }
    [$whole,$part] = array_pad(explode('.', str_replace(',', '.', $value), 2), 2, '');
    $cents = $value === '' ? null : (int)$whole * 100 + (int)str_pad($part, 2, '0', STR_PAD_RIGHT);
    return [$cents, $close === '' ? null : $close, implode(', ', $labels)];
}

function tpsTcrmPipelineAge(array $record, array $policy, ?int $now = null): array
{
    $state = $record['commercial_state'];
    [$limit,$probability] = $policy[$state] ?? [0,0];
    $start = strtotime(($record['stage_since'] ?? $record['created_at']) . ' UTC');
    $days = $start === false ? 0 : intdiv(max(0, ($now ?? time()) - $start), 86400);
    $value = $record['value_cents'] ?? null;
    return [
        'days'=>$days, 'late'=>$limit > 0 && $days >= $limit, 'probability'=>$probability,
        'weighted'=>$value === null ? null : intdiv((int)$value * $probability + 50, 100),
    ];
}
