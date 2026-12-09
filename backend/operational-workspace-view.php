<?php if (!defined('FVP_WORKSPACE') || !isset($titled, $area, $rows)) { http_response_code(404); exit; } ?>
<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titled[$area]) ?> · Fotovoltaico Pro</title>
<link rel="stylesheet" href="/backend/operational-workspaces.css">
</head>
<body>
<header>
<nav aria-label="Aree operative">
<a href="/backend/">Pannello operativo</a>
<?php if (fvpWorkspaceAllowed($account, 'tcrm')): ?><a href="/tcrm/"<?= $area === 'tcrm' ? ' aria-current="page"' : '' ?>>Trasys CRM</a><?php endif; ?>
<?php if (fvpWorkspaceAllowed($account, 'smm')): ?><a href="/smm/"<?= $area === 'smm' ? ' aria-current="page"' : '' ?>>Social Media Management</a><?php endif; ?>
</nav>
<form method="post" action="/backend/">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<button name="action" value="logout">Esci</button>
</form>
</header>
<main>
<h1><?= e($titled[$area]) ?></h1>
<?php if ($area === 'tcrm'): ?>
<p>Richieste aziendali dal sito e dalle campagne</p>
<?php if ($canAssign): ?>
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
<?php endif; ?>
<form method="get" class="workspace-filters">
<label>Stato
<select name="stato">
<option value="">Tutti gli stati</option>
<?php foreach (FVP_CRM_STATES as $status => $label): ?>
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
<option value="sito"<?= $filters['ingresso'] === 'sito' ? ' selected' : '' ?>>Form del sito</option>
<option value="campagna"<?= $filters['ingresso'] === 'campagna' ? ' selected' : '' ?>>Modulo della campagna</option>
</select></label>
<button>Applica filtri</button><a href="/tcrm/">Azzera filtri</a>
</form>
<?php if (is_string($notice)): ?><p role="status"><?= e($notice) ?></p><?php endif; ?>
<?php if ($rows === []): ?>
<p>Nessuna richiesta in questa pagina.</p>
<?php else: ?>
<?php foreach ($rows as [$lead, $record, $events]): ?>
<article>
<h2><?= e($lead['company']['name']) ?></h2>
<p><?= e($lead['company']['municipality']) ?> (<?= e($lead['company']['province']) ?>) · <?= e(FVP_CRM_STATES[$record['commercial_state']] ?? $record['commercial_state']) ?></p>
<dl>
<dt>Referente</dt><dd><?= e($lead['contact']['full_name']) ?></dd>
<dt>Email</dt><dd><?= e($lead['contact']['email']) ?></dd>
<dt>Telefono</dt><dd><?= e($lead['contact']['phone']) ?></dd>
<dt>Ingresso</dt><dd><?= ($lead['source_page'] ?? '') === 'native_form' ? 'Modulo della campagna' : 'Form del sito' ?></dd>
<dt>Campagna</dt><dd><?= e($lead['campaign']['code'] ?? 'Senza campagna') ?></dd>
<dt>Richiesta ricevuta</dt><dd><?= e($lead['created_at']) ?></dd>
<?php if (!empty($lead['notes'])): ?><dt>Note</dt><dd><?= e($lead['notes']) ?></dd><?php endif; ?>
</dl>
<form method="post" action="<?= e($pageUrl($page)) ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<input type="hidden" name="lead" value="<?= e($record['id']) ?>">
<label>Stato
<select name="state">
<?php foreach (FVP_CRM_STATES as $status => $label): ?>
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
<li><?= e($event['created_at']) ?> UTC · <?= e(FVP_CRM_STATES[$event['state']] ?? $event['state']) ?>
<?php if ($event['assigned_account'] !== null): ?> · Assegnato al commerciale #<?= (int) $event['assigned_account'] ?><?php endif; ?>
<?php if ($event['appointment_at'] !== null): ?> · Visita <?= e((new DateTimeImmutable($event['appointment_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Rome'))->format('d/m/Y H:i')) ?><?php endif; ?></li>
<?php endforeach; ?>
</ul>
</details>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?php endif; ?>
<nav aria-label="Pagine delle richieste">
<?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>">Pagina precedente</a><?php endif; ?>
<?php if ($more): ?><a href="<?= e($pageUrl($page + 1)) ?>">Pagina successiva</a><?php endif; ?>
</nav>
<?php else: ?>
<form method="get" class="workspace-filters">
<label>Periodo
<select name="periodo">
<?php foreach ([7, 30, 90] as $choice): ?><option value="<?= $choice ?>"<?= $days === $choice ? ' selected' : '' ?>>Ultimi <?= $choice ?> giorni</option><?php endforeach; ?>
</select></label><button>Mostra risultati</button>
</form>
<p>Richieste acquisite negli ultimi <?= $days ?> giorni: <strong><?= $total ?></strong></p>
<p>Budget complessivo pianificato per il test: <strong>5,00 €</strong></p>
<p>I dati di spesa degli account social sono in attesa di collegamento.</p>
<?php if ($rows === []): ?>
<p>Nessuna richiesta nel periodo.</p>
<?php else: ?>
<table>
<caption>Richieste per campagna</caption>
<thead><tr><th scope="col">Campagna</th><th scope="col">Form del sito</th><th scope="col">Modulo della campagna</th><th scope="col">Lead con appuntamento</th></tr></thead>
<tbody>
<?php foreach ($rows as $campaign => $metrics): ?>
<tr><th scope="row"><?= e((string) $campaign) ?></th><td><?= $metrics['leads'] - $metrics['native'] ?></td><td><?= $metrics['native'] ?></td><td><?= $metrics['appointments'] ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
