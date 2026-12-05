import { validRoof } from './geometry.mjs';

let sdk;
function loadMaps(key, onAuthError) {
  if (sdk) return sdk;
  sdk = new Promise((resolve, reject) => {
    const script = document.createElement('script');
    const fail = () => {
      onAuthError();
      reject(new Error('Google Maps unavailable'));
    };
    const cleanup = () => {
      clearTimeout(timeout);
      delete window.tpsGeoMapsReady;
      script.remove();
    };
    const timeout = setTimeout(() => { cleanup(); fail(); }, 15000);
    window.gm_authFailure = fail;
    window.tpsGeoMapsReady = () => { cleanup(); resolve(window.google.maps); };
    script.onerror = () => { cleanup(); fail(); };
    const params = new URLSearchParams({ key, v: 'quarterly', loading: 'async',
      language: 'it', region: 'IT', callback: 'tpsGeoMapsReady', auth_referrer_policy: 'origin' });
    script.src = 'https://maps.googleapis.com/maps/api/js?' + params;
    document.head.append(script);
  });
  return sdk;
}

function bindRoof(root) {
  const part = name => root.querySelector('[data-geo-' + name + ']');
  const status = text => { part('status').textContent = text; };
  const areaInput = root.closest('form').querySelector('[name="area"]');
  const key = root.dataset.key;
  if (!key || !areaInput) return;

  part('start').addEventListener('click', async () => {
    part('start').disabled = true;
    status('Caricamento della mappa…');
    let failed = false;
    const unavailable = () => {
      failed = true;
      part('tools').hidden = true;
      status('Mappa non disponibile. Verifica la connessione o inserisci la superficie manualmente.');
    };

    try {
      const maps = await loadMaps(key, unavailable);
      const [{ Map, Polygon }, { PlaceAutocompleteElement }, { spherical }] = await Promise.all(
        ['maps', 'places', 'geometry'].map(name => maps.importLibrary(name)));
      if (failed) return;

      const search = new PlaceAutocompleteElement({ includedRegionCodes: ['it'] });
      search.setAttribute('aria-label', 'Via, civico e Comune');
      search.placeholder = 'Via, civico e Comune';
      part('search').append(search);
      part('tools').hidden = false;

      const map = new Map(part('map'), {
        center: { lat: 42, lng: 12.5 }, zoom: 6, mapTypeId: 'satellite',
        streetViewControl: false, mapTypeControl: false, fullscreenControl: false,
        tilt: 0, gestureHandling: 'cooperative', clickableIcons: false,
      });
      const polygonStyle = { map, strokeColor: '#fbe958', strokeWeight: 3, fillColor: '#fbe958', fillOpacity: .3 };
      const draft = new Polygon({ ...polygonStyle, clickable: false });
      const saved = [];
      const format = new Intl.NumberFormat('it-IT', { maximumFractionDigits: 2 });
      let selected = false;
      let drawing = false;
      let lookup = 0;
      const path = () => draft.getPath();
      const useful = () => {
        const gross = saved.reduce((total, entry) => total + entry.area, 0);
        const percent = part('percent');
        return percent.validity.valid && percent.valueAsNumber > 0
          ? Math.floor(gross * percent.valueAsNumber) / 100 : 0;
      };

      function update() {
        const length = path().getLength();
        const gross = saved.reduce((total, entry) => total + entry.area, 0);
        part('map').classList.toggle('drawing', drawing);
        part('draw').disabled = !selected || drawing;
        part('center').disabled = !drawing || length >= 100;
        part('undo').disabled = !drawing || !length;
        part('confirm').disabled = !drawing || length < 3;
        part('clear').disabled = !drawing && !saved.length;
        part('apply').disabled = drawing || useful() < 0.5;
        part('summary').textContent = gross
          ? `Superficie lorda: ${format.format(gross)} m². Superficie utile: ${format.format(useful())} m².`
          : '';
      }

      function finishDraft() {
        drawing = false;
        draft.setEditable(false);
        draft.setPath([]);
      }

      function addVertex(point) {
        if (!drawing || !point || path().getLength() >= 100) return;
        path().push(point);
        update();
      }

      map.addListener('click', event => addVertex(event.latLng));
      part('center').addEventListener('click', () => addVertex(map.getCenter()));
      part('draw').addEventListener('click', () => {
        drawing = true;
        draft.setEditable(true);
        status('Aggiungi i vertici del perimetro del tetto.');
        update();
      });
      part('undo').addEventListener('click', () => { path().pop(); update(); });
      part('clear').addEventListener('click', () => {
        finishDraft();
        for (const entry of saved.splice(0)) entry.overlay.setMap(null);
        status('Disegno cancellato.');
        update();
      });
      part('confirm').addEventListener('click', () => {
        const points = path().getArray().map(point => point.toJSON());
        const area = spherical.computeArea(points);
        if (!Number.isFinite(area) || area < 0.5 || !validRoof(points, saved.map(entry => entry.points))) {
          status('Perimetro non valido. Correggi vertici incrociati, duplicati o sovrapposizioni.');
          return;
        }
        const overlay = new Polygon({ ...polygonStyle, paths: points, clickable: false });
        saved.push({ points, area, overlay });
        finishDraft();
        status('Perimetro confermato. Puoi disegnare un’altra copertura o usare la superficie utile.');
        update();
      });
      part('percent').addEventListener('input', update);
      part('apply').addEventListener('click', () => {
        areaInput.value = String(useful());
        areaInput.dispatchEvent(new Event('input', { bubbles: true }));
        areaInput.dispatchEvent(new Event('change', { bubbles: true }));
        status('Superficie utile inserita nel configuratore.');
        areaInput.focus();
      });

      status('Cerca e seleziona un indirizzo in Italia.');
      search.addEventListener('gmp-error', () =>
        status('Ricerca indirizzo non disponibile. Controlla la rete o inserisci la superficie manualmente.'));
      search.addEventListener('gmp-select', async ({ placePrediction }) => {
        const request = ++lookup;
        try {
          const place = placePrediction.toPlace();
          await place.fetchFields({ fields: ['location'] });
          if (request !== lookup || failed) return;
          if (!place.location) throw new Error('Missing location');
          finishDraft();
          for (const entry of saved.splice(0)) entry.overlay.setMap(null);
          map.setCenter(place.location);
          map.setZoom(20);
          selected = true;
          status('Indirizzo selezionato. Individua il tetto e inizia il perimetro.');
          update();
        } catch {
          if (request === lookup) status('Indirizzo non trovato o quota non disponibile. Puoi inserire la superficie manualmente.');
        }
      });
    } catch {
      unavailable();
    }
  }, { once: true });
}

document.querySelectorAll('[data-tps-geo]').forEach(bindRoof);
