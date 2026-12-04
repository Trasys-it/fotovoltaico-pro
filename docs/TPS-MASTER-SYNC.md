# TPS master sync — Fotovoltaico Pro

Master: edomea/upakk @ 5e3ad6731c3218246dc34326f43db254ff9aa247
Base FCC: 641ace8a28643d3bae7e8d01dc854417fd94baa8
Import runtime/editor: f6de28365d9764ef95fc95c535a2dbfcdd8c46fc

## Stato
- 17 sorgenti master importati, non collegati al backend.
- Token locali TPS applicati alle tre pagine esistenti (home, configuratore, FCC); nessuna modifica alle formule FCC. Non equivale all'installazione del pacchetto tema.
- TPS Security manifest 1.0.1 già presente; compatibilità non verificata.
- Vecchi prototipi editoriali su branch separati, non inclusi nel branch FCC.
- Blocco: autenticazione e tabelle fvp_ vs twc_; serve migrazione verificata, backup e controllo delle dipendenze specifiche uPakk.
- Prossimo: inventario tabelle e migrazione staging, configurazione istanza, integrazione runtime/editor, schemi contenuti e build Decap, tema master 0.5.1.
- Test/build/deploy non eseguiti. Nessuna modifica al master.

## Instance configuration and migration preflight
- Added unmodified master site-config.php and local site.php (staging only; owner/version provisional, production disabled). Not wired into live entrypoints yet.
- Added read-only tpsFvpMigrationPlan(PDO): inventories known legacy tables, flags collisions and unclassified names; no rename or writes. Candidate list requires schema/FK/backup validation against real staging before migration.
- Existing app.key and private directory must be preserved. No migration executed. No PHP lint/build/deploy yet.

## Editor build prerequisites
- Imported master Decap 3.19.0 build script, content CLI, cron and blog/pages schema snapshots. Local types: Italian only, Post and Pagine, core_pages disabled in both environments.
- Schema snapshots require validation against FVP theme build; translation schema and media configuration remain to be integrated. CLI and cron copied but not registered or executed; no production environment enabled.
- No database or server changes. Next: connect core auth and runtime after migration, install theme package and regenerate FVP schemas, validate editorial roles and deploy workflow.

## Transitional editor routing
- Added authenticated staging bridge to official editor HTTP handler before legacy POST form dispatcher; existing session and role checks retained; master operationalSectionAllowed helper used for navigation and section authorization.
- Bridge remains disabled without private opt-in marker and built Decap bundle. No marker created. This is a local temporary integration, not a master change or full Core upgrade; retire on complete migration.
- Existing master publishing role policy unchanged; user requirement for autonomous Editor publication still needs master review. No database changes, tests or deploy performed. Before opt-in: backup, verify all dependencies, content schemas, media, publish workflow and RBAC/CSRF tests.

## Master update PR #67 — search
- New master SHA 2353c209fec62ff3752f34db2d1bb3c44ca082b1; refreshed content core/store/publish and CLI, imported search index, HTTP endpoint, test and documentation exactly from master.
- Theme search is marked in development in master changelog; package 0.5.1 does not establish that it contains the new search changes. Do not claim search frontend or new release installed.
- Search endpoint not deployed or enabled. Before deploy verify public endpoint, staging isolation, index refresh, published-only results, schemas and frontend route. Tests not executed.

## TPS Theme adoption
- Master checked: 4515e2b42eb380163d31090d7980fafa5cca4072. Pinned published package 0.5.1 via GitHub Packages; package availability/access and builds not verified.
- Added local brand, Italian dictionaries, token stylesheet, existing logo, content collections and master views for blog/post/page. Existing homepage/configurator/FCC left intact pending visual integration; no old editorial content migrated. Search route excluded until released package supports it.
- Build needs read:packages access and registry authentication; existing workflows not yet adapted. No deployment. Check single-language schema, asset paths, routes, privacy/cookie semantics, build and FCC before enabling.

## Public layout conversion
- Home and /configuratore/ now render inside official Base.astro, retaining content and existing anchor URLs; removed duplicate header/footer/cookie UI and reused theme chrome. Scoped local page CSS. FCC application untouched.
- Build/test workflow for integration branch uses package read permission and Node registry auth; no deployment. Existing FCC regression tests and PHP syntax checks are included. Package access across owners is not guaranteed. Cookie storage policy and actual rendering must be checked before release.

## CI fix — package ETARGET
Run 47384076532 failed at npm install: no matching version @edomea/tps-theme@0.5.1. CI now consumes the exact master checkout 4515e2b42eb380163d31090d7980fafa5cca4072 via local npm file dependency, without a separate fork or paid service. The temporary package override exists only in CI. Production/deploy workflows still require alignment; no deployment. New check result pending.
