// Admin products: adds, edits, hides and deletes a throwaway product with real clicks, and checks the
// store as a guest while a category is hidden, then shows it again. Screenshots in out/prod.
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
const login = async p => {
  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');
};
const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', 'base64');
const submit = async (p, locator) => { await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), locator.click()]); await p.waitForTimeout(250); };
const save = p => submit(p, p.locator('.ad-form-actions button[type=submit]'));
const row = (p, name) => p.locator('main table tbody tr', { has: p.locator('.ad-product-name', { hasText: name }) });

(async () => {
  fs.mkdirSync('out/prod', { recursive: true });
  for (const n of ['a', 'b', 'c']) fs.writeFileSync(`out/prod/${n}.png`, png);
  fs.writeFileSync('out/prod/big.png', Buffer.concat([png, Buffer.alloc(6500000)]));
  const name = 'Check ' + Date.now();

  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1505, height: 941 } })).newPage();
  const errors = [];
  p.on('pageerror', e => errors.push(p.url().replace(B, '') + ' : ' + String(e.message).slice(0, 110)));
  p.on('console', m => { if (m.type() === 'error' && !/CONNECTION_REFUSED|404|403/.test(m.text())) errors.push('console ' + p.url().replace(B, '') + ' : ' + m.text().slice(0, 90)); });
  await login(p);

  // List: filters start empty
  await p.goto(B + '/products', { waitUntil: 'load' });
  await p.waitForTimeout(250);
  await p.screenshot({ path: 'out/prod/list.png' });
  const start = await p.evaluate(() => ({ status: document.getElementById('productStatus').value, stock: document.getElementById('productStock').value, sub: document.querySelector('.ad-page-sub').textContent.trim() }));
  ok('filters start empty', start.status === '' && start.stock === '', JSON.stringify(start));

  // Add: a mistake keeps what was typed
  await p.click('.ad-page-actions a');
  await p.waitForLoadState('load');
  ok('name has focus', await p.evaluate(() => document.activeElement.id === 'productName'));
  ok('AI controls hidden when the service is off', !(await p.locator('#aiGenerate').isVisible()));
  await p.fill('#productName', name);
  await p.fill('#productDescription', 'Keep this text');
  await p.fill('#productPrice', '100');
  await p.fill('#productSale', '75');
  ok('sale shows the saving', /25% off/.test(await p.locator('#productSaleHelp').innerText()));
  await p.fill('#productSale', '150');
  ok('too high a sale price is flagged at once', /must be lower/.test(await p.locator('#productSaleHelp').innerText()));
  await p.screenshot({ path: 'out/prod/add.png', fullPage: true });
  await save(p);
  const bad = await p.evaluate(() => ({ sale: document.getElementById('productSaleError')?.textContent.trim(), category: document.getElementById('productCategoryError')?.textContent.trim(), stock: document.getElementById('productQuantityError')?.textContent.trim(), kept: document.getElementById('productDescription').value, keptName: document.getElementById('productName').value }));
  ok('mistakes show messages and keep the text', !!bad.sale && !!bad.category && !!bad.stock && bad.kept === 'Keep this text' && bad.keptName === name, JSON.stringify(bad));
  await p.screenshot({ path: 'out/prod/add-errors.png', fullPage: true });

  // Photos: limits and previews
  await p.setInputFiles('#productImage', 'out/prod/big.png');
  ok('too large a main photo refused at once', await p.locator('#productImageTooLarge').isVisible());
  await p.setInputFiles('#productImage', 'out/prod/a.png');
  ok('main photo preview', await p.locator('#productImageImage').isVisible());
  await p.setInputFiles('#productPhotos', ['out/prod/big.png', 'out/prod/b.png']);
  ok('too large an extra photo refused at once', await p.locator('#productPhotosProblem').isVisible());
  await p.setInputFiles('#productPhotos', ['out/prod/b.png', 'out/prod/c.png']);
  ok('extra photo previews', await p.locator('#newPhotos img').count() === 2 && !(await p.locator('#productPhotosProblem').isVisible()));

  // Fill in the rest, including related products through the search box
  await p.fill('#productSale', '75');
  await p.selectOption('#productCategoryField', { label: 'Ceylon Tea' });
  await p.fill('#productQuantity', '20');
  for (const search of ['Cinnamon Grade 1', 'Cardamom Grade 1']) {
    await p.locator('.select2-container .select2-search__field').click();
    await p.keyboard.type(search);
    await p.waitForTimeout(150);
    await p.keyboard.press('Enter');
  }
  ok('related products chosen', await p.locator('.select2-selection__choice').count() === 2);
  await save(p);
  ok('saved and back on the list', new URL(p.url()).pathname === '/products' && await p.locator('.ad-toast.is-ok').isVisible(), (await p.locator('.ad-toast').innerText()).trim());
  await p.screenshot({ path: 'out/prod/saved.png' });
  const r = row(p, name);
  ok('list shows the sale and old price', /75\.00/.test(await r.innerText()) && await r.locator('.ad-was').count() === 1);
  const id = (await r.locator('.ad-product-name').getAttribute('href')).split('/').pop();

  // The product on the store
  const guest = await (await br.newContext({ viewport: { width: 1280, height: 800 } })).newPage();
  ok('guest can open it', (await guest.goto(`${B}/product/${id}`, { waitUntil: 'load' })).status() === 200);
  ok('related products show on the store', /Cinnamon Grade 1/.test(await guest.locator('main, body').first().innerText()));

  // Stock in the list: changing the box saves it
  await r.locator('input[name=available_qty]').fill('3');
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), r.locator('input[name=available_qty]').press('Tab')]);
  await p.waitForTimeout(250);
  ok('stock box saves when changed', await row(p, name).locator('input[name=available_qty]').inputValue() === '3' && await row(p, name).locator('.badge.bg-warning').count() === 1, (await p.locator('.ad-toast').innerText()).trim());
  await row(p, name).locator('input[name=available_qty]').fill('0');
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), row(p, name).locator('input[name=available_qty]').press('Enter')]);
  await p.waitForTimeout(250);
  ok('stock of 0 shows as out', await row(p, name).locator('.badge.bg-danger').count() === 1);
  await guest.goto(`${B}/product/${id}`, { waitUntil: 'load' });
  ok('the store shows it out of stock', /out of stock/i.test(await guest.locator('body').innerText()));
  await row(p, name).locator('input[name=available_qty]').fill('20');
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), row(p, name).locator('input[name=available_qty]').press('Enter')]);
  await p.waitForTimeout(250);

  // Filters and sorting
  await p.fill('#productSearch', name);
  await p.selectOption('#productStatus', 'active');
  await submit(p, p.locator('.ad-toolbar button[type=submit]'));
  ok('search and status find it, and the filter stays', await p.locator('main table tbody tr').count() === 1 && await p.inputValue('#productStatus') === 'active');
  await p.selectOption('#productStatus', 'hidden');
  await submit(p, p.locator('.ad-toolbar button[type=submit]'));
  ok('no results message', /No products match/.test(await p.locator('main').innerText()));
  await submit(p, p.locator('.ad-empty a'));
  await p.goto(B + '/products?sort=stock_low', { waitUntil: 'load' });
  const stocks = await p.locator('main table tbody input[name=available_qty]').evaluateAll(i => i.map(x => +x.value));
  ok('stock sorts as numbers', stocks.every((v, i) => !i || stocks[i - 1] <= v), stocks.slice(0, 8).join(','));
  await p.goto(`${B}/products?search=${encodeURIComponent(name)}`, { waitUntil: 'load' });

  // Edit: photos, related, and who added it
  await submit(p, row(p, name).locator('a.btn-primary'));
  await p.waitForTimeout(250);
  ok('edit shows the current photos', await p.locator('.ad-photo').count() === 2 && await p.locator('#productImageImage').evaluate(i => i.complete && i.naturalWidth > 0));
  await p.screenshot({ path: 'out/prod/edit.png', fullPage: true });
  ok('related products are still chosen', await p.locator('.select2-selection__choice').count() === 2);
  await p.locator('.select2-selection__choice__remove').first().click();
  await p.keyboard.press('Escape');
  await p.locator('.ad-photo input').first().check();
  ok('marking a photo shows it', await p.locator('.ad-photo').first().evaluate(l => getComputedStyle(l.querySelector('img')).opacity !== '1'));
  await p.check('#productImageRemove');
  await save(p);
  await submit(p, row(p, name).locator('a.btn-primary'));
  ok('one related product really came off', await p.locator('.select2-selection__choice').count() === 1);
  ok('one photo and the main photo really came off', await p.locator('.ad-photo').count() === 1 && await p.locator('#productImageImage').isHidden());
  await p.goto(`${B}/products?search=${encodeURIComponent(name)}`, { waitUntil: 'load' });

  // Hiding the product: customers lose it, staff get a preview
  await submit(p, row(p, name).locator('.ad-switch'));
  ok('switch hides it', await row(p, name).locator('.ad-switch').getAttribute('aria-checked') === 'false');
  ok('guest gets 404', (await guest.goto(`${B}/product/${id}`)).status() === 404);
  const staff = await p.context().newPage();
  await staff.goto(`${B}/product/${id}`, { waitUntil: 'load' });
  ok('staff can preview, with a note', await staff.locator('.sf-staff-note').isVisible());
  await staff.screenshot({ path: 'out/prod/staff-preview.png' });
  await staff.close();
  await submit(p, row(p, name).locator('.ad-switch'));
  ok('guest can open it again', (await guest.goto(`${B}/product/${id}`)).status() === 200);

  // Hiding its category: the product leaves the whole store, then comes back
  const shows = async () => {
    await guest.goto(`${B}/search?q=${encodeURIComponent(name)}`, { waitUntil: 'load' });
    // A link, not the text: the page repeats the words searched for.
    const inSearch = await guest.locator(`main a[href$="/product/${id}"], .sf-product-card a[href$="/product/${id}"]`).count() > 0;
    const suggest = await (await guest.request.get(`${B}/search/suggestions?q=${encodeURIComponent(name)}`)).text();
    const page = (await guest.request.get(`${B}/product/${id}`)).status();
    await guest.goto(B + '/', { waitUntil: 'load' });
    return { inSearch, inSuggestions: suggest.includes(name), page, inMenu: (await guest.locator('.sf-browse-menu').innerHTML()).includes('Ceylon Tea') };
  };
  const before = await shows();
  ok('before hiding: everywhere on the store', before.inSearch && before.inSuggestions && before.page === 200 && before.inMenu, JSON.stringify(before));
  const admin = await p.context().newPage();
  await admin.goto(B + '/categories', { waitUntil: 'load' });
  await submit(admin, row(admin, 'Ceylon Tea').locator('.ad-switch'));
  try {
    const during = await shows();
    ok('category hidden: gone from search, suggestions, page and menu', !during.inSearch && !during.inSuggestions && during.page === 404 && !during.inMenu, JSON.stringify(during));
    await p.goto(`${B}/products?search=${encodeURIComponent(name)}`, { waitUntil: 'load' });
    ok('the product list explains why', await row(p, name).locator('.badge', { hasText: 'Category hidden' }).count() === 1);
    await p.screenshot({ path: 'out/prod/category-hidden.png' });
  } finally {
    await submit(admin, row(admin, 'Ceylon Tea').locator('.ad-switch'));
    await admin.close();
  }
  const after = await shows();
  ok('category shown again: everything is back', after.inSearch && after.inSuggestions && after.page === 200 && after.inMenu, JSON.stringify(after));

  // Delete: refused for an ordered product, works for a new one
  await p.goto(`${B}/products?search=${encodeURIComponent('Cardamom Grade 1')}`, { waitUntil: 'load' });
  await row(p, 'Cardamom Grade 1').locator('button.btn-danger').click();
  await p.waitForTimeout(450);
  ok('a product on past orders cannot be deleted', !(await p.locator('#deleteProductSubmit').isVisible()) && /cannot be deleted/.test(await p.locator('#deleteProductTitle').innerText()), await p.locator('#deleteProductText').innerText());
  await p.screenshot({ path: 'out/prod/delete-blocked.png' });
  await p.locator('#deleteProduct .modal-footer [data-bs-dismiss=modal]').click();
  await p.waitForTimeout(450);
  await p.goto(`${B}/products?search=${encodeURIComponent(name)}`, { waitUntil: 'load' });
  await row(p, name).locator('button.btn-danger').click();
  await p.waitForTimeout(450);
  await submit(p, p.locator('#deleteProductSubmit'));
  ok('new product deleted with a message', await p.locator('.ad-toast.is-ok').isVisible() && await row(p, name).count() === 0, (await p.locator('.ad-toast').innerText()).trim());

  // AI with a stand-in service, including a reply that tries to run a script
  const ai = await (await br.newContext({ viewport: { width: 1505, height: 941 } })).newPage();
  await login(ai);
  const attack = '<img src=x onerror="window.__hacked=1">';
  await ai.route('http://localhost:8080/**', route => {
    const json = body => route.fulfill({ status: 200, contentType: 'application/json', headers: { 'Access-Control-Allow-Origin': '*', 'Access-Control-Allow-Headers': '*' }, body: JSON.stringify(body) });
    if (route.request().method() === 'OPTIONS') return json({});
    const u = route.request().url();
    if (u.endsWith('/health')) return json({ status: 'ok' });
    if (u.endsWith('/analyze-product')) return json({ name: 'Suggested ' + attack, price: 12.5, discount_price: 10, category_id: 1, available_qty: 40, description: 'Text ' + attack });
    return json({ description: 'Written by AI' });
  });
  await ai.goto(B + '/products/create', { waitUntil: 'load' });
  await ai.waitForTimeout(300);
  ok('AI controls appear when the service answers', await ai.locator('#aiGenerate').isVisible() && await ai.locator('#aiHint').isVisible());
  await ai.setInputFiles('#productImage', 'out/prod/a.png');
  await ai.waitForSelector('#aiSuggestions:not([hidden])', { timeout: 4000 });
  await ai.waitForTimeout(300);
  ok('AI reply is shown as text and cannot run', await ai.evaluate(() => window.__hacked === undefined) && /onerror/.test(await ai.locator('#aiSuggestionList').innerText()));
  await ai.click('#aiApply');
  ok('AI details fill the form', await ai.inputValue('#productPrice') === '12.50' && await ai.inputValue('#productCategoryField') === '1' && await ai.inputValue('#productQuantity') === '40');
  ok('AI sale price updates the saving', /20% off/.test(await ai.locator('#productSaleHelp').innerText()));
  await ai.fill('#productName', 'Tea');
  await ai.click('#aiGenerate');
  await ai.waitForTimeout(300);
  ok('Write with AI fills the description', await ai.inputValue('#productDescription') === 'Written by AI');

  // Widths
  for (const [w, h] of [[1920, 1080], [1505, 941], [1400, 900], [1280, 800], [1200, 800], [1024, 768], [768, 1024], [576, 800], [460, 800], [390, 844], [360, 740], [320, 640]]) {
    const c = await br.newContext({ viewport: { width: w, height: h } });
    const q = await c.newPage();
    await login(q);
    for (const path of ['/products', '/products/create', '/products/edit/1']) {
      await q.goto(B + path, { waitUntil: 'load' });
      await q.waitForTimeout(150);
      const m = await q.evaluate(() => ({
        side: document.documentElement.scrollWidth > innerWidth,
        over: [...document.querySelectorAll('main *')].filter(e => { const r = e.getBoundingClientRect(); return r.width && r.right > innerWidth + 1 && !e.closest('.table-responsive') && !e.closest('.select2-hidden-accessible'); }).length,
        clipped: [...document.querySelectorAll('.table-responsive')].filter(e => e.scrollWidth > e.clientWidth + 1).length,
      }));
      ok(`${path} at ${w}`, !m.side && !m.over && !m.clipped, JSON.stringify(m));
      if ([1280, 390].includes(w)) await q.screenshot({ path: `out/prod/${path.replace(/\W+/g, '-')}-${w}.png`, fullPage: true });
    }
    await c.close();
  }

  console.log(errors.length ? 'PAGE ERRORS:\n' + [...new Set(errors)].join('\n') : 'no page errors');
  console.log(results.filter(Boolean).length + ' of ' + results.length + ' passed');
  await br.close();
  process.exit(0);
})().catch(e => { console.log('SCRIPT STOPPED', String(e).slice(0, 800)); process.exit(1); });
