<?php if (!defined('FVP_WORKSPACE') || !isset($rows, $account)) { http_response_code(404); exit; } ?>
<p>Richieste aziendali</p>
<link rel="stylesheet" href="/tcrm/?asset=pipeline-style">
<nav aria-label="Vista della pipeline"><a href="/tcrm/">Lista</a><a href="/tcrm/?vista=kanban">Kanban</a></nav>
<?php if (roleAllows($account['role_id'], 'crm.manage')): ?>
<details>
<summary>Impostazioni fasi e previsione</summary>
<?php foreach ($policy as $phase => [$maxDays, $probability]): if (str_starts_with($phase, 'chiuso_')) continue; ?>
<form method="post" class="workspace-filters" action="<?= e($pageUrl($page)) ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<input type="hidden" name="policy_state" value="<?= e($phase) ?>">
<strong><?= e(TPS_TCRM_STATES[$phase]) ?></strong>
<label>Giorni massimi <input type="number" name="days" min="0" max="365" value="<?= $maxDays ?>" required></label>
<label>Probabilità (%) <input type="number" name="probability" min="0" max="100" value="<?= $probability ?>" required></label>
<button name="action" value="save_policy">Salva fase</button>
</form>
<?php endforeach; ?>
<p>Una soglia di zero disattiva l’avviso della fase.</p>
</details>
<details>
<summary>Esporta lead e consulta il registro</summary>
<form method="post" class="workspace-filters" action="<?= e($pageUrl($page)) ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<label>Codice Authenticator <input name="otp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>
<button name="action" value="export_csv">Scarica gli ultimi 1.000 lead</button>
</form>
<ul><?php foreach ($exportAudit as $event): ?>
<li><?= e($event['created_at']) ?> UTC · Operatore Core #<?= (int)$event['actor_id'] ?> · <?= (int)$event['row_count'] ?> lead</li>
<?php endforeach; ?></ul>
</details>
<?php endif; ?>
<?php if ($canAssign): ?>
<details>
<summary>Nuovo lead aziendale</summary>
<form method="post" action="<?= e($pageUrl($page)) ?>" class="workspace-filters">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<input type="hidden" name="request_id" value="<?= bin2hex(random_bytes(16)) ?>">
<fieldset><legend>Azienda</legend>
<label>Ragione sociale <input name="company" required maxlength="140"></label>
<label>Partita IVA <input name="vat_number" maxlength="24"></label>
<label>Comune <input name="municipality" required maxlength="100"></label>
<label>Provincia <input name="province" required minlength="2" maxlength="2"></label>
</fieldset>
<fieldset><legend>Referente principale</legend>
<label>Nome e cognome <input name="full_name" required maxlength="120"></label>
<label>Ruolo <input name="role" maxlength="100"></label>
<label>Email <input type="email" name="email" required maxlength="254"></label>
<label>Telefono <input type="tel" name="phone" required maxlength="40"></label>
</fieldset>
<fieldset><legend>Origine della richiesta</legend>
<label>Fonte <select name="origin" required><option value="">Seleziona</option>
<?php foreach (FVP_LEAD_ORIGINS as $id=>$label): ?><option value="<?= e($id) ?>"><?= e($label) ?></option><?php endforeach; ?>
</select></label>
<label>Agente Core, se fonte Agente <select name="agent"><option value="">Seleziona</option>
<?php foreach ($agents as $id=>$name): ?><option value="<?= $id ?>"><?= e($name) ?></option><?php endforeach; ?>
</select></label>
<label>Riferimento all’informativa <input name="privacy_notice" required maxlength="64" pattern="[A-Za-z0-9._:\-]+"></label>
<label><span><input type="checkbox" name="privacy" value="yes" required> Confermo che informativa e origine della richiesta sono documentate</span></label>
</fieldset>
<?php for ($ref = 0; $ref < 3; ++$ref): ?>
<details><summary>Referente aggiuntivo <?= $ref + 1 ?></summary>
<label>Nome e cognome <input name="referents[<?= $ref ?>][full_name]" maxlength="120"></label>
<label>Ruolo <input name="referents[<?= $ref ?>][role]" maxlength="100"></label>
<label>Email <input type="email" name="referents[<?= $ref ?>][email]" maxlength="254"></label>
<label>Telefono <input type="tel" name="referents[<?= $ref ?>][phone]" maxlength="40"></label>
</details>
<?php endfor; ?>
<label>Note <textarea name="notes" maxlength="1000"></textarea></label>
<button name="action" value="create_manual">Salva lead</button>
</form>
</details>
<details>
<summary>Importa richieste da una campagna</summary>
<form method="post" enctype="multipart/form-data" action="<?= e($pageUrl($page)) ?>" class="workspace-filters">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<label>File CSV delle richieste <input type="file" name="leads" accept=".csv,text/csv" required></label>
<button name="action" value="import_native">Importa</button>
</form>
<p>Intestazione: <code>campaign,provider_lead_id,submitted_at,privacy_notice,privacy,company,municipality,province,full_name,email,phone</code>.</p>
<p>Usa il codice campagna già censito, la data originale in formato ISO 8601 con fuso orario e il riferimento all’informativa mostrata. La colonna privacy vale yes solo per le richieste di ricontatto documentate.</p>
</details>
<details>
<summary>Importa contatti cold call o fiera</summary>
<form method="post" enctype="multipart/form-data" action="<?= e($pageUrl($page)) ?>" class="workspace-filters">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<label>File CSV <input type="file" name="leads" accept=".csv,text/csv" required></label>
<button name="action" value="import_contacts">Importa contatti</button>
</form>
<p><code>id_contatto,origin,privacy_notice,privacy,company,municipality,province,full_name,email,phone</code></p>
<p>Usa <code>cold_call</code> o <code>fiera</code> come fonte, un identificativo stabile per contatto e la conferma documentata come <code>yes</code>.</p>
</details>
<?php endif; ?>
<form method="get" class="workspace-filters">
<?php if ($kanban): ?><input name="vista" type="hidden" value="kanban"><?php endif; ?>
<label>Stato
<select name="stato">
<option value="">Tutti gli stati</option>
<?php foreach (TPS_TCRM_STATES as $status => $label): ?>
<option value="<?= e($status) ?>"<?= $status === $filters['stato'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
</select></label>
<?php if ($canAssign): ?>
<label>Assegnazione
<select name="assegnazione">
<option value="">Tutte le richieste</option>
<option value="libero"<?= $filters['assegnazione'] === 'libero' ? ' selected' : '' ?>>Da assegnare</option>
<option value="assegnato"<?= $filters['assegnazione'] === 'assegnato' ? ' selected' : '' ?>>Assegnate</option>
</select></label>
<?php endif; ?>
<label>Ingresso
<select name="ingresso">
<option value="">Tutti gli ingressi</option>
<option value="manuale"<?= $filters['ingresso'] === 'manuale' ? ' selected' : '' ?>>Inserimento manuale</option>
<option value="sito"<?= $filters['ingresso'] === 'sito' ? ' selected' : '' ?>>Form del sito</option>
<option value="campagna"<?= $filters['ingresso'] === 'campagna' ? ' selected' : '' ?>>Modulo della campagna</option>
</select></label>
<button>Applica filtri</button><a href="/tcrm/">Azzera filtri</a>
</form>
<?php if (is_string($notice)): ?><p role="status"><?= e($notice) ?></p><?php endif; ?>
<?php if ($rows === []): ?>
<p>Nessuna richiesta in questa pagina.</p>
<?php else: ?>
<?php if ($kanban): ?><script defer src="/tcrm/?asset=kanban"></script><div class="tcrm-board" data-crm-board><?php endif; ?>
<?php foreach ($kanban ? TPS_TCRM_STATES : ['' => ''] as $column => $label): ?>
<?php if ($kanban): ?>
<section class="tcrm-column" data-crm-stage="<?= e($column) ?>"><h2><?= e($label) ?></h2>
<p>Previsione ponderata dei lead visibili:
<?php $forecast = null; foreach ($rows as [, $candidate]) {
    if ($candidate['commercial_state'] !== $column) continue;
    $weighted = tpsTcrmPipelineAge($candidate, $policy)['weighted'];
    if ($weighted !== null) $forecast = ($forecast ?? 0) + $weighted;
} ?>
<?= $forecast === null ? '—' : number_format($forecast / 100, 2, ',', '.') . ' €' ?></p>
<?php endif; ?>
<?php foreach ($rows as [$lead, $record, $events]):
if ($kanban && $record['commercial_state'] !== $column) continue;
$health = tpsTcrmPipelineAge($record, $policy);
?>
<article<?= $health['late'] ? ' class="tcrm-stalled"' : '' ?><?= $kanban ? ' draggable="true" data-lead-card="' . e($record['id']) . '"' : '' ?>>
<h2><?= e($lead['company']['name']) ?></h2>
<p><?= e($lead['company']['municipality']) ?> (<?= e($lead['company']['province']) ?>) · <?= e(TPS_TCRM_STATES[$record['commercial_state']] ?? $record['commercial_state']) ?></p>
<p<?= $health['late'] ? ' class="tcrm-alert"' : '' ?>>
<?= $health['late'] ? 'Da ricontattare · ' : '' ?><?= $health['days'] ?> giorni nella fase
<?php if ($health['late'] && $record['account_id'] !== null): ?> · Visibile nella coda del commerciale assegnato<?php endif; ?>
</p>
<p>Probabilità <?= $health['probability'] ?>% · Valore ponderato <?= $health['weighted'] === null ? '—' : number_format($health['weighted'] / 100, 2, ',', '.') . ' €' ?></p>
<dl>
<dt>Referente</dt><dd><?= e($lead['contact']['full_name']) ?></dd>
<dt>Email</dt><dd><?= e($lead['contact']['email']) ?></dd>
<dt>Telefono</dt><dd><?= e($lead['contact']['phone']) ?></dd>
<dt>Fonte</dt><dd><?= e(tpsTcrmLeadOrigin($lead)) ?></dd>
<?php if (!empty($lead['acquisition']['agent_id'])):
$agent = operationalFind($pdo, (int) $lead['acquisition']['agent_id']); ?>
<dt>Agente</dt><dd><?= e($agent['username'] ?? 'Agente Core #' . (int) $lead['acquisition']['agent_id']) ?></dd>
<?php endif; ?>
<?php if (!empty($lead['acquisition']['operator_id'])):
$operator = operationalFind($pdo, (int) $lead['acquisition']['operator_id']); ?>
<dt>Inserito da</dt><dd><?= e($operator['username'] ?? 'Operatore Core #' . (int) $lead['acquisition']['operator_id']) ?></dd>
<?php endif; ?>
<?php foreach ($lead['referents'] ?? [] as $referent): ?>
<dt>Altro referente</dt><dd><?= e($referent['full_name']) ?> · <?= e($referent['email']) ?> · <?= e($referent['phone']) ?></dd>
<?php endforeach; ?>
<dt>Campagna</dt><dd><?= e($lead['campaign']['code'] ?? 'Senza campagna') ?></dd>
<dt>Richiesta ricevuta</dt><dd><?= e($lead['created_at']) ?></dd>
<?php if (!empty($lead['notes'])): ?><dt>Note</dt><dd><?= e($lead['notes']) ?></dd><?php endif; ?>
</dl>
<form method="post" action="<?= e($pageUrl($page)) ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<input type="hidden" name="lead" value="<?= e($record['id']) ?>">
<input type="hidden" name="from_state" value="<?= e($record['commercial_state']) ?>">
<label>Valore stimato (€) <input name="deal_value" inputmode="decimal" maxlength="12" value="<?= e($record['value_cents'] === null ? '' : number_format((int)$record['value_cents'] / 100, 2, '.', '')) ?>"></label>
<label>Chiusura prevista <input type="date" name="expected_close" value="<?= e($record['expected_close'] ?? '') ?>"></label>
<label>Etichette, separate da virgola <input name="tags" maxlength="300" value="<?= e($record['tags'] ?? '') ?>"></label>
<label>Stato
<select name="state">
<?php foreach (TPS_TCRM_STATES as $status => $label): ?>
<option value="<?= e($status) ?>"<?= $status === $record['commercial_state'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
</select></label>
<?php if ($canAssign): ?>
<label>Commerciale
<select name="assigned">
<option value="0">Da assegnare</option>
<?php foreach ($staff as $id => $name): ?>
<option value="<?= $id ?>"<?= $id === (int) $record['account_id'] ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach; ?>
</select></label>
<?php endif; ?>
<label>Appuntamento in sede (ora italiana)
<input type="datetime-local" name="appointment" value="<?= e(!empty($events[0]['appointment_at']) ? (new DateTimeImmutable($events[0]['appointment_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d\TH:i') : '') ?>"></label>
<button>Salva aggiornamento</button>
</form>
<?php if ($events !== []): ?>
<details>
<summary>Ultimi aggiornamenti</summary>
<ul>
<?php foreach ($events as $event): ?>
<li><?= e($event['created_at']) ?> UTC · <?= e(TPS_TCRM_STATES[$event['state']] ?? $event['state']) ?>
<?php if ($event['assigned_account'] !== null): ?> · Assegnato al commerciale #<?= (int) $event['assigned_account'] ?><?php endif; ?>
<?php if ($event['appointment_at'] !== null): ?> · Visita <?= e((new DateTimeImmutable($event['appointment_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Rome'))->format('d/m/Y H:i')) ?><?php endif; ?></li>
<?php endforeach; ?>
</ul>
</details>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?php if ($kanban): ?></section><?php endif; ?>
<?php endforeach; ?>
<?php if ($kanban): ?></div><?php endif; ?>
<?php endif; ?>
<nav aria-label="Pagine delle richieste">
<?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>">Pagina precedente</a><?php endif; ?>
<?php if ($more): ?><a href="<?= e($pageUrl($page + 1)) ?>">Pagina successiva</a><?php endif; ?>
</nav>
