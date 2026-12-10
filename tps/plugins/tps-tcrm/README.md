# TPS Trasys CRM

Plugin TPS Runtime API 1. Gestisce richieste, acquisizione manuale, import campagne, assegnazioni e storico. Le fonti supportate per i lead manuali sono Web, Facebook, Instagram, Cold Call e Agente. Operatore e agente sono identificati da ID Core. I referenti aziendali sono dati del lead, cifrati con la chiave del modulo Lead Capture.

Il plugin usa il servizio `tps-tcrm.workspace` dal gateway protetto TPS. Richiede il gateway Fotovoltaico Pro e il contratto Lead Capture `leadAccept/leadDecode` per l'archivio condiviso. Un progetto destinatario deve fornire un adattatore equivalente e i permessi CRM; il pacchetto da solo non registra URL pubblici. I ruoli sono nel Core host. Migrazione 1 crea le tabelle `twc_p_tps_tcrm_assignment` e `twc_p_tps_tcrm_history` e copia i dati dalle tabelle precedenti, se presenti.

Per la transizione LIVE, installare i manifest e il gateway verificati e attivare i plugin dalla Dashboard Tecnica con il flusso TPS. Fermare le scritture sul vecchio gateway prima di migrare, per evitare aggiornamenti divergenti. Verificare conteggi e apertura di un lead storico prima di riaprire l'operatività. Conservare le tabelle sorgenti per il recupero. Non ripristinare il vecchio gateway dopo nuove scritture senza riconciliare assegnazioni e storico.

## Pipeline commerciale 0.2.0

Migrazione 2 crea le tabelle TPS per soglie, trattative e registro export. I lead esistenti conservano stato e dati. Ove possibile l'anzianità usa le transizioni registrate nello storico, altrimenti usa la data di acquisizione. Il cambio di fase azzera il contatore; modificare valore o note non lo azzera.

Le soglie iniziali per Nuovo, Qualificato, Contattato e Appuntamento sono rispettivamente 3, 7, 7 e 14 giorni. Le probabilità iniziali sono 10%, 30%, 50% e 70%. L'AO può modificare i valori. Le fasi chiuse usano 100% vinto e 0% perso e sono escluse dagli avvisi. La previsione è valore stimato per probabilità, in EUR. La vista Kanban mostra la previsione per i lead della pagina. L'avviso compare nella coda del commerciale assegnato quando la soglia è raggiunta.

Il trascinamento passa dalla stessa azione protetta della selezione di stato, disponibile anche da tastiera e touch. Il passaggio ad Appuntamento richiede data e ora. L'import contatti CSV accetta Cold Call e Fiera. Gli identificativi devono essere stabili e univoci per fonte anche tra file diversi. Ricaricare lo stesso file non duplica i lead. L'export comprende al massimo gli ultimi 1.000 lead ed è limitato all'AO, con codice Authenticator fresco, registro, protezione delle celle di testo e nessuna scrittura dei recapiti nei log.

## Catalogo e preventivi

Il secondo blocco usa una lettura catalogo TPS autorizzata per progetto. In Fotovoltaico Pro il catalogo FCC presente gestisce listini finanziari; per usare articoli uPakk ed Edomea occorre esporre una fonte di prodotti distinta per impianto e permessi.

Il contratto previsto legge identificativo stabile del prodotto, progetto, codice, descrizione, prezzo e valuta. Il preventivo salva una fotografia delle righe, quantità, prezzo unitario, aliquote e totali. Le revisioni mantengono il riferimento al lead e la versione. Il PDF è generato server-side dal documento salvato e scaricabile con gli stessi permessi del lead. Il catalogo è consultato in sola lettura. Non sono ancora presenti il connettore dei prodotti, la gestione dei preventivi o il PDF.
