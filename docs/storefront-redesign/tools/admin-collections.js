// Admin collections: adds, orders, edits and deletes a throwaway collection with real clicks, and checks the home page.
// Screenshots go to OUT (default out/col).
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const OUT = process.env.OUT || 'out/col';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
const submit = async (p, locator) => { await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), locator.click()]); await p.waitForTimeout(300); };
const picked = (p) => p.$$eval('#pickedList .ad-product-name', (names) => names.map((name) => name.textContent));
const noSideScroll = (p) => p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);
const row = (p, name) => p.locator('main tbody tr', { has: p.locator('.ad-product-name', { hasText: name }) });

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const name = 'Check ' + Date.now();
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1505, height: 941 } })).newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(p.url().replace(B, '') + ' : ' + e.message));

  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');

  await p.goto(B + '/product-lists', { waitUntil: 'load' });
  ok('old address opens Collections', p.url().endsWith('/collections'));
  ok('menu says Collections', (await p.locator('.menu-item.active').innerText()).includes('Collections'));
  await p.screenshot({ path: `${OUT}/list.png`, fullPage: true });

  // Add with the keyboard: type, arrow, Enter adds without sending the form
  await p.click('.ad-page-actions a');
  await p.waitForLoadState('load');
  await p.fill('#collectionName', name);
  await p.click('#pickerSearch');
  await p.keyboard.type('cinnamon');
  ok('results show', await p.locator('#pickerResults').isVisible() && await p.locator('#pickerResults [role=option]').count() > 0);
  await p.keyboard.press('Enter');
  ok('Enter adds and stays on the page', p.url().endsWith('/create') && (await picked(p)).length === 1);
  await p.keyboard.type('pepper');
  await p.keyboard.press('ArrowDown');
  await p.keyboard.press('Enter');
  await p.keyboard.type('cardamom');
  await p.locator('#pickerResults [role=option]:not([aria-disabled=true])').first().click();
  const three = await picked(p);
  ok('three products added', three.length === 3, three.join(' | '));
  await p.click('#pickerSearch');
  await p.keyboard.type(three[0].slice(0, 12));
  ok('an added product is marked Added', (await p.locator('#pickerResults [aria-disabled=true]').count()) >= 1);
  await p.keyboard.press('Escape');
  await p.screenshot({ path: `${OUT}/add.png`, fullPage: true });
  await p.locator('#pickedList li').nth(2).locator('[data-dir=up]').click();
  const reordered = await picked(p);
  ok('move up reorders', reordered.join() === [three[0], three[2], three[1]].join());
  ok('focus stays on the move button', await p.evaluate(() => document.activeElement.dataset.dir === 'up'));
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));
  ok('saved, last in the list', p.url().endsWith('/collections') && (await p.locator('main tbody tr').last().innerText()).includes(name));

  // Move it to the top, so it shows on the home page
  for (let i = 0; i < 10; i++) {
    const up = row(p, name).locator('button[aria-label$=" up"]');
    if (await up.isDisabled()) break;
    await submit(p, up);
  }
  ok('moved to the top', (await p.locator('main tbody tr').first().innerText()).includes(name));
  ok('focus kept after a move', await p.evaluate(() => /up|down$/.test(document.activeElement.getAttribute('aria-label') || '')));
  ok('marked On home page', /on home page/i.test(await row(p, name).innerText()));
  await p.screenshot({ path: `${OUT}/list-after.png`, fullPage: true });

  await p.goto(B + '/', { waitUntil: 'load' });
  const section = p.locator('.sf-section', { has: p.locator('.sf-section-title', { hasText: name }) });
  ok('home page shows it', await section.count() === 1);
  const homeNames = await section.locator('.sf-product-grid > *').evaluateAll((cards) => cards.map((card) => card.innerText));
  ok('home page keeps the order', reordered.every((product, i) => (homeNames[i] || '').includes(product)), homeNames.length + ' cards');

  // Edit: remove one, and check the narrow screens
  await p.goto(B + '/collections', { waitUntil: 'load' });
  await row(p, name).locator('a[aria-label^=Edit]').click();
  await p.waitForLoadState('load');
  ok('edit lists the products in order', (await picked(p)).join() === reordered.join());
  await p.locator('#pickedList li').first().locator('.btn-danger').click();
  ok('remove works', (await picked(p)).length === 2);
  ok('unsaved bar shows', await p.locator('.ad-unsaved').isVisible());
  await p.screenshot({ path: `${OUT}/edit.png`, fullPage: true });
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));

  for (const width of [390, 768]) {
    await p.setViewportSize({ width, height: 900 });
    await p.goto(B + '/collections', { waitUntil: 'load' });
    ok(`list at ${width} has no side scroll`, await noSideScroll(p));
    await p.screenshot({ path: `${OUT}/list-${width}.png`, fullPage: true });
    await row(p, name).locator('a.ad-product-name').click();
    await p.waitForLoadState('load');
    await p.click('#pickerSearch');
    await p.keyboard.type('a');
    ok(`edit at ${width} has no side scroll`, await noSideScroll(p));
    await p.screenshot({ path: `${OUT}/edit-${width}.png`, fullPage: true });
  }
  await p.setViewportSize({ width: 1505, height: 941 });

  // Delete
  await p.goto(B + '/collections', { waitUntil: 'load' });
  await row(p, name).locator('button[aria-label^=Delete]').click();
  await p.waitForTimeout(400);
  ok('delete box says products stay', /stay in the store/.test(await p.locator('#deleteCollectionText').innerText()));
  await submit(p, p.locator('#deleteCollectionForm button[type=submit]'));
  ok('deleted', await row(p, name).count() === 0);

  ok('no script errors', errors.length === 0, errors.join(' | '));
  await br.close();
  console.log(`${results.filter(Boolean).length}/${results.length} passed`);
})();
