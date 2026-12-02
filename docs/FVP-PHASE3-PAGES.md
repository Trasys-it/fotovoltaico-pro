# Fotovoltaico Pro — Fase 3: TPS Editor Plugin
## Specifica di sviluppo e handover TPS Core

Data: 2 dicembre 2026  
Repository: Trasys-it/fotovoltaico-pro  
Branch: feature/fvp-phase3-pages-editor  
PR: #56 (draft)  
Nome ufficiale: **TPS Editor Plugin**  
Identificativo tecnico proposto: tps-editor (da verificare secondo le convenzioni TPS Core).

## 1. Direttive vincolanti

- **Tutti i plugin devono essere progettati e realizzati per integrarsi nel TPS Core.** La regola vale per TPS Editor Plugin e per tutti i futuri plugin, indipendentemente dal progetto che ne ospita il primo sviluppo.
- Fotovoltaico Pro è il primo contesto applicativo della fase 3, non il proprietario esclusivo del plugin. Separare le componenti generiche dalle configurazioni specifiche del sito.
- TPS Editor Plugin deve integrarsi con Astro per la visualizzazione delle pagine e con il TPS Core per il ciclo di vita, i servizi condivisi e le autorizzazioni.
- L'Editor può creare, modificare e pubblicare direttamente i propri contenuti, senza approvazione preventiva dell'Amministratore Operativo. La precedente regola di approvazione obbligatoria è superata.
- Migrare nel plugin la pagina Configuratore e gli otto approfondimenti «Il fotovoltaico, dalla A alla Z». Le future pagine editoriali devono essere gestite dal plugin.
- FCC resta un modulo applicativo indipendente; il plugin gestisce la pagina introduttiva e il link al simulatore.
- Separare codice e contenuti. La pubblicazione editoriale non deve richiedere commit GitHub manuali.
- Conservare autenticazione, separazione degli ambienti, sicurezza, contenuti esistenti e storico Git. Nessun deploy del codice o costo extra senza autorizzazione.

Il nome TPS Editor Plugin è definitivo; il precedente nome proposto twc-pages è superato.

## 2. Contratto di integrazione comune dei plugin TPS Core

Il seguente contratto è una proposta tecnica da allineare alle specifiche effettive del TPS Core, non una descrizione di API già verificate:
- Manifest con identificativo univoco, versione, compatibilità Core, dipendenze, capacità e permessi richiesti.
- Installazione, attivazione, disattivazione, aggiornamento e disinstallazione governati dal Core; firma e verifica dei pacchetti secondo il sistema ufficiale.
- Registrazione di route, voci di navigazione, componenti UI, servizi ed eventuali eventi attraverso interfacce stabili del Core.
- Riutilizzo di autenticazione, identità, RBAC, sessioni, audit, accesso database, configurazione, backup e gestione ambienti forniti dal Core, ove disponibili. Vietata la duplicazione non necessaria di tali servizi.
- Migrazioni versionate, additive, ripetibili in sicurezza; disinstallazione non distruttiva per default.
- Configurazione per progetto separata dal plugin, nessun dominio o percorso hosting codificato nel nucleo riutilizzabile.
- Adattatori frontend/backend quando richiesti; evitare dipendenza da un singolo sito o provider AI.
- Documentazione, versione, requisiti, test e handover trasferibili a TPS Core.
- Nessun segreto o dato personale reale nel repository o nel bundle frontend.

Prima di definire API definitive, verificare il codice e la documentazione effettivi del TPS Core e il sistema plugin esistente. Non inventare endpoint, hook o manifest già disponibili. Se il Core non espone ancora un servizio necessario, documentare la lacuna e proporre un'estensione condivisa, senza creare un Core parallelo nel progetto.

## 3. Architettura obiettivo

```text
TPS Core
  |-- servizi comuni / identità / RBAC / ciclo di vita plugin
  |
  +-- TPS Editor Plugin
       |-- backend: editor, gestione, anteprima, pubblicazione
       |-- persistenza: contenuti, metadati, revisioni
       |-- integrazione Astro: layout, route, SEO
       |
       +-- configurazione progetto Fotovoltaico Pro
            |-- /configuratore/ --> /fcc/ (app indipendente)
            +-- guide e altre pagine editoriali
```

Astro rimane il renderer pubblico; il backend PHP esistente e MySQL/MariaDB possono essere utilizzati tramite adattatori compatibili con il Core. I contenuti devono essere tipizzati e sanitizzati; nessuna esecuzione di PHP o JavaScript inserito dall'Editor.

### Pubblicazione: scelta tecnica aperta

