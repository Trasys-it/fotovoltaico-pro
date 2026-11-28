# HANDOVER — Backend PHP Fotovoltaico Pro → TWC / IperNatura

**Data:** 28/11/2026  
**Sorgente verificata:** repository privato `Trasys-it/fotovoltaico-pro`, branch `main`, commit **`fa5462611be6c134b4c69138a1cb110ac22ca241`**.  
**Destinazione logica:** Project Studio / nuova chat IperNatura.  
**Finalità:** inventario e riuso selettivo dei componenti PHP; **non** migrazione degli account o dell'hosting FVP.

## Decisioni operative vincolanti

1. **Fotovoltaico Pro si ferma:** non eseguire deploy, reinstallazioni, ridenominazioni o modifiche al database e ai suoi segreti. FVP è il repository sorgente di riferimento.
2. **Project Studio è la fabbrica.** I Template sono siti indipendenti fin dal primo avvio. Nessuna condivisione di database, account, contenuti, sessioni o chiavi con PS o fra Template.
3. **Per IperNatura installare prima il Core da zero**, poi componenti approvati, con cPanel API autorizzate o ZIP+installer HTTPS (due metodi di installazione del progetto). Installazione in staging indipendente prima di qualsiasi rilascio.
4. **Il Control Panel tecnico appartiene al Core**, mai al plugin disinstallabile; comprende amministrazione tecnica, MFA, backup/recovery, installer e aggiornamenti. Il **backend operativo** è il futuro primo plugin TWC, ma **non è ancora estratto**.
5. Le release dei plugin sono sviluppate/testate da PS, firmate, installabili in ciascun Template. **L'Amministratore Tecnico locale approva** gli aggiornamenti; il funzionamento del Template non dipende da PS.
6. Frontend pubblico/editoriale: **Astro**. Il motore e-commerce è una decisione distinta: nella fase esplorativa fu valutato **Bagisto**, ma successive decisioni progettuali possono aver preferito **PrestaShop**; non imporre il motore dal backend FVP. Verificare la decisione corrente nella nuova chat/manuale.

## Come ottenere tutti i file originali

- **Cartella sorgente PHP e asset:** https://github.com/Trasys-it/fotovoltaico-pro/tree/fa5462611be6c134b4c69138a1cb110ac22ca241/backend
- **Archivio ZIP completo del repository a quel commit:** https://github.com/Trasys-it/fotovoltaico-pro/archive/fa5462611be6c134b4c69138a1cb110ac22ca241.zip
- **Repository:** https://github.com/Trasys-it/fotovoltaico-pro
- Repository privato: serve un account GitHub autorizzato. L'archivio contiene **anche codice non relativo al backend**; estrarre soltanto `backend/` e, se utili, `tests/` e `docs/`. Non vi devono essere dati reali di hosting, che vivono fuori repository.

**Inventario verificato:** 29 file PHP in `backend/`, oltre agli asset CSS, JS e al modulo QR JS/MJS. Il solo ZIP dei file PHP non riproduce l'interfaccia, per cui non eliminare gli asset necessari.

### File PHP (29)

```text
backend/account-invite.php
backend/account-provision.php
backend/activation-error.php
backend/activation-view.php
backend/auth-feedback.php
backend/authenticator-label.php
backend/backup-bundle.php
backend/backup-engine.php
backend/backup-mysql.php
backend/backup-restore-preview.php
backend/backup-snapshot.php
backend/dashboard-view.php
backend/db-check.php
backend/i18n-en.php
backend/i18n.php
backend/index.php
backend/operational-auth.php
backend/operational-view.php
backend/plugin-manager.php
backend/preflight.php
backend/rbac-core.php
backend/recovery-guide.php
backend/smtp-core.php
backend/staff-management.php
backend/staff-profile.php
backend/staff-recovery-view.php
backend/staff-recovery.php
backend/staff-sessions.php
backend/staff-state.php
```

**Asset UI**: `backend/backend.css`, `dashboard-v020.css/js`, `webcore-ui-v100.css/js`, `responsive-v1.css`, `auth-feedback-v1.css/js`, `staff-forms-v1.css`, `staff-notice-v1.js`, `invite-notice-v02381.js`, `smtp-feedback-v1.js`, `recovery-guide.css`, `totp-qr-entry.mjs`.

## Mappa del codice e destinazione

