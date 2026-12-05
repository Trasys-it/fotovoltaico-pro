import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base = process.env.TPS_GEO_TEST_URL || 'http://127.0.0.1:8765';
const browser = await chromium.launch();
try {
  const page = await browser.newPage();
  let requests = 0;
  await page.route('https://maps.googleapis.com/**', async route => {
    requests += 1;
    await route.fulfill({ contentType: 'application/javascript', body: `
      const callbacks = {};
      let point = 0;
      const vertices = [{lat:45,lng:9},{lat:45,lng:9.001},{lat:45.001,lng:9}];
      class MapMock {
        addListener(name, callback) { callbacks[name] = callback; }
        setCenter() {}
        setZoom() {}
        getCenter() { return {toJSON: () => vertices[point++]}; }
      }
      class PolygonMock {
        constructor() { this.points = []; }
        setEditable() {}
        setMap() {}
        setPath(points) { this.points = points; }
        getPath() {
          return {
            getLength: () => this.points.length,
            getArray: () => this.points,
            push: point => this.points.push(point),
            pop: () => this.points.pop()
          };
        }
      }
      class PlacesMock extends HTMLElement {}
      customElements.define('gmp-places-mock', PlacesMock);
      window.google = {maps: {importLibrary: async name => ({
        maps: {Map: MapMock, Polygon: PolygonMock},
        places: {PlaceAutocompleteElement: PlacesMock},
        geometry: {spherical: {computeArea: () => 120}}
      })[name]}};
      window.tpsGeoMapsReady();
    ` });
  });
  await page.route(base + '/configuratore/', async route => {
    const response = await route.fetch();
    const html = (await response.text())
      .replace(/data-tps-geo(?: data-key="[^"]*")?/, 'data-tps-geo data-key="fixture"')
      .replace(/data-geo-start(?: disabled(?:="")?)?/, 'data-geo-start');
    await route.fulfill({ response, body: html });
  });
  await page.goto(base + '/configuratore/');
  for (const [name, value] of Object.entries({
    f1: 65000, f2: 35000, f3: 20000, billF1: 5000, billF2: 3000, billF3: 2000, billTotal: 3050,
  })) await page.locator(`[name=${name}]`).fill(String(value));
  await page.locator('#public-next').click();
  assert.equal(requests, 0);
  await page.locator('[data-geo-start]').click();
  await page.locator('gmp-places-mock').evaluate(element => {
    const event = new Event('gmp-select');
    event.placePrediction = { toPlace: () => ({ fetchFields: async () => {}, location: { lat: 45, lng: 9 } }) };
    element.dispatchEvent(event);
  });
  await page.locator('[data-geo-draw]').click();
  for (let i = 0; i < 3; i++) await page.locator('[data-geo-center]').click();
  await page.locator('[data-geo-confirm]').click();
  await page.locator('[data-geo-percent]').fill('75');
  await page.locator('[data-geo-apply]').click();
  assert.equal(await page.locator('[name=area]').inputValue(), '90');
  assert.equal(requests, 1);
  console.log('TPS Geo browser flow passed with one simulated Google request');
} finally {
  await browser.close();
}
