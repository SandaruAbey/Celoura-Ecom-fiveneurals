// Admin categories: adds, edits, hides and deletes a throwaway category with real clicks. Screenshots in out/cat.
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
const row = (p, name) => p.locator('main table tbody tr', { has: p.locator('.ad-product-name', { hasText: name }) });

(async () => {
  fs.mkdirSync('out/cat', { recursive: true });
  fs.writeFileSync('out/cat/small.png', png);
  fs.writeFileSync('out/cat/big.png', Buffer.concat([png, Buffer.alloc(2200000)]));
  const name = 'Check ' + Date.now();
  const renamed = name + ' two';

  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1505, height: 941 } })).newPage();
  const errors = [];
  p.on('pageerror', e => errors.push(p.url().replace(B, '') + ' : ' + String(e.message).slice(0, 110)));
  p.on('console', m => { if (m.type() === 'error' && !/CONNECTION_REFUSED|422|404/.test(m.text())) errors.push('console ' + p.url().replace(B, '') + ' : ' + m.text().slice(0, 90)); });
  await login(p);

  await p.goto(B + '/categories', { waitUntil: 'load' });
  await p.screenshot({ path: 'out/cat/list.png' });
  console.log('heading:', (await p.locator('.ad-page-sub').innerText()).trim());

  // Add: the address follows the name until typed by hand, and the AI helper stays out of sight without its service
  await p.click('.ad-page-actions a');
  await p.waitForLoadState('load');
  ok('name has focus', await p.evaluate(() => document.activeElement.id === 'categoryName'));
  ok('AI controls are hidden when the service is off', !(await p.locator('#aiGenerate').isVisible()) && !(await p.locator('#aiHint').isVisible()));
  await p.fill('#categoryName', 'Cinnamon');
  ok('address follows the name', await p.inputValue('#categorySlug') === 'cinnamon');
  await p.screenshot({ path: 'out/cat/add.png' });

  // A duplicate name comes back with a message, and keeps what was typed
  await p.fill('#categoryDescription', 'Keep this text');
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));
  const invalid = await p.evaluate(() => ({ name: document.getElementById('categoryNameError')?.textContent.trim(), slug: document.getElementById('categorySlugError')?.textContent.trim(), kept: document.getElementById('categoryDescription').value, nameValue: document.getElementById('categoryName').value }));
  ok('duplicate shows messages and keeps the text', /already/.test(invalid.name) && /already/.test(invalid.slug) && invalid.kept === 'Keep this text', JSON.stringify(invalid));
  await p.screenshot({ path: 'out/cat/add-errors.png' });

  // Image: too large is refused at once, a good one shows a preview
  await p.setInputFiles('#categoryIcon', 'out/cat/big.png');
  ok('large image refused at once', await p.locator('#categoryIconTooLarge').isVisible() && await p.evaluate(() => document.getElementById('categoryIcon').files.length === 0));
  await p.setInputFiles('#categoryIcon', 'out/cat/small.png');
  ok('preview shows the chosen image', await p.locator('#categoryIconImage').isVisible() && !(await p.locator('#categoryIconTooLarge').isVisible()));

  await p.fill('#categoryName', name);
  await p.fill('#categorySlug', 'My  Check Address!!');
  await p.locator('#categoryDescription').focus();
  const slugTyped = await p.inputValue('#categorySlug');
  ok('typed address is tidied', slugTyped === 'my-check-address', slugTyped);
  await p.fill('#categoryName', name + ' x');
  ok('typed address no longer follows the name', await p.inputValue('#categorySlug') === 'my-check-address');
  await p.fill('#categoryName', name);
  await p.fill('#categorySlug', 'check-' + name.slice(6));
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));
  ok('saved and back on the list with a message', new URL(p.url()).pathname === '/categories' && await p.locator('.ad-toast.is-ok').isVisible(), (await p.locator('.ad-toast').innerText()).trim());
  await p.screenshot({ path: 'out/cat/saved.png' });
  const image = await row(p, name).locator('img').evaluate(i => ({ loaded: i.complete && i.naturalWidth > 0, src: i.src.split('/').pop() }));
  ok('new image shows in the list', image.loaded, image.src);

  // Message closes by itself
  await p.waitForTimeout(5600);
  ok('message hides after a few seconds', !(await p.locator('.ad-toast').isVisible()));

  // Search and filter
  await p.fill('#categorySearch', name);
  await submit(p, p.locator('.ad-toolbar button[type=submit]'));
  ok('search finds it', await p.locator('main table tbody tr').count() === 1 && await p.locator('.ad-clear').isVisible());
  await p.fill('#categorySearch', 'zzzz-nothing');
  await submit(p, p.locator('.ad-toolbar button[type=submit]'));
  ok('no results message', /No categories match/.test(await p.locator('main').innerText()));
  await p.screenshot({ path: 'out/cat/no-results.png' });
  await submit(p, p.locator('.ad-empty a'));

  // Edit: renaming keeps the address, and the switch and image removal work
  await submit(p, row(p, name).locator('a.btn-icon'));
  const address = await p.inputValue('#categorySlug');
  ok('edit shows the current image', await p.locator('#categoryIconImage').evaluate(i => i.complete && i.naturalWidth > 0));
  await p.screenshot({ path: 'out/cat/edit.png' });
  await p.fill('#categoryName', renamed);
  ok('renaming leaves the address alone', await p.inputValue('#categorySlug') === address);
  await p.check('#categoryIconRemove');
  ok('ticking remove clears the preview', await p.locator('#categoryIconImage').isHidden());
  await submit(p, p.locator('.ad-form-actions button[type=submit]'));
  const edited = await row(p, renamed).first().evaluate(r => ({ img: !!r.querySelector('img'), empty: !!r.querySelector('.ad-thumb-empty'), address: r.querySelector('.ad-slug')?.textContent.trim() }));
  ok('rename saved, address kept, image gone', !edited.img && edited.empty && edited.address === '/' + address, JSON.stringify(edited));

  // Switch: hides, the store page closes, and it comes back
  await submit(p, row(p, renamed).locator('.ad-switch'));
  ok('switch hides it', await row(p, renamed).locator('.ad-switch').getAttribute('aria-checked') === 'false');
  const closed = await (await br.newContext()).newPage();
  ok('store page closes', (await closed.goto(B + '/category/' + address)).status() === 404);
  await submit(p, row(p, renamed).locator('.ad-switch'));
  ok('switch shows it again', await row(p, renamed).locator('.ad-switch').getAttribute('aria-checked') === 'true');
  ok('store page opens', (await closed.goto(B + '/category/' + address)).status() === 200);

  // Delete is refused while a category has products
  const full = p.locator('main table tbody tr', { has: p.locator('.ad-product-name', { hasText: 'Cinnamon' }) }).first();
  await full.locator('button.btn-danger').click();
  await p.waitForTimeout(450);
  const blocked = await p.evaluate(() => ({ title: document.getElementById('deleteCategoryTitle').textContent, text: document.getElementById('deleteCategoryText').textContent, submit: !document.getElementById('deleteCategorySubmit').hidden, link: !document.getElementById('deleteCategoryProducts').hidden }));
  ok('a category with products cannot be deleted', !blocked.submit && blocked.link && /cannot be deleted/.test(blocked.title), blocked.text);
  await p.screenshot({ path: 'out/cat/delete-blocked.png' });
  await p.locator('#deleteCategory .modal-footer [data-bs-dismiss=modal]').click();
  await p.waitForTimeout(450);

  // Delete works on an empty one
  await row(p, renamed).locator('button.btn-danger').click();
  await p.waitForTimeout(450);
  ok('an empty category offers delete', await p.locator('#deleteCategorySubmit').isVisible() && !(await p.locator('#deleteCategoryProducts').isVisible()));
  await p.screenshot({ path: 'out/cat/delete.png' });
  await submit(p, p.locator('#deleteCategorySubmit'));
  ok('deleted, with a message and no error', await p.locator('.ad-toast.is-ok').isVisible() && await row(p, renamed).count() === 0, (await p.locator('.ad-toast').innerText()).trim());

  // AI helper with a stand-in service, including a reply that tries to run a script
  const ai = await (await br.newContext({ viewport: { width: 1505, height: 941 } })).newPage();
  await login(ai);
  const attack = '<img src=x onerror="window.__hacked=1">';
  await ai.route('http://localhost:8080/**', route => {
    const json = body => route.fulfill({ status: 200, contentType: 'application/json', headers: { 'Access-Control-Allow-Origin': '*', 'Access-Control-Allow-Headers': '*' }, body: JSON.stringify(body) });
    if (route.request().method() === 'OPTIONS') return json({});
    const u = route.request().url();
    if (u.endsWith('/health')) return json({ status: 'ok' });
    if (u.endsWith('/analyze-category')) return json({ name: 'Suggested ' + attack, slug: 'suggested-name', description: 'Suggested text ' + attack });
    return json({ description: 'Written by AI' });
  });
  await ai.goto(B + '/categories/create', { waitUntil: 'load' });
  await ai.waitForTimeout(300);
  ok('AI controls appear when the service answers', await ai.locator('#aiGenerate').isVisible() && await ai.locator('#aiHint').isVisible());
  await ai.setInputFiles('#categoryIcon', 'out/cat/small.png');
  await ai.waitForSelector('#aiSuggestions:not([hidden])', { timeout: 4000 });
  await ai.waitForTimeout(300);
  ok('AI reply is shown as text and cannot run', await ai.evaluate(() => window.__hacked === undefined) && /onerror/.test(await ai.locator('#aiSuggestionList').innerText()));
  await ai.screenshot({ path: 'out/cat/ai.png' });
  await ai.click('#aiApply');
  ok('AI details fill the form', (await ai.inputValue('#categorySlug')) === 'suggested-name' && /Suggested text/.test(await ai.inputValue('#categoryDescription')));
  await ai.fill('#categoryName', 'Tea');
  await ai.click('#aiGenerate');
  await ai.waitForTimeout(300);
  ok('Write with AI fills the description', await ai.inputValue('#categoryDescription') === 'Written by AI');

  // Widths
  for (const [w, h] of [[1920, 1080], [1505, 941], [1280, 800], [1200, 800], [1024, 768], [768, 1024], [576, 800], [460, 800], [390, 844], [360, 740], [320, 640]]) {
    const c = await br.newContext({ viewport: { width: w, height: h } });
    const q = await c.newPage();
    await login(q);
    for (const path of ['/categories', '/categories/create', '/categories/edit/1']) {
      await q.goto(B + path, { waitUntil: 'load' });
      await q.waitForTimeout(150);
      const m = await q.evaluate(() => ({
        side: document.documentElement.scrollWidth > innerWidth,
        over: [...document.querySelectorAll('main *')].filter(e => { const r = e.getBoundingClientRect(); return r.width && r.right > innerWidth + 1 && !e.closest('.table-responsive'); }).length,
        clipped: [...document.querySelectorAll('.table-responsive')].filter(e => e.scrollWidth > e.clientWidth + 1).length,
      }));
      ok(`${path} at ${w}`, !m.side && !m.over && !m.clipped, JSON.stringify(m));
      if ([1280, 390].includes(w)) await q.screenshot({ path: `out/cat/${path.replace(/\W+/g, '-')}-${w}.png`, fullPage: true });
    }
    await c.close();
  }

  console.log(errors.length ? 'PAGE ERRORS:\n' + [...new Set(errors)].join('\n') : 'no page errors');
  console.log(results.filter(Boolean).length + ' of ' + results.length + ' passed');
  await br.close();
  process.exit(0);
})().catch(e => { console.log('SCRIPT STOPPED', String(e).slice(0, 700)); process.exit(1); });