Fotovoltaico Pro usa Astro 5.16.0 con build statica e backend PHP su hosting cPanel. Un aggiornamento del database non rende automaticamente disponibile una nuova route Astro prerenderizzata.

Verificare due alternative: rendering Astro on demand mediante runtime/adapter supportato, oppure generazione/aggiornamento automatico e controllato delle pagine statiche Astro al momento della pubblicazione. Non dare per disponibile Node SSR o un servizio di build sul server senza verifica. La soluzione deve garantire URL pubbliche, contenuti indicizzabili, ritiro, anteprima privata, noindex in staging e nessun commit manuale per ogni contenuto. Non introdurre spese extra. Pubblicazione dei contenuti non equivale ad autorizzare deploy arbitrari del codice.

Il lettore PHP provvisorio /pagina.php?slug=... non è l'architettura finale. Non sostituire Astro con un secondo frontend PHP né con rendering solo client-side che renda le pagine inaccessibili senza JavaScript.

## 4. Ruoli e permessi

| Operazione | Editor | Amministratore Operativo |
|---|---|---|
| Creare e salvare bozze | Sì | Sì |
| Modificare contenuti propri | Sì | Sì |
| Anteprima privata | Sì | Sì |
| Pubblicare direttamente | Sì, propri | Sì |
| Aggiornare contenuti pubblicati | Sì, propri | Sì |
| Ritirare pubblicazione | Sì, propri (proposta) | Sì |
| Gestire contenuti di altri utenti | Non previsto per ora | Sì |

La limitazione ai propri contenuti e la facoltà di ritiro sono default tecnici proposti; la pubblicazione autonoma è direttiva esplicita. Non cambiare i permessi di Autore o Responsabile editoriale senza decisione dedicata. L'Amministratore Tecnico mantiene competenze tecniche e non acquisisce automaticamente permessi editoriali. Estendere coerentemente la pubblicazione autonoma al futuro modulo Post, distinguendo post e pagine.

Centralizzare i permessi nel RBAC del Core (pages.draft, pages.publish, pages.manage: nomi proposti), con verifica server-side di ruolo e proprietà per ogni operazione, sessione e CSRF. Riutilizzare account Editor censito nel backend: l'utente sta verificando presenza e attivazione; esito non ancora comunicato.

## 5. Funzionalità

MVP proposto:
- elenco contenuti con titolo, slug, stato, autore e ultima modifica;
- nuova pagina, modifica, bozza, anteprima, pubblicazione, ritiro;
- titolo, slug univoco, descrizione breve, contenuto strutturato, titolo/descrizione SEO e immagine ove disponibile;
- editor visuale o a blocchi coerente con UI TPS, con sanitizzazione server-side e componenti Astro condivisi;
- blocchi titolo, paragrafo, elenco, immagine, link e CTA;
- data e utente di creazione, modifica e pubblicazione; preservare attribuzione dell'autore;
- revisioni e ripristino come requisito proposto, con comportamento esplicito per modifiche a pagine pubblicate;
- anteprima privata, URL leggibili e gestione collisioni con route di sistema;
- sitemap, canonical e metadati social per i contenuti pubblicati, rispetto a noindex di staging;
- migrazioni, backup e ripristino senza perdere pagine o account.

Stati minimi: bozza / pubblicata. Nessuna approvazione obbligatoria per l'Editor.

## 6. Migrazione dei contenuti

### Configuratore

Percorso: homepage → /configuratore/ → /fcc/.

Homepage: link Configuratore nel menu, CTA nella hero e sezione promozionale coerente con il design esistente. La pagina introduttiva deve spiegare:
- bolletta e consumi annui F1/F2/F3, modalità rapida e approfondita, quote fisse e potenza;
- Comune, superficie, configurazione dei moduli e producibilità stimata;
- profilo di autoconsumo semplificato, confronto con/senza batteria e prelievi residui;
- costi dell'impianto, manutenzione, acquisto diretto/finanziamento/leasing/noleggio e condizioni da inserire;
- ricavi GSE/CER ipotetici, non garantiti, distinti dal risparmio in bolletta;
- risultati prioritari: **quanto spendi oggi, quanto puoi risparmiare, la rata è sostenibile?**;
- potenza, produzione, superficie, capacità di accumulo, energia immessa, rientro quando calcolabile, riepilogo PDF;
- sensibilità indicativa ±15% su produzione e beneficio economico, non errore massimo garantito né intervallo statistico validato; risultati effettivi anche fuori intervallo;
- limiti dovuti a meteo, ombreggiamenti, profili orari non misurati, tariffe, condizioni finanziarie, connessione e verifica fiscale. Le medie mensili non rappresentano flussi di cassa garantiti.

