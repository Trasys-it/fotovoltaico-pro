<?php
declare(strict_types=1);

const TPS_TCRM_CONTACT_COLUMNS = ['id_contatto','origin','privacy_notice','privacy','company',
    'municipality','province','full_name','email','phone'];

function tpsTcrmImportContacts(PDO $db, string $key, array $account, $csv): array
{
    if (!tpsTcrmCanAssign($account)) throw new DomainException();
    $header = fgetcsv($csv, 0, ',', '"', '');
    if (is_array($header)) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
    if ($header !== TPS_TCRM_CONTACT_COLUMNS) throw new InvalidArgumentException('Intestazione contatti CSV non valida.');
    $rows = [];
    $line = 1;
    while (($values = fgetcsv($csv, 0, ',', '"', '')) !== false) {
        ++$line;
        if ($values === [null]) continue;
        if (count($rows) >= 500) throw new InvalidArgumentException('Import massimo 500 contatti.');
        if (count($values) !== count($header)) throw new InvalidArgumentException("Riga $line non valida.");
        $row = array_combine($header, $values);
        if (!in_array($row['origin'], ['cold_call','fiera'], true)
            || !preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $row['id_contatto'])
            || !preg_match('/^[A-Za-z0-9._:-]{1,64}$/D', $row['privacy_notice'])) {
            throw new InvalidArgumentException("Riga $line: fonte, identificativo o informativa non validi.");
        }
        try {
            $fields = leadPayload($row);
        } catch (LeadInputError) {
            throw new InvalidArgumentException("Riga $line: dati o conferma di ricontatto non validi.");
        }
        $rows[] = [$row, $fields];
    }
    if ($rows === []) throw new InvalidArgumentException('Il file non contiene contatti.');
    $new = 0;
    foreach ($rows as [$row, $fields]) {
        $request = hash_hmac('sha256', 'crm-contact-list:' . $row['origin'] . ':' . $row['id_contatto'], $key);
        [, $added] = leadAccept($db, $fields, 'direct', $request, $key, false, false, null, [
            'date'=>new DateTimeImmutable('now', new DateTimeZone('UTC')),
            'notice'=>$row['privacy_notice'], 'entry'=>'manual_' . $row['origin'], 'operator_id'=>(int)$account['id'],
        ]);
        $new += (int)$added;
    }
    return [$new,count($rows)-$new];
}

function tpsTcrmCsvText(mixed $value): string
{
    $text = (string) $value;
    return preg_match('/^(?:[\x00-\x20]*[=+@-]|[\t\r\n])/u', $text) ? "'" . $text : $text;
}

function tpsTcrmExport(PDO $db, string $key, array $account, mixed $otp): never
{
    if (!roleAllows($account['role_id'], 'crm.manage')) throw new DomainException();
    limitAttempt(webCorePrivateDir(WEB_CORE_ENVIRONMENT));
    $step = is_string($otp) ? otpStep(unseal($account['totp_cipher'], $key), $otp, (int)$account['last_step']) : null;
    if ($step === null) throw new InvalidArgumentException('Inserisci un nuovo codice Authenticator valido.');
    $db->beginTransaction();
    try {
        $mark = $db->prepare('UPDATE twc_operational_auth SET last_step=? WHERE account_id=? AND last_step<? AND BINARY totp_cipher=BINARY ?');
        $mark->execute([$step,$account['id'],$step,$account['totp_cipher']]);
        if ($mark->rowCount() !== 1) throw new InvalidArgumentException('Codice Authenticator già utilizzato.');
        $data = $db->query('SELECT payload,commercial_state FROM fvp_leads WHERE is_test=0 ORDER BY created_at DESC,id DESC LIMIT 1000')->fetchAll(PDO::FETCH_ASSOC);
        $csv = fopen('php://temp', 'w+b');
        fputcsv($csv, ['azienda','referente','email','telefono','fonte','stato','data','campagna'], ',', '"', '');
        foreach ($data as $row) {
            $entry = leadDecode($row['payload'], $key);
            fputcsv($csv, array_map('tpsTcrmCsvText', [
                $entry['company']['name'], $entry['contact']['full_name'], $entry['contact']['email'], $entry['contact']['phone'],
                tpsTcrmLeadOrigin($entry), $row['commercial_state'], $entry['created_at'], $entry['campaign']['code'] ?? '',
            ]), ',', '"', '');
        }
        $db->prepare('INSERT INTO twc_p_tps_tcrm_exports (actor_id,row_count,created_at) VALUES (?,?,UTC_TIMESTAMP())')
            ->execute([$account['id'],count($data)]);
        $db->commit();
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="tcrm-lead.csv"');
    rewind($csv);
    fpassthru($csv);
    fclose($csv);
    exit;
}
