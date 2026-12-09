# Ingresso Fotovoltaico Pro per Trasys CRM

Prototipo per una futura installazione Krayin dedicata. I file in questa directory restano fuori dalla document root di Fotovoltaico Pro.

- Copiare il controller in `app/Http/Controllers/`, il file di configurazione in `config/` e la migrazione in `database/migrations/`.
- Nel file `routes/api.php` dell'installazione Krayin, registrare `Route::post('/v1/leads', \\App\\Http\\Controllers\\LeadIntakeController::class)->middleware('throttle:60,1');`.
- Impostare nel secret store un token casuale dedicato e gli identificativi della pipeline, del primo stadio, del referente, del tipo e della fonte.
- Usare un database dedicato e la document root `public/` di Laravel. Configurare il backup del database e della chiave applicativa. Verificare che Krayin riconosca HTTPS anche dietro eventuale proxy.
- Prima della produzione collaudare un invio sintetico nuovo, il reinvio con lo stesso identificativo e un conflitto. Accertare che il lead sia visibile alla squadra commerciale e che eliminazione, retention e backup coprano anche l'archivio cifrato di acquisizione.
- Configurare l'adapter di Fotovoltaico Pro solo dopo la verifica. La coda contiene anche le richieste precedenti alla configurazione.