Esempio illustrativo: 100.000 kWh/anno → 85.000–115.000 kWh; beneficio di 10.000 €/anno → 8.500–11.500 €/anno.

Il codice e il contenuto introduttivo sono stati predisposti sul branch FCC, non sul branch fase 3:
- feature/fcc-commercial-v01, commit 98d71c84c82c143dce01f63334e4874d46448129: modifiche a src/pages/index.astro.
- commit 2990f2c3231e6031944cde4c54aaf4a2a92d52e8: src/pages/configuratore/index.astro.
- FCC 0.3.20: src/pages/fcc/index.astro e src/lib/fcc.mjs, route /fcc/.

Recuperare testi e riferimenti grafici dal branch FCC e importarli nel TPS Editor Plugin; mantenere /configuratore/ come URL canonica. Non effettuare merge indiscriminato dei due branch né alterare il motore FCC. Evitare route duplicate; rimuovere la pagina Astro hardcoded solo quando la nuova route editoriale funziona. Verificare che FCC sia accessibile nell'ambiente previsto prima di attivare i link.

### Otto approfondimenti

Fonte: schede demo in src/pages/index.astro. Scrivere contenuti completi come post/approfondimenti, attribuiti all'Editor censito, con pagine dedicate; non creare account fittizi.

1. Come funziona il fotovoltaico
2. Risparmio e autoconsumo
3. Scegliere l'impianto
4. Ambiente e decarbonizzazione
5. Incentivi e investimenti
6. Aspetti tecnici e realizzazione
7. Carbon footprint ed ESG
8. Analisi economica

Importare senza duplicati, conservare immagini utilizzabili e metadati, distinguere pagine istituzionali da post, mantenere la UI pubblica coerente. Attivare link delle schede solo dopo pubblicazione e verifica delle destinazioni. Verificare fonti e attualità per contenuti normativi e incentivi prima della pubblicazione.

## 7. Stato verificato del repository

Prima di questo aggiornamento documentale, il branch fase 3 è avanti di 9 commit rispetto a main (base 19ac78d78966d6912c578b6c53a80bb0a2890232); PR #56 in bozza.

File presenti:
- backend/pages-core.php: prototipo tabella fvp_pages, CRUD parziale, controlli proprietà, salvataggio, pubblicazione e ritiro.
- backend/index.php: caricamento del modulo e creazione schema.
- backend/operational-auth.php: dispatch delle azioni editoriali e accesso alla sezione.
- backend/operational-view.php: elenco, modulo testo semplice e anteprima.
- backend/rbac-core.php: permesso pages.draft iniziale.
- public/pagina.php: lettore pubblico PHP provvisorio limitato allo staging.
- docs/FVP-PHASE3-PAGES.md: questo documento.

**Disallineamento importante:** la verifica diretta del codice mostra ancora il precedente vincolo di pubblicazione riservata all'Amministratore Operativo. L'aggiornamento annunciato in chat non risulta committato. Correggerlo durante l'integrazione del plugin. Il prototipo non è ancora un plugin TPS Core, non usa un renderer Astro editoriale e non dispone di editor visuale o media integrati. Non considerarlo pronto per rilascio.

## 8. Piano di sviluppo e criteri di accettazione

1. Verificare repository e contratti effettivi TPS Core; definire manifest, servizi e compatibilità hosting.
2. Estrarre il prototipo in TPS Editor Plugin, separando configurazione Fotovoltaico Pro e adattatori; preservare dati esistenti.
3. Correggere RBAC e flusso di pubblicazione autonoma; verificare account Editor reale.
4. Implementare editor, anteprima, persistenza, integrazione Astro e pubblicazione automatica controllata dei contenuti.
5. Migrare Configuratore e approfondimenti, mantenendo URL, stile, attribuzione e link FCC.
6. Verificare lint PHP e build Astro, autorizzazioni, proprietà, CSRF, XSS, slug riservati, collisioni, bozze non pubbliche, sessioni scadute e pubblicazione/ritiro. Verificare anche HTML renderizzato, SEO, mobile, navigazione e assenza di 404.
7. Testare ciclo installazione/aggiornamento/disattivazione del plugin, backup e ripristino, isolamento ambienti e riuso in un secondo progetto TPS.
8. Richiedere autorizzazione al rilascio secondo il processo TPS; mantenere la PR in bozza fino a verifica.

Nessun test runtime o deploy è stato eseguito per la fase 3. Questo aggiornamento riguarda la documentazione, non l'implementazione del nuovo plugin né la modifica del TPS Core. Budget aggiuntivo predefinito zero.
