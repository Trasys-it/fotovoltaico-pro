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
<a href="/tcrm/"<?= $area === 'tcrm' ? ' aria-current="page"' : '' ?>>Trasys CRM</a>
<a href="/smm/"<?= $area === 'smm' ? ' aria-current="page"' : '' ?>>Social Media Management</a>
</nav>
<form method="post" action="/backend/">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<button name="action" value="logout">Esci</button>
</form>
</header>
<main>
<h1><?= e($titled[$area]) ?></h1>
<?php if ($area === 'tcrm'): ?>
<p>Richieste aziendali dal sito</p>
<?php if ($rows === []): ?>
<p>Nessuna richiesta in questa pagina.</p>
<?php else: ?>
<?php foreach ($rows as [$lead, $state]): ?>
<article>
<h2><?= e($lead['company']['name']) ?></h2>
<p><?= e($lead['company']['municipality']) ?> (<?= e($lead['company']['province']) ?>) · <?= e($state) ?></p>
<dl>
<dt>Referente</dt><dd><?= e($lead['contact']['full_name']) ?></dd>
<dt>Email</dt><dd><?= e($lead['contact']['email']) ?></dd>
<dt>Telefono</dt><dd><?= e($lead['contact']['phone']) ?></dd>
<dt>Campagna</dt><dd><?= e($lead['campaign']['code'] ?? 'Senza campagna') ?></dd>
<dt>Richiesta ricevuta</dt><dd><?= e($lead['created_at']) ?></dd>
<?php if (!empty($lead['notes'])): ?><dt>Note</dt><dd><?= e($lead['notes']) ?></dd><?php endif; ?>
</dl>
</article>
<?php endforeach; ?>
<?php endif; ?>
<nav aria-label="Pagine delle richieste">
<?php if ($page > 1): ?><a href="?pagina=<?= $page - 1 ?>">Pagina precedente</a><?php endif; ?>
<?php if ($more): ?><a href="?pagina=<?= $page + 1 ?>">Pagina successiva</a><?php endif; ?>
</nav>
<?php else: ?>
<p>Richieste acquisite negli ultimi 30 giorni: <strong><?= $total ?></strong></p>
<p>Budget complessivo pianificato per il test: <strong>5,00 €</strong></p>
<p>I dati di spesa degli account social sono in attesa di collegamento.</p>
<?php if ($rows === []): ?>
<p>Nessuna richiesta nel periodo.</p>
<?php else: ?>
<table>
<caption>Richieste per campagna</caption>
<thead><tr><th scope="col">Campagna</th><th scope="col">Richieste</th></tr></thead>
<tbody>
<?php foreach ($rows as $campaign => $count): ?>
<tr><th scope="row"><?= e((string) $campaign) ?></th><td><?= $count ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
