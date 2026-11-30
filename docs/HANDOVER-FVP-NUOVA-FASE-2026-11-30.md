# HANDOVER OPERATIVO — FOTOVOLTAICO PRO
## Ripresa dello sviluppo in una nuova chat — 30 novembre 2026

**Destinatari:** nuova sessione ChatGPT, sviluppatori TPS/TWC, Amministratore Tecnico.  
**Stato:** documento di passaggio di consegne; **nessun deploy o cambio runtime autorizzato da questo handover**.

## 1. Identità e obiettivi

- Progetto: **Fotovoltaico Pro** — portale nazionale informativo B2B per il fotovoltaico aziendale, indipendente dai singoli installatori (secondo `docs/roadmap.md`).
- Repository GitHub: **https://github.com/Trasys-it/fotovoltaico-pro** — **pubblico** al 30/11/2026.
- Riferimento corrente verificato: branch `main`, commit **`fa5462611be6c134b4c69138a1cb110ac22ca241`**.
- Staging storico: **https://staging.fotovoltaicopro.it/** e backend **https://staging.fotovoltaicopro.it/backend/**. Staging protetto da HTTP Basic nelle precedenti attività; test autenticato reale del 30/11 **non effettuato**.
- Produzione: **fotovoltaicopro.it**. L'handover non attesta la sua situazione attuale né autorizza una pubblicazione.
- L'obiettivo della prossima chat è concordare **la prossima fase di Fotovoltaico Pro**, partendo dalla baseline effettiva, senza presumere che si debba migrare il sito su IperNatura.

## 2. Contesto strategico

**Project Studio (PS)** è la fabbrica/assemblatore. **Template TWC** indica un sito consegnato autonomo fin dal primo avvio, con il proprio database, Core, plugin, utenti, chiavi e hosting. I plugin PHP standardizzati rimangono nel catalogo riutilizzabile della fabbrica, mentre **nessun dato applicativo** è condiviso tra Template e PS.

Ogni Amministratore Tecnico locale decide **se e quando** installare gli aggiornamenti Core/plugin, previo collaudo in staging, checkpoint e piano di rollback. Il fatto che PS produca gli aggiornamenti non crea una dipendenza runtime.

**Decisione successiva presa in questa conversazione:** non ricollocare/riscrivere automaticamente FVP nella fabbrica. FVP è stato preservato come riferimento tecnico e storico, mentre l'installazione da zero del Core TWC è stata assegnata al Template di test IperNatura. L'utente adesso richiede una **nuova fase FVP**: chiarire le priorità concrete nella nuova chat prima di eseguire interventi.

Il sito IperNatura è un progetto **distinto**, con repository `Trasys-it/template-ipernatura` e una propria strategia Astro/e-commerce. **Non trasferire automaticamente decisioni specifiche di IperNatura a FVP.**

## 3. Stato GitHub verificato il 30/11/2026

L'accesso GitHub con ChatGPT, dopo una riconnessione del plugin, è stato riprovato con esito positivo. Su `fotovoltaico-pro` risultano permessi di amministrazione del collegamento e repository pubblico.

Ultimi workflow del repository FVP:
- **TWC plugin manager staging deployment** — 22/11/2026, **success**. URL: https://github.com/Trasys-it/fotovoltaico-pro/actions/runs/45069830364 .
- **TWC plugin package validation** — più esecuzioni del 22/11, **success**.
- **TWC isolated restore preview** — 21/11, **success** su test sintetici.

**Interpretazione:** successo di GitHub Actions non significa che l'intero backend sia stato collaudato con autenticazione, MFA, dati reali o ripristino end-to-end. Nessun deployment FVP più recente è risultato nei workflow interrogati in questa verifica.

Il collegamento cPanel tramite GitHub Actions è stato validato nei workflow **di Project Studio/IperNatura**, non con un test diretto del server FVP:
- https://github.com/Trasys-it/twc-project-studio/actions/runs/46238228845 (29/11, cPanel UAPI read-only riuscita);
- https://github.com/Trasys-it/twc-project-studio/actions/runs/46377371195 (30/11, preflight cPanel/IperNatura riuscito; accesso HTTPS pubblico dello staging da approfondire).
**Non usare questi risultati per affermare che le credenziali FTPS e il deploy di Fotovoltaico Pro siano oggi funzionanti.**

## 4. Componenti applicativi presenti

Repository `main`:
- **Frontend:** Astro, con sorgenti `src/pages/index.astro`, `astro.config.mjs`, `package.json`, controlli SEO/sitemap.
- **Backend PHP:** directory `backend/`, **29 file PHP** più CSS, JavaScript e MJS. Comprende bootstrap, autenticazione, account/ruoli, utenti operativi, sessioni, SMTP, i18n, dashboard, Plugin Manager, backup ed estrazione isolata.
- **Plugin manifest:** `plugins/twc-backend/twc-plugin.json`.
- **Test PHP:** `tests/` per plugin, backup, ruoli, utenti e flussi sintetici.
- **Workflow:** `.github/workflows/`, tra cui build/test e deploy dello staging mediante FTPS.

Riferimento ai sorgenti: https://github.com/Trasys-it/fotovoltaico-pro/tree/main/backend

Archivio consegna backend, snapshot congelato: https://github.com/Trasys-it/fotovoltaico-pro/archive/refs/heads/handover/fvp-backend-20261128.zip

Handover tecnico dettagliato precedente (nel repository PS):
https://github.com/Trasys-it/twc-project-studio/blob/main/docs/handover/HANDOVER-FVP-BACKEND-TO-TWC-2026-11-28.md

## 5. Confini tra Core e plugin