| File / gruppo | Contenuto | Destinazione proposta |
|---|---|---|
| `index.php` | Front controller attuale, autenticazione, bootstrap e azioni amministrative | **Rifattorizzare**, non ricopiare su IperNatura |
| `rbac-core.php` | Ruoli e autorizzazioni; separazione AT/operativi | Core Identity/Policy, adattato a interfacce stabili |
| `plugin-manager.php` | ZIP firmati Ed25519, registro plugin, installazione inattiva/rimozione | Core tecnico, con hardening e test |
| `account-*.php`, `staff-*.php`, `operational-auth.php` | Provisioning, identità operative, inviti, sessioni, profili e recovery | Plugin `twc-plugin-backend` + servizi Identity Core |
| `dashboard-view.php`, `operational-view.php`, asset CSS/JS | UI Control Panel e backend operativo FVP | Separare Control Panel Core da dashboard operativa |
| `backup-*.php` | Prototipi cifratura, inventario, DB, bundle e anteprima restore | Core Backup/Recovery; **non** considerare DR pronto |
| `smtp-core.php`, `auth-feedback.php`, `authenticator-label.php` | Email e sicurezza UX | Servizi Core riutilizzabili |
| `i18n*.php` | Traduzione/interfaccia | Servizio locale per singolo Template |
| `preflight.php`, `db-check.php`, `recovery-guide.php` | Prerequisiti e diagnostica | Installer/strumenti Core con privacy e accessi verificati |

## Incompatibilità concrete da risolvere

- `backend/index.php` verifica esplicitamente **`staging.fotovoltaicopro.it`** e HTTPS, e imposta `$dir='/home/tksitaly/fotovoltaicopro-private/staging'`; ricopiato su IperNatura rifiuterebbe la richiesta o leggerebbe il posto sbagliato.
- `backend/db-check.php` usa lo stesso percorso privato hardcoded.
- `dashboard-view.php` imposta progetto **“Fotovoltaico Pro”**, ambiente **“Staging”**, versione **0.2.3.12.5**.
- Tabelle esistenti sono prefissate **`fvp_`**; non condividere queste tabelle né importare l'intero DB FVP nel nuovo Template.
- Il login e il bootstrap del backend sono **accoppiati** al Core FVP: estrazione vera del plugin ancora da realizzare.
- `preflight.php` richiede PHP **>= 8.4** e `pdo_mysql`, `sodium`, `openssl`, Argon2id, `mbstring`; controllare le nuove versioni del Core prima di usare prerequisiti storici.
- Cartelle private, `config.php`, chiavi, file MFA, sessioni e configurazioni cPanel **non sono disponibili** nel repository e non devono essere copiati nell'handover.
- Il Plugin Manager sa convalidare pacchetti ZIP e predisporre plugin disattivati; **non** è un loader completo di plugin attivati. La firma fidata va configurata indipendentemente.
- `backup-restore-preview.php` verifica ed estrae solo piccoli fixture in cartelle isolate (limite 16 MiB); non è un ripristino completo del sito.
- La presenza di codice in `main` **non certifica** che la release completa sia funzionante sul nuovo server. Separare test sintetici, staging e collaudo con accesso AT.

## Sequenza per il nuovo Template IperNatura

1. Verificare manuali/progetti correnti in `Trasys-it/twc-project-studio` e la destinazione effettiva (dominio `.it` / `.com`, document root).
2. Preflight cPanel **read-only**: PHP, estensioni, MySQL, SSL, spazio, permessi, cron, API; evitare nuovi costi o interventi senza autorizzazione.
3. Installare il **Core pulito** su staging autonomo; generare nuove chiavi e nuovi account AT; collaudare MFA, recovery e controllo ruoli.
4. Creare un repository autonomo per il Template e uno per `twc-plugin-backend`; selezionare codice riusabile senza trascinare configurazioni FVP.
5. Inserire UI operativa e funzioni in plugin riutilizzabili, con manifest, permessi, semver, test e firma.
6. Integrare Astro per le pagine pubbliche/editoriali.
7. Scegliere ed integrare il motore commerce mediante adapter API separato, non scrivere da zero un engine.
8. Eseguire backup/restore isolato, test applicativi, compatibilità, indipendenza da PS, collaudo/approvazione AT prima del rilascio.

## Riferimenti documentali

- Manuale: https://github.com/Trasys-it/twc-project-studio/blob/main/docs/TWC-PROJECT-STUDIO-MANUALE-ARCHITETTURA-v1.md
- Plugin architecture FVP: https://github.com/Trasys-it/fotovoltaico-pro/blob/main/docs/twc-plugin-architecture.md
- Original backend: https://github.com/Trasys-it/fotovoltaico-pro/tree/main/backend
- Regole hosting: https://github.com/Trasys-it/twc-project-studio/blob/main/docs/hosting-installation-modes.md

**Handover conclusivo:** usare FVP come sorgente tecnica di pezzi da estrarre e adattare; **non clonare FVP come Template IperNatura**. Non modificare FVP senza una nuova istruzione esplicita.
