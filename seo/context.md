# Fotovoltaico Pro

- Sito e pubblico: imprese italiane che valutano un impianto e il risparmio. [Homepage](https://fotovoltaicopro.it/)
- Prodotto pubblico: simulazione gratuita nel browser, con consumi annui F1/F2/F3, bolletta di riferimento, superficie e giorni di attività. Confronta risparmio e autoconsumo con e senza batteria e mostra separatamente eventuali ricavi da immissione. Sensibilità indicativa ±15%. Investimento, manutenzione, fiscalità e condizioni commerciali esclusi. [Simulatore](https://fotovoltaicopro.it/configuratore/)
- Conversione: risultati mostrati dopo una simulazione valida. Visite, clic e richieste di consulenza sono azioni distinte. Volume conversioni non misurabile con le fonti di questo run. [Sorgente del simulatore](https://github.com/Trasys-it/fotovoltaico-pro/blob/4cf26239b714a504fc7721bce7039b7e07d9e690/src/pages/configuratore/index.astro)
- Sorgenti: Astro statico. Su main b31a6b1 risultano homepage, robots e sitemap. Il ramo di rilascio feature/fvp-twc-cutover (4cf2623) contiene il simulatore, i post Markdown, il layout TPS e la sitemap corrispondente al live. Verificare sempre base PR e workflow prima di modificare il sito.
- Pubblicazione: PR per revisione. Area riservata fuori perimetro.
- Setup e ricostruzione mappa: 2026-12-09. Base di confronto per il prossimo Daily: questo audit, main b31a6b1 e ramo di rilascio 4cf2623. Primo Weekly dal 2026-12-16, primo Monthly dal 2027-01-08.
