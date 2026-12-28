const { chromium } = require('playwright-core');
const S = process.argv[2], B = 'http://spices-ecom.test';
const ok = (l, c, extra = '') => console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : ''));
(async () => {
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const errs = new Set();
  const watch = p => { p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' pageerror: ' + e.message)); p.on('response', r => { if (r.status() >= 400 && !r.url().includes('8080')) errs.add(r.status() + ' ' + r.url().replace(B, '').slice(0, 90)); }); };
  const overflow = p => p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  const p = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  p.setDefaultTimeout(45000); watch(p);
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  await p.evaluate(() => document.getElementById('sfNav').style.position = 'static');
  const rect = s => p.evaluate(sel => { const e = document.querySelector(sel); if (!e) return null; const r = e.getBoundingClientRect(); return [r.left, r.width, r.height].map(Math.round); }, s);
  console.log('--- sizes vs reference (x, w, h) ---');
  for (const [label, sel, want] of [['daily banner', '.sf-daily-banner', [12, 336, 520]], ['daily card', '[data-daily-panel=featured] .sf-card', [372, 246, 489]], ['deal tile', '.sf-deal', [12, 336, null]], ['deal image', '.sf-deal-img', [12, 336, 298]], ['countdown box', '.sf-countdown-box', [null, 60, 65]], ['deal body', '.sf-deal-body', [36, 289, null]], ['list title', '.sf-list-title', [12, 336, 50]], ['list thumbnail', '.sf-row-img', [12, 96, 96]], ['category tile', '.sf-cat-tile', [12, 156, 215]], ['round arrow', '.sf-round-arrow', [null, 40, 40]]]) {
    const r = await rect(sel);
    if (!r) { ok(label, false, 'missing'); continue; }
    const bad = want.some((v, i) => v !== null && Math.abs(r[i] - v) > 3);
    ok(label, !bad, 'got ' + r.join(',') + ' want ' + want.join(','));
  }
  console.log('--- behaviour ---');
  const secs = () => p.textContent('.sf-deal [data-unit=secs]');
  const a = await secs(); await p.waitForTimeout(2200); const b = await secs();
  ok('countdown ticks', a !== b, a + ' -> ' + b);
  console.log('first deal shows', await p.evaluate(() => [...document.querySelector('.sf-deal').querySelectorAll('.sf-countdown-num')].map(x => x.textContent).join(':')));
  ok('4 deals shown', await p.locator('.sf-deal').count() === 4);
  await p.click('#sfDailyTabs [data-panel=popular]'); await p.waitForTimeout(150);
  ok('Popular tab swaps panel', await p.evaluate(() => !document.querySelector('[data-daily-panel=popular]').hidden && document.querySelector('[data-daily-panel=featured]').hidden));
  const pop = await p.evaluate(() => { const c = document.querySelector('[data-daily-panel=popular] .sf-card'); return { name: c.querySelector('.sf-card-name').textContent.trim(), sold: c.querySelector('.sf-card-sold-text').textContent.trim(), bar: c.querySelector('.sf-progress span').style.width }; });
  console.log('top popular card', JSON.stringify(pop));
  ok('sold count uses orders', /Sold: [1-9]\d*\//.test(pop.sold), pop.sold);
  const canceledSold = await p.evaluate(() => [...document.querySelectorAll('.sf-card-sold-text')].some(x => /Sold: 500/.test(x.textContent)));
  ok('canceled order not counted', !canceledSold);
  const start = await p.evaluate(() => document.querySelector('[data-daily-panel=popular] [data-scroller]').scrollLeft);
  await p.click('[data-daily-panel=popular] .sf-daily-arrow.is-next'); await p.waitForTimeout(700);
  const end = await p.evaluate(() => document.querySelector('[data-daily-panel=popular] [data-scroller]').scrollLeft);
  ok('daily slider arrow moves by one card', Math.abs(end - start - 270) <= 4, start + ' -> ' + end);
  await p.click('#sfDailyTabs [data-panel=featured]');
  const lists = await p.evaluate(() => [...document.querySelectorAll('.sf-lists > div')].map(d => ({ t: d.querySelector('.sf-list-title').textContent, n: d.querySelectorAll('.sf-row').length, first: d.querySelector('.sf-row-name')?.textContent.trim() })));
  console.log('lists', JSON.stringify(lists));
  ok('all four lists have 3 products', lists.length === 4 && lists.every(l => l.n === 3));
  const topRated = await p.evaluate(() => document.querySelectorAll('.sf-lists > div')[3].querySelector('.sf-rating > span:last-child').textContent);
  ok('Top Rated leads with a 5-star product', topRated === '(5.0)', topRated);
  await p.locator('.sf-deal .sf-section-link').count();
  const dealsHref = await p.getAttribute('.sf-section-link[href*=deals]', 'href');
  await p.goto(dealsHref, { waitUntil: 'networkidle' });
  const dealsBody = await p.textContent('body');
  ok('All Deals page lists only deal products', !/Grade 2/.test(dealsBody.split('Stay updated')[0]), 'url ' + dealsHref.replace(B, ''));
  for (const u of ['/about', '/contact']) { const r = await p.goto(B + u, { waitUntil: 'networkidle' }); ok('page ' + u, r.status() === 200 && await overflow(p) <= 0, 'status ' + r.status()); await p.screenshot({ path: S + '/shots/n3' + u.replace('/', '-') + '.png' }); }
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 450) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 90)); } window.scrollTo(0, 0); });
  await p.evaluate(() => { document.getElementById('sfNav').style.position = 'static'; document.querySelector('.whatsapp-button').style.display = 'none'; document.getElementById('sfToTop').style.display = 'none'; });
  const sections = await p.$$('.sf-section');
  const names = ['popular', 'daily', 'deals', 'lists', 'cats'];
  for (let i = 0; i < Math.min(names.length, sections.length); i++) await sections[i].screenshot({ path: S + '/shots/n3-' + names[i] + '.png' });
  await p.screenshot({ path: S + '/shots/n3-nav.png', clip: { x: 0, y: 0, width: 1440, height: 200 } });

  // Deal expiring live, using the page's own countdown.
  await p.evaluate(() => { document.querySelector('.sf-deal').dataset.dealEnds = new Date(Date.now() + 1500).toISOString(); });
  await p.waitForTimeout(2600);
  ok('deal disappears when its time runs out', await p.locator('.sf-deal').count() === 3);

  // Other widths
  const m = await (await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 })).newPage();
  m.setDefaultTimeout(45000); watch(m);
  for (const w of [320, 390, 768, 1024, 1280, 1920]) { await m.setViewportSize({ width: w, height: 844 }); await m.goto(B + '/', { waitUntil: 'networkidle' }); ok('width ' + w + ' no sideways scroll', await overflow(m) <= 0, String(await overflow(m))); }
  await m.setViewportSize({ width: 390, height: 844 }); await m.goto(B + '/', { waitUntil: 'networkidle' });
  await m.locator('#sfDealsSection').scrollIntoViewIfNeeded(); await m.waitForTimeout(400); await m.screenshot({ path: S + '/shots/n3-m-deals.png' });
  await m.locator('.sf-daily').scrollIntoViewIfNeeded(); await m.waitForTimeout(400); await m.screenshot({ path: S + '/shots/n3-m-daily.png' });

  // Admin deal field, logged in as admin on the real forms.
  await p.goto(B + '/login', { waitUntil: 'networkidle' }); await p.fill('input[name=email]', 'admin@auth.com'); await p.fill('input[name=password]', '123456'); await p.click('button[type=submit]'); await p.waitForLoadState('domcontentloaded');
  const editRes = await p.goto(B + '/products/edit/15', { waitUntil: 'domcontentloaded' }).catch(() => null);
  console.log('admin edit url status', editRes && editRes.status());
  console.log('Errors seen: ' + (errs.size ? '\n  ' + [...errs].join('\n  ') : 'none'));
  await br.close();
})().catch(e => { console.error('SCRIPT ERROR', e.message.split('\n').slice(0, 4).join(' | ').slice(0, 400)); process.exit(1); });
