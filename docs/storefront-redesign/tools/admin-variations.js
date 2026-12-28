// Admin variations: adds, reorders, edits and deletes a throwaway variation with real clicks. Screenshots in out/var.
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
const submit = async (p, locator) => { await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), locator.click()]); await p.waitForTimeout(250); };
const names = (p) => p.$$eval('#optionList [data-field=name]', (inputs) => inputs.map((input) => input.value));
const noSideScroll = (p) => p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);

(async () => {
  fs.mkdirSync('out/var', { recursive: true });
  const name = 'Check ' + Date.now();
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1505, height: 941 } })).newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(p.url().replace(B, '') + ' : ' + e.message));
  p.on('dialog', (d) => d.accept());

  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');

  await p.goto(B + '/variations', { waitUntil: 'load' });
  await p.screenshot({ path: 'out/var/list.png', fullPage: true });
  ok('list shows Size with its options', await p.locator('tr', { hasText: 'Size' }).locator('.ad-option-pills li').count() >= 3);

  // Add: Enter adds a row, blank rows are ignored, moving changes the order
  await p.click('.ad-page-actions a');
  await p.waitForLoadState('load');
  ok('name has focus', await p.evaluate(() => document.activeElement.id === 'variationName'));
  await p.fill('#variationName', name);
  await p.locator('#optionList [data-field=name]').first().fill('Small');
  await p.keyboard.press('Enter');
  await p.keyboard.type('Large');
  await p.keyboard.press('Enter');
  await p.keyboard.type('Medium');
  await p.click('#addOption');
  ok('Enter adds rows', (await names(p)).join() === 'Small,Large,Medium,', (await names(p)).join());
  await p.locator('#optionList li').nth(2).locator('[data-move="-1"]').click();
  ok('move up reorders', (await names(p)).slice(0, 3).join() === 'Small,Medium,Large');
  ok('unsaved bar shows', await p.locator('.ad-unsaved').isVisible());
  await p.locator('.ad-variant-chip', { hasText: 'Cinnamon' }).click();
  await p.screenshot({ path: 'out/var/add.png', fullPage: true });
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));
  ok('saved and back on the list', p.url().endsWith('/variations') && await p.locator('tr', { hasText: name }).count() === 1);
  ok('list keeps the order', (await p.locator('tr', { hasText: name }).locator('.ad-option-pills li').allInnerTexts()).join() === 'Small,Medium,Large');

  // Edit: duplicate names come back with a message and keep what was typed
  await p.locator('tr', { hasText: name }).locator('a[aria-label^=Edit]').click();
  await p.waitForLoadState('load');
  await p.locator('#optionList [data-field=name]').nth(2).fill('small');
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));
  ok('duplicate is refused and rows kept', /listed twice/.test(await p.locator('#optionsError').innerText()) && (await names(p)).join() === 'Small,Medium,small');
  await p.locator('#optionList [data-field=name]').nth(2).fill('Large');
  await p.locator('#optionList li').nth(1).locator('[data-remove]').click();
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));
  ok('remove saved', (await p.locator('tr', { hasText: name }).locator('.ad-option-pills li').allInnerTexts()).join() === 'Small,Large');

  // An option in use cannot be removed
  await p.goto(B + '/variations', { waitUntil: 'load' });
  await p.locator('tr', { has: p.locator('a.ad-product-name', { hasText: 'Size / Weight' }) }).locator('a.ad-product-name').click();
  await p.waitForLoadState('load');
  const used = await p.$$eval('#optionList li', (rows) => rows.filter((row) => Number(row.dataset.products) > 0).map((row) => row.querySelector('[data-remove]').disabled));
  ok('options in use cannot be removed', used.length > 0 && used.every(Boolean), JSON.stringify(used));
  ok('used categories are locked', await p.locator('.ad-variant-chip.is-locked').count() > 0);
  await p.screenshot({ path: 'out/var/edit-size.png', fullPage: true });

  for (const width of [390, 768]) {
    await p.setViewportSize({ width, height: 900 });
    await p.reload({ waitUntil: 'load' });
    ok(`edit at ${width} has no side scroll`, await noSideScroll(p));
    await p.screenshot({ path: `out/var/edit-${width}.png`, fullPage: true });
    await p.goto(B + '/variations', { waitUntil: 'load' });
    ok(`list at ${width} has no side scroll`, await noSideScroll(p));
    await p.screenshot({ path: `out/var/list-${width}.png`, fullPage: true });
    await p.goBack({ waitUntil: 'load' });
  }
  await p.setViewportSize({ width: 1505, height: 941 });

  // Delete: Size is in use, the throwaway is not
  await p.goto(B + '/variations', { waitUntil: 'load' });
  await p.locator('tr', { has: p.locator('a.ad-product-name', { hasText: 'Size / Weight' }) }).locator('button[aria-label^=Delete]').click();
  await p.waitForTimeout(400);
  ok('in-use delete is blocked in the box', await p.locator('#deleteVariationSubmit').isHidden() && /cannot be deleted/.test(await p.locator('#deleteVariationTitle').innerText()));
  await p.screenshot({ path: 'out/var/delete-blocked.png' });
  await p.keyboard.press('Escape');
  await p.waitForTimeout(400);
  await p.locator('tr', { hasText: name }).locator('button[aria-label^=Delete]').click();
  await p.waitForTimeout(400);
  await submit(p, p.locator('#deleteVariationSubmit'));
  ok('throwaway deleted', await p.locator('tr', { hasText: name }).count() === 0);

  ok('no script errors', errors.length === 0, errors.join(' | '));
  await br.close();
  console.log(`${results.filter(Boolean).length}/${results.length} passed`);
})();
