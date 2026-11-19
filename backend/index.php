<?php
declare(strict_types=1);
ini_set('display_errors','0');
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store, private');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'HEAD') { http_response_code(405); header('Allow: GET, HEAD'); exit; }
?>
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Backend | Fotovoltaico Pro</title><link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="stylesheet" href="./backend.css"></head><body><main><article><img src="/favicon.svg" alt="" width="80" height="80"><p class="eyebrow">FOTOVOLTAICO PRO · CONTROL PANEL</p><h1>Prima configurazione</h1><p class="status">Ambiente di staging · configurazione protetta</p><p>La registrazione amministrativa non è ancora abilitata. Prima di aprire l’installazione, occorre predisporre la configurazione privata del database e il token di attivazione monouso.</p><ol><li>Verifica ambiente PHP</li><li>Configurazione privata e database</li><li>Creazione amministratore</li><li>Attivazione MFA e chiavi di recupero</li><li>Configurazione SMTP</li></ol><p class="small">Nessuna password o credenziale è richiesta in questa pagina. Non inserire segreti nella chat o nel repository.</p><a href="/">Torna al portale</a></article></main><footer>Trasys S.r.l. · Fotovoltaico Pro</footer></body></html>
