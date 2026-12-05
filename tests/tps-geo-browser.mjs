import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base = process.env.TPS_GEO_TEST_URL || 'http://127.0.0.1:8765';
const browser = await chromium.launch();
try {
  const page = await browser.newPage({ viewport: { width: 900, height: 900 } });
  let addressRequests = 0;
  let imageryRequests = 0;
  await page.route('https://photon.komoot.io/**', async route => {
    addressRequests += 1;
    await route.fulfill({ json: { features: [{
      geometry: { coordinates: [11.713, 44.353] },
      properties: { street: 'Piazza Matteotti', housenumber: '1', city: 'Imola' },
    }] } });
  });
  await page.route('https://servizigis.regione.emilia-romagna.it/**', async route => {
    imageryRequests += 1;
    await route.fulfill({
      contentType: 'image/png',
      body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR1sAAAAASUVORK5CYII=', 'base64'),
    });
  });
  await page.goto(base + '/configuratore/');
  for (const [name, value] of Object.entries({
    f1: 65000, f2: 35000, f3: 20000, billF1: 5000, billF2: 3000, billF3: 2000, billTotal: 3050,
  })) await page.locator(`[name=${name}]`).fill(String(value));
  await page.locator('#public-next').click();
  assert.equal(addressRequests + imageryRequests, 0);
  await page.locator('[data-geo-start]').click();
  await page.locator('[data-geo-search]').fill('Piazza Matteotti, Imola');
  await page.getByRole('button', { name: 'Piazza Matteotti 1, Imola' }).click();
  await page.locator('[data-geo-draw]').click();
  const map = page.locator('[data-geo-map]');
  for (const [x, y] of [[85, 100], [150, 100], [150, 180], [85, 180]]) {
    await map.click({ position: { x, y } });
  }
  await page.locator('[data-geo-confirm]').click();
  await page.locator('[data-geo-percent]').fill('75');
  await page.locator('[data-geo-apply]').click();
  assert(Number(await page.locator('[name=area]').inputValue()) > 100);
  assert.equal(addressRequests, 1);
  assert(imageryRequests > 0);
  console.log('TPS Geo pilot browser flow passed');
} finally {
  await browser.close();
}
