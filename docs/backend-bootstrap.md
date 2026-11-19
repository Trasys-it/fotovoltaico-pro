# Backend bootstrap: prerequisiti privati
Confermato dal titolare: endpoint staging risponde FVP backend runtime ready. PHP 8.4+, PDO MySQL, sodium, OpenSSL, Argon2id, mbstring disponibili. Non ancora verificati connessione database, permessi directory privata e cron.
La schermata /backend/ è volutamente bloccata e non accetta POST. Non è un installer operativo.
Per attivare il setup occorrerà predisporre una directory privata fuori da entrambe le document root, configurare credenziali del database staging e una chiave di cifratura casuale in modo sicuro, non in GitHub. L'account FTPS staging è confinato nella document root; per questo passo occorrerà usare cPanel File Manager o un canale amministrativo autorizzato. Il token bootstrap sarà monouso e con scadenza; al momento non è generato.
Non riutilizzare credenziali staging in produzione. Nessuna modifica alla produzione.
