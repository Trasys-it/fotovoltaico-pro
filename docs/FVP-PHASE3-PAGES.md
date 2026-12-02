# FVP fase 3 — Pagine dall'Editor

Implementazione iniziale su branch isolato, senza deploy.

## Flusso
1. Amministratore Operativo crea/invita un utente con ruolo **Editor** dalla gestione utenti.
2. L'Editor accede a `/backend/`, apre **Pagine**, scrive titolo, slug, descrizione e contenuto, salva una bozza.
3. L'Editor modifica soltanto le proprie bozze. Le pagine pubblicate sono in sola lettura per l'Editor; non può pubblicare o ritirare pagine.
4. L'Amministratore Operativo può aprire tutte le bozze e pubblicare o ritirare le pagine.
5. Le pagine pubblicate sono raggiungibili su staging da `/pagina.php?slug=slug-della-pagina`. Le bozze non sono pubblicamente disponibili.

## Sicurezza e dati
- Tabella MariaDB/MySQL `fvp_pages` creata dal backend tramite `pagesSchema` (non viene eliminato alcun dato).
- Le richieste di modifica richiedono sessione operativa valida, controllo server-side del ruolo e CSRF.
- Titolo/slug/testo vengono validati lato server; SQL parametrizzato; rendering di HTML e testo con escape per evitare HTML/script iniettati.
- L'endpoint pubblico è limitato a HTTPS e host `staging.fotovoltaicopro.it`; accesso al database via configurazione privata `/home/tksitaly/fotovoltaicopro-private/staging/config.php`.
- Ambiente di staging escluso dall'indicizzazione. Nessun aggiornamento o pubblicazione in produzione.

## Verifiche necessarie prima del merge/deploy
- PHP lint su tutti i file modificati, compatibilità configurazione PHP del server e test su database staging.
- Test accesso Editor/Amministratore Operativo, CSRF, proprietà bozze, sessioni scadute e collisioni slug.
- Test XSS, link pubblici, ritiro della pagina e accessibilità dell'interfaccia.
- Verificare che il deployment Astro copi `public/pagina.php` e che la configurazione server esegua PHP in staging.
- Collegare le otto schede guida della homepage ai relativi slug **solo dopo** la creazione delle pagine, per evitare collegamenti 404.
- La versione attuale usa testo semplice con paragrafi, non un editor visuale WYSIWYG e non gestisce media allegati.

**Stato:** codice proposto su branch, non verificato su staging e non pubblicato.