Secondo `docs/twc-plugin-architecture.md`:
- **TWC Core e Control Panel tecnico** non sono disinstallabili. Lì restano login/MFA dell'Amministratore Tecnico, recovery tecnica, Plugin Manager e backup.
- Il **backend operativo** (dashboard, utenti operativi e future funzioni editoriali) è **candidato a plugin `twc-backend`**, ma **non è ancora estratto o attivabile come vero plugin indipendente**.
- Il gestore attuale importa ZIP firmati con Ed25519, verifica manifest/dimensioni/percorsi e li archivia come **disabilitati** fuori webroot; **non esegue codice PHP del plugin**.
- Installazione/attivazione effettiva, gestione dipendenze, migrazioni e rollback applicativo dei plugin restano da realizzare/testare.
- La chiave pubblica attendibile deve essere predisposta separatamente; non fidarsi della chiave fornita dal pacchetto da installare.

**Attenzione:** `backend/index.php` blocca host diversi da `staging.fotovoltaicopro.it` e usa un percorso privato hardcoded dello staging. Le tabelle SQL operative portano prefisso `fvp_`. È codice legato a FVP: non copiarlo direttamente in un altro sito.

## 6. Backup, recovery e sicurezza — stato

Sono presenti moduli di backup cifrato, snapshot MySQL, bundle e anteprima di restore isolato. I test fin qui considerati sono **sintetici**; le note di progetto non dichiarano completato un Disaster Recovery integrale con account reali e restore MySQL.

`docs/backup-recovery.md` definisce il target: backup consistente di file, DB, configurazioni e chiavi indispensabili, cifratura autenticata, off-site Google Drive (pianificato), test di restore isolato, checkpoint e rollback. **Non dare per implementato ciò che è solo specificato.**

La baseline staging del Plugin Manager è stata distribuita con workflow FTPS; non è transazionale e un HTTP 401 protetto non equivale a login applicativo riuscito. Eseguire verifica tecnica manuale autorizzata prima di qualsiasi rilascio o promozione.

## 7. Roadmap di prodotto esistente

Fonte: `docs/roadmap.md`. Missione: portale nazionale B2B indipendente per fotovoltaico aziendale.

- SEO tecnica e prestazioni (0.1.3).
- Sei aree editoriali: tecnologia, economia, settori, simulatori, sostenibilità, news/normativa (0.2).
- Guide originali revisionate e referenziate (0.3).
- Simulatori pubblici con ipotesi esplicite (0.4).
- Area riservata (0.5), analisi avanzata (0.6), lead con privacy (0.7), news/normativa (0.8), portale completo (1.0).
- Staging `noindex` e protetto, niente tracking/GA4 prima del consenso, produzione dopo collaudo e checklist privacy.

**La roadmap documenta obiettivi, non certifica che tutte le tappe siano state rilasciate.**

## 8. Vincoli operativi per la nuova chat

1. **Non modificare la produzione** senza richiesta esplicita, backup verificato e approvazione.
2. Non sovrascrivere database, account AT/AO, sessioni o chiavi con fixture o copie da altri progetti.
3. Nessun deploy o modifica a cPanel/GitHub Actions senza preflight, ambito chiaro e autorizzazione.
4. Prima di ogni intervento: leggere il commit `main` attuale, confrontarlo con lo snapshot, esaminare le Actions e individuare l'area impattata.
5. Conservarne la cronologia Git; lavorare in branch isolati, testare e usare PR prima di integrare.
6. Budget aggiuntivo **€0** salvo approvazione specifica; non dare per inclusi costi API/CI/hosting.
7. Evitare regressioni: verificare accesso tecnico e operativo con controlli reali, non soltanto un HTTP status code.
8. Il repository è ora **pubblico**: verificare sicurezza di tutti i branch e della **storia Git** per eventuali segreti committati; se emergono, revocare/ruotare le credenziali (anche se poi eliminate dal codice).

## 9. Prima fase consigliata in nuova chat (nessuna operazione eseguita)

**Fase A — Audit e decisione:** accertare disponibilità dei domini e del backend, raccogliere screenshot/risultato login autorizzato AT, inventariare funzioni completate e incomplete, confrontare con l'obiettivo della nuova fase.

**Fase B — Piano minimo:** definire un unico obiettivo di breve durata (per esempio rilascio prima sezione editoriale o verifica del Control Panel), con specifiche, step Git e test.

**Fase C — Sviluppo:** realizzare una modifica isolata alla volta nel repository FVP; CI sintetica, staging, collaudo con utente AT, autorizzazione all'eventuale promozione.

## 10. Domanda di apertura della nuova chat

> Riprendiamo Fotovoltaico Pro dal repository pubblico `Trasys-it/fotovoltaico-pro`. Leggi il file `docs/HANDOVER-FVP-NUOVA-FASE-2026-11-30.md` e lo stato GitHub attuale. Non toccare produzione né staging prima che abbiamo concordato l'obiettivo della nuova fase. Partiamo con un audit delle funzioni attuali e scegliamo la prima attività concreta.

## 11. Collegamenti di riferimento

- https://github.com/Trasys-it/fotovoltaico-pro
- https://github.com/Trasys-it/fotovoltaico-pro/blob/main/docs/roadmap.md
- https://github.com/Trasys-it/fotovoltaico-pro/blob/main/docs/twc-plugin-architecture.md
- https://github.com/Trasys-it/fotovoltaico-pro/blob/main/docs/plugin-manager-staging.md
- https://github.com/Trasys-it/fotovoltaico-pro/blob/main/docs/backup-recovery.md
- https://github.com/Trasys-it/twc-project-studio/blob/main/docs/TWC-PROJECT-STUDIO-MANUALE-ARCHITETTURA-v1.md

---

**Handover preparato il 30/11/2026. Non sono stati eseguiti deploy, migrazioni DB, interventi cPanel o cambi di configurazione.**
