// Step 4 checks: shop page sizes against the reference numbers, filters, sorting, menus, phone panel, overflow.
// Usage: node step4.js <output folder>. Needs preview-seed.php, preview-step3.php and preview-step4.php data.
const { chromium } = require('playwright-core');
const S = process.argv[2], B = 'http://spices-ecom.test';
let failures = 0;
const ok = (l, c, extra = '') => { if (!c) failures++; console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : '')); };
const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

(async () => {
  const br = await chromium.launch({ executablePath: CHROME, headless: true });
  const errs = new Set();
  const watch = p => {
    p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' pageerror: ' + e.message));
    p.on('response', r => { if (r.status() >= 400 && !r.url().includes('8080')) errs.add(r.status() + ' ' + r.url().replace(B, '').slice(0, 90)); });
  };
  const open = async (viewport, extra = {}) => { const p = await (await br.newContext({ viewport, ...extra })).newPage(); p.setDefaultTimeout(45000); watch(p); return p; };
  const go = async (p, u) => { const r = await p.goto(B + u, { waitUntil: 'networkidle' }); return r.status(); };
  const nav = (pg, action) => Promise.all([pg.waitForNavigation({ waitUntil: 'networkidle' }), action()]);
  const names = p => p.$$eval('#sfShopGrid .sf-card-name', a => a.map(e => e.textContent.trim()));
  const total = p => p.$eval('.sf-shop-total strong', e => Number(e.textContent));
  const num = s => Number(String(s).replace(/[^0-9.]/g, ''));

  // ---- Sizes against the reference at 1440 ----
  const p = await open({ width: 1440, height: 900 });
  await go(p, '/search');
  const rect = s => p.evaluate(sel => { const e = document.querySelector(sel); if (!e) return null; const r = e.getBoundingClientRect(); return [r.left, r.width, r.height].map(Math.round); }, s);
  console.log('--- sizes vs reference at 1440 (x, width, height) ---');
  for (const [label, sel, want] of [
    ['banner', '.sf-shop-band', [12, 1416, 238]],
    ['products column', '.sf-shop-toolbar', [12, 1128, 44]],
    ['total text', '.sf-shop-total', [12, null, 24]],
    ['product card', '#sfShopGrid .sf-card', [12, 206, null]],
    ['card image area', '#sfShopGrid .sf-card-media', [13, 204, 179]],
    ['category widget', '.sf-widget', [1164, 264, null]],
    ['widget title', '.sf-widget-title', [1195, 202, 50]],
    ['category row', '.sf-cat-row', [1195, 202, 50]],
    ['slider track', '.sf-range', [1195, 202, 4]],
    ['filter button', '.sf-filter-submit', [1195, 106, 40]],
    ['new product thumb', '.sf-side-post-img', [1195, 80, 80]],
    ['side banner', '.sf-side-banner', [1164, 264, 277]],
    ['deal tile', '.sf-shop-deals .sf-deal', [12, 264, null]],
    ['deal image', '.sf-shop-deals .sf-deal-img', [12, 264, 234]],
    ['page circle', '.sf-page', [12, 40, 40]],
  ]) {
    const r = await rect(sel);
    if (!r) { ok(label, false, 'missing'); continue; }
    ok(label, !want.some((v, i) => v !== null && Math.abs(r[i] - v) > 3), 'got ' + r.join(',') + ' want ' + want.join(','));
  }
  const tagRight = await p.evaluate(() => { const t = [...document.querySelectorAll('.sf-shop-tags a')].pop(); return Math.round(t.getBoundingClientRect().right); });
  ok('last pill ends where the reference does', Math.abs(tagRight - 1333) <= 3, 'got ' + tagRight + ' want 1333');
  const sortBtn = await rect('.sf-sort-btn');
  ok('Show button height', sortBtn[2] === 44, sortBtn.join(','));

  // ---- Behaviour: menus ----
  console.log('--- menus ---');
  const list = p.locator('[data-sort-menu]').nth(1).locator('.sf-sort-list');
  ok('sort menu starts closed', !(await list.isVisible()));
  await p.locator('[data-sort-menu]').nth(1).locator('.sf-sort-btn').click();
  ok('sort menu opens on click', await list.isVisible());
  await p.screenshot({ path: S + '/shots/s4-sort-open.png', clip: { x: 760, y: 200, width: 400, height: 460 } });
  await p.mouse.click(30, 700);
  ok('outside click closes it', !(await list.isVisible()));
  await p.locator('[data-sort-menu]').nth(0).locator('.sf-sort-btn').click();
  await p.keyboard.press('Escape');
  ok('Escape closes it', !(await p.locator('[data-sort-menu]').nth(0).locator('.sf-sort-list').isVisible()));

  // ---- Behaviour: filters and sorting ----
  console.log('--- filters ---');
  const all = await total(p);
  ok('all products total', all === 60, String(all));
  ok('first page holds 30', (await names(p)).length === 30);
  ok('pagination shows', await p.locator('.sf-pagination').isVisible());
  await nav(p, () => p.click('.sf-pagination a[rel=next]'));
  ok('next page works', p.url().includes('page=2') && (await names(p)).length === 30, p.url().replace(B, ''));

  await go(p, '/search?q=Cinnamon');
  ok('q search', (await names(p)).every(n => n.includes('Cinnamon')) && (await total(p)) === 2, 'found ' + await total(p));
  ok('q title', (await p.textContent('.sf-shop-title')).includes('Search Results for "Cinnamon"'));
  await go(p, '/search?q=Cinnamon');
  await nav(p, () => p.locator('.sf-check', { hasText: 'In Stock' }).click());
  ok('ticking stock keeps the search', p.url().includes('q=Cinnamon') && p.url().includes('stock_filter=instock'), p.url().replace(B, '').slice(0, 80));

  await go(p, '/search');
  await nav(p, () => p.locator('.sf-cat-row', { hasText: 'Cardamom' }).click());
  ok('category tick filters', decodeURIComponent(p.url()).includes('categories[]=Cardamom'), decodeURIComponent(p.url()).replace(B, '').slice(0, 70));
  const oneCat = await total(p);
  ok('single category becomes the title', (await p.textContent('.sf-shop-title')).trim() === 'Cardamom');
  await nav(p, () => p.locator('.sf-cat-row', { hasText: 'Cloves' }).click());
  const twoCat = await total(p);
  ok('second category widens results', twoCat > oneCat, oneCat + ' -> ' + twoCat);

  await go(p, '/category/cinnamon');
  ok('category page lists its products', (await total(p)) > 0 && (await p.textContent('.sf-shop-title')).trim() === 'Cinnamon', 'found ' + await total(p));
  ok('category row is ticked', await p.locator('.sf-cat-row', { hasText: 'Cinnamon' }).locator('input').isChecked());
  await nav(p, () => p.locator('.sf-check', { hasText: 'In Stock' }).click());
  ok('filter from category page keeps the category', decodeURIComponent(p.url()).includes('categories[]=Cinnamon') && (await p.textContent('.sf-shop-title')).trim() === 'Cinnamon', decodeURIComponent(p.url()).replace(B, '').slice(0, 70));
  await go(p, '/category/does-not-exist').catch(() => {});

  await go(p, '/search?stock_filter=outofstock');
  ok('out of stock filter', (await total(p)) === 4 && await p.locator('#sfShopGrid .sf-badge.is-off').count() === 4, 'found ' + await total(p));
  await go(p, '/search?stock_filter=instock');
  ok('in stock filter', (await total(p)) === 56, 'found ' + await total(p));

  await go(p, '/search?min_price=100&max_price=200&show=all');
  const inRange = await p.$$eval('#sfShopGrid .sf-price-now', a => a.map(e => Number(e.textContent.replace(/[^0-9.]/g, ''))));
  ok('price filter uses the shown price', inRange.length > 0 && inRange.every(v => v >= 100 && v <= 200), inRange.length + ' products, ' + Math.min(...inRange) + '-' + Math.max(...inRange));
  ok('slider keeps the chosen values', await p.inputValue('#minPriceSlider') === '100' && await p.inputValue('#maxPriceSlider') === '200');
  await go(p, '/search');
  const maxAttr = await p.getAttribute('#maxPriceSlider', 'max');
  await p.evaluate(() => { const s = document.getElementById('minPriceSlider'); s.value = 60; s.dispatchEvent(new Event('input', { bubbles: true })); const m = document.getElementById('maxPriceSlider'); m.value = 90; m.dispatchEvent(new Event('input', { bubbles: true })); });
  ok('typed values follow the sliders', await p.inputValue('#minPriceInput') === '60' && await p.inputValue('#maxPriceInput') === '90');
  await p.fill('#minPriceInput', '70');
  await p.locator('#minPriceInput').blur();
  ok('sliders follow typed values', await p.inputValue('#minPriceSlider') === '70');
  await nav(p, () => p.click('.sf-filter-submit'));
  ok('Filter button applies price', p.url().includes('min_price=70') && p.url().includes('max_price=90'), p.url().replace(B, ''));
  console.log('highest product priced within slider range: slider max', maxAttr);

  await go(p, '/search?sort=price_asc&show=all');
  const asc = await p.$$eval('#sfShopGrid .sf-price-now', a => a.map(e => Number(e.textContent.replace(/[^0-9.]/g, ''))));
  ok('price low to high', asc.every((v, i) => i === 0 || asc[i - 1] <= v), asc.slice(0, 4).join(','));
  await go(p, '/search?sort=price_desc&show=all');
  const desc = await p.$$eval('#sfShopGrid .sf-price-now', a => a.map(e => Number(e.textContent.replace(/[^0-9.]/g, ''))));
  ok('price high to low', desc.every((v, i) => i === 0 || desc[i - 1] >= v), desc.slice(0, 4).join(','));
  await go(p, '/search?sort=rating');
  ok('rating sort leads with 5 stars', (await p.textContent('#sfShopGrid .sf-rating > span:last-child')) === '(5.0)');
  await go(p, '/search');
  const featuredFirst = await p.$eval('#sfShopGrid .sf-card', c => !!c.querySelector('.sf-price-was'));
  ok('Featured leads with discounted products', featuredFirst);
  await p.locator('[data-sort-menu]').nth(1).locator('.sf-sort-btn').click();
  await nav(p, () => p.locator('[data-sort-menu]').nth(1).locator('a', { hasText: 'Release Date' }).click());
  ok('sort menu link changes the order', p.url().includes('sort=newest') && (await p.textContent('.sf-sort-area')).includes('Release Date'));
  await p.locator('[data-sort-menu]').nth(0).locator('.sf-sort-btn').click();
  await nav(p, () => p.locator('[data-sort-menu]').nth(0).locator('a', { hasText: 'All' }).click());
  ok('Show All lists everything and keeps the sort', (await names(p)).length === 60 && p.url().includes('sort=newest') && !(await p.locator('.sf-pagination').count()), p.url().replace(B, ''));
  await go(p, '/search?q=Sample&page=2');
  await p.locator('[data-sort-menu]').nth(1).locator('.sf-sort-btn').click();
  await nav(p, () => p.locator('[data-sort-menu]').nth(1).locator('a', { hasText: 'Avg. Rating' }).click());
  ok('changing sort returns to page 1 and keeps the search', p.url().includes('q=Sample') && !p.url().includes('page='), p.url().replace(B, ''));
  await go(p, '/category/cinnamon?sort=price_desc');
  ok('sort works on a category page', (await p.$$eval('#sfShopGrid .sf-card-category', a => a.every(e => e.textContent.trim() === 'Cinnamon'))) && p.url().includes('/category/cinnamon'));

  await go(p, '/search?deals=1');
  const dealCount = await total(p);
  ok('deals view lists only deals', dealCount >= 1 && dealCount <= 6 && (await p.textContent('.sf-shop-title')).trim() === 'Deals', 'found ' + dealCount);
  ok('deals view hides the duplicate section', !(await p.locator('#sfDealsSection').count()));
  await nav(p, () => p.locator('.sf-check', { hasText: 'In Stock' }).click());
  ok('filter keeps deals=1', p.url().includes('deals=1') && (await total(p)) === dealCount, p.url().replace(B, '').slice(0, 70));

  await go(p, '/search');
  ok('no Clear all link without filters', !(await p.locator('.sf-filter-clear').count()));
  await go(p, '/search?stock_filter=instock');
  await nav(p, () => p.click('.sf-filter-clear'));
  ok('Clear all removes filters', p.url() === B + '/search', p.url().replace(B, ''));

  await go(p, '/search?q=zzzznothing');
  ok('empty state', await p.locator('.sf-shop-empty').isVisible());
  await p.screenshot({ path: S + '/shots/s4-empty.png' });

  await go(p, '/search?categories=Cinnamon&sort[]=x&show[]=y&min_price=abc');
  ok('odd address values do not crash', (await p.textContent('.sf-shop-title')).trim() === 'Cinnamon');

  // pills: add, then remove
  await go(p, '/search');
  await nav(p, () => p.locator('.sf-shop-tags a').first().click());
  const pillUrl = decodeURIComponent(p.url());
  ok('pill adds a category', pillUrl.includes('categories'), pillUrl.replace(B, ''));
  await nav(p, () => p.locator('.sf-shop-tags a.is-active').first().click());
  ok('active pill removes it', !decodeURIComponent(p.url()).includes('categories'), decodeURIComponent(p.url()).replace(B, ''));

  // countdown on shop page
  await go(p, '/search');
  const sec1 = await p.textContent('.sf-shop-deals [data-unit=secs]');
  await p.waitForTimeout(2200);
  ok('deal countdown ticks on the shop page', sec1 !== await p.textContent('.sf-shop-deals [data-unit=secs]'));
  const boxTops = await p.$$eval('.sf-shop-deals .sf-deal:first-child .sf-countdown-box', a => a.map(e => Math.round(e.getBoundingClientRect().top)));
  ok('countdown boxes stay on one row', new Set(boxTops).size === 1, boxTops.join(','));

  // ---- Sticky side column ----
  console.log('--- sticky side column ---');
  const stickyAt = async y => { await p.evaluate(v => scrollTo(0, v), y); await p.waitForTimeout(200); return p.evaluate(() => { const r = document.getElementById('sfShopSticky').getBoundingClientRect(); return { top: Math.round(r.top), bottom: Math.round(r.bottom) }; }); };
  await stickyAt(600);
  const down = await stickyAt(1500);
  const down2 = await stickyAt(1800);
  ok('holds at the bottom edge going down', Math.abs(down2.bottom - 900) <= 2, JSON.stringify(down2));
  const up = await stickyAt(1650);
  ok('moves back with the page going up', Math.abs(up.top - (down2.top + 150)) <= 4, JSON.stringify(up));
  console.log('sticky samples', JSON.stringify({ down, down2, up }));
  await stickyAt(0);

  // ---- Real wheel scrolling on short and long pages ----
  console.log('--- wheel scrolling ---');
  const heldRun = async (u, sel) => {
    await go(p, u);
    await p.mouse.move(500, 450);
    let last = null, heldDown = 0;
    for (let i = 0; i < 60; i++) {
      await p.mouse.wheel(0, 120);
      await p.waitForTimeout(80);
      const s = await p.evaluate(q => ({ y: scrollY, top: document.querySelector(q).getBoundingClientRect().top }), sel);
      if (last && s.y > last.y && Math.abs(s.top - last.top) <= 2) heldDown += s.y - last.y;
      if (last && s.y === last.y) break;
      last = s;
    }
    let heldUp = 0; last = null;
    for (let i = 0; i < 60; i++) {
      await p.mouse.wheel(0, -120);
      await p.waitForTimeout(80);
      const s = await p.evaluate(q => ({ y: scrollY, top: document.querySelector(q).getBoundingClientRect().top }), sel);
      if (last && s.y < last.y && Math.abs(s.top - last.top) <= 2) heldUp += last.y - s.y;
      if (s.y <= 0) break;
      last = s;
    }
    return { heldDown: Math.round(heldDown), heldUp: Math.round(heldUp) };
  };
  const longPage = await heldRun('/search', '#sfShopSticky');
  ok('long page: side column holds both ways', longPage.heldDown >= 240 && longPage.heldUp >= 240, JSON.stringify(longPage));
  const catPage = await heldRun('/category/cinnamon', '.sf-shop-sticky.is-main');
  ok('small category: product side holds while the side column ends', catPage.heldDown >= 120 && catPage.heldUp >= 120, JSON.stringify(catPage));
  const shortPage = await heldRun('/search?q=Cinnamon&deals=1', '.sf-shop-sticky.is-main');
  ok('few results: product side holds while the side column ends', shortPage.heldDown >= 240 && shortPage.heldUp >= 240, JSON.stringify(shortPage));

  // ---- Nav and back-to-top points ----
  await go(p, '/search');
  const navState = async y => { await p.evaluate(v => { document.documentElement.style.scrollBehavior = 'auto'; scrollTo(0, v); }, y); await p.waitForTimeout(150); return p.evaluate(() => { const n = document.getElementById('sfNav').getBoundingClientRect(), t = getComputedStyle(document.getElementById('sfToTop')); return { top: Math.round(n.top), bottom: Math.round(n.bottom), toTop: t.visibility === 'visible', height: document.documentElement.scrollHeight }; }); };
  const at0 = await navState(0), at150 = await navState(150), at195 = await navState(195), at200 = await navState(200), at290 = await navState(290), at310 = await navState(310), back = await navState(190);
  ok('nav scrolls away with the page before 200', at150.top < 0 && at195.bottom <= 0, JSON.stringify({ at150: at150.top, at195: at195.bottom }));
  ok('nav returns at 200', at200.top === 0, 'top ' + at200.top);
  ok('nav leaves again below 200', back.bottom <= 5, 'bottom ' + back.bottom);
  ok('switching does not change page height', at0.height === at200.height, at0.height + ' ' + at200.height);
  ok('back-to-top appears after 300', !at290.toTop && at310.toTop);
  await p.evaluate(() => { document.documentElement.style.scrollBehavior = ''; scrollTo(0, 0); });

  // ---- Long category list ----
  ok('categories collapse to 5 rows', await p.locator('.sf-cat-row:visible').count() === 5);
  await p.click('#sfCatMore');
  ok('Show more reveals the rest', await p.locator('.sf-cat-row:visible').count() === 8 && (await p.textContent('#sfCatMore')).includes('Show less'));
  await p.click('#sfCatMore');
  ok('Show less collapses again', await p.locator('.sf-cat-row:visible').count() === 5 && (await p.textContent('#sfCatMore')).includes('Show 3 more'));
  await go(p, '/search?categories[]=Curry%20Blends');
  ok('a chosen category beyond the first 5 stays visible', await p.locator('.sf-cat-row', { hasText: 'Curry Blends' }).isVisible());

  // ---- Hover states ----
  console.log('--- hover ---');
  const hoverColor = async (sel, prop) => { const h = p.locator(sel).first(); await h.scrollIntoViewIfNeeded(); await h.hover(); await p.waitForTimeout(450); const v = await h.evaluate((e, k) => getComputedStyle(e)[k], prop); await p.mouse.move(2, 2); return v; };
  ok('pill hover', await hoverColor('.sf-shop-tags a', 'color') === 'rgb(253, 192, 64)');
  ok('filter button hover', await hoverColor('.sf-filter-submit', 'backgroundColor') === 'rgb(253, 192, 64)');
  ok('new product hover', await hoverColor('.sf-side-post h6 a', 'color') === 'rgb(253, 192, 64)');
  ok('category row hover border', await hoverColor('.sf-cat-row', 'borderColor') === 'rgb(188, 227, 201)');
  await p.evaluate(() => scrollTo(0, 0));
  await p.waitForTimeout(300);
  await p.screenshot({ path: S + '/shots/s4-1440.png', fullPage: true });
  await p.close();

  // ---- Phone ----
  console.log('--- phone 390 ---');
  const m = await open({ width: 390, height: 844 }, { isMobile: true, hasTouch: true, deviceScaleFactor: 2 });
  await go(m, '/search');
  await m.screenshot({ path: S + '/shots/s4-390-top.png', clip: { x: 0, y: 0, width: 390, height: 1100 } });
  const mr = s => m.evaluate(sel => { const e = document.querySelector(sel); if (!e) return null; const r = e.getBoundingClientRect(); return [r.left, r.width, r.height].map(Math.round); }, s);
  for (const [label, sel, want] of [['banner', '.sf-shop-band', [12, 366, 158]], ['card', '#sfShopGrid .sf-card', [12, 366, null]], ['card image', '#sfShopGrid .sf-card-img', [38, 314, 314]]]) {
    const r = await mr(sel);
    ok('phone ' + label, r && !want.some((v, i) => v !== null && Math.abs(r[i] - v) > 3), 'got ' + r + ' want ' + want);
  }
  const headerAt = async y => { await m.evaluate(v => { document.documentElement.style.scrollBehavior = 'auto'; scrollTo(0, v); }, y); await m.waitForTimeout(200); return m.evaluate(() => { const r = document.querySelector('.sf-header-row').getBoundingClientRect(); return { top: Math.round(r.top), h: Math.round(r.height) }; }); };
  const ph150 = await headerAt(150), ph500 = await headerAt(500);
  ok('phone header scrolls away, then returns', ph150.top < 0 && ph500.top === 0 && Math.abs(ph500.h - 70) <= 2, JSON.stringify({ ph150, ph500 }));
  await m.tap('.sf-burger');
  await m.waitForTimeout(500);
  ok('phone menu opens from the returned header', await m.locator('#sfMobileMenu').isVisible());
  await m.screenshot({ path: S + '/shots/s4-390-menu-scrolled.png' });
  await go(m, '/search');
  ok('phone filters start hidden', !(await m.locator('#filterForm').isVisible()));
  await m.tap('.sf-filter-toggle');
  await m.waitForTimeout(500);
  ok('phone filter panel opens', await m.locator('#filterForm').isVisible());
  await m.screenshot({ path: S + '/shots/s4-390-panel.png' });
  ok('phone panel shows every category', await m.locator('.sf-cat-row:visible').count() === 8);
  await m.locator('.sf-cat-row', { hasText: 'Cardamom' }).tap();
  await m.waitForTimeout(300);
  ok('ticking does not reload until Apply', !m.url().includes('categories') && await m.locator('#filterForm').isVisible());
  await m.locator('.sf-check', { hasText: 'In Stock' }).tap();
  await nav(m, () => m.tap('.sf-filter-bar-apply'));
  const applied = decodeURIComponent(m.url());
  ok('Apply Filters sends both', applied.includes('categories[]=Cardamom') && applied.includes('stock_filter=instock'), applied.replace(B, '').slice(0, 80));
  await go(m, '/search?stock_filter=instock&deals=1');
  await m.fill('.sf-shop-search input[type=search]', 'Cardamom');
  await nav(m, () => m.press('.sf-shop-search input[type=search]', 'Enter'));
  const mobileUrl = decodeURIComponent(m.url());
  ok('phone search field (qmobile) works and keeps filters', mobileUrl.includes('qmobile=Cardamom') && mobileUrl.includes('stock_filter=instock') && (await m.textContent('.sf-shop-title')).includes('Cardamom'), mobileUrl.replace(B, ''));
  await go(m, '/search?qmobile=Cinnamon');
  ok('old qmobile links still work', (await total(m)) === 2 && (await m.$$eval('#filterForm input[name=qmobile]', a => a.length)) === 1);
  await m.tap('.sf-sort-area [data-sort-menu]:nth-child(2) .sf-sort-btn');
  ok('phone sort menu opens', await m.locator('[data-sort-menu]').nth(1).locator('.sf-sort-list').isVisible());
  await m.screenshot({ path: S + '/shots/s4-390-sort.png' });
  await go(m, '/search');
  await m.screenshot({ path: S + '/shots/s4-390-full.png', fullPage: true });
  await go(m, '/categories/list');
  await m.screenshot({ path: S + '/shots/s4-390-cats.png', fullPage: true });
  await m.close();

  // ---- Sideways scroll at every width ----
  console.log('--- sideways scroll ---');
  for (const w of [320, 390, 576, 768, 992, 1024, 1200, 1280, 1440, 1920]) {
    const q = await open({ width: w, height: 900 });
    for (const u of ['/search', '/category/cinnamon', '/categories/list', '/search?q=Sample%20Spice%20with%20a%20very%20long%20product%20name']) {
      await go(q, u);
      const over = await q.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (over > 0) ok(`overflow ${w} ${u}`, false, over + 'px');
    }
    await go(q, '/search');
    const info = await q.evaluate(() => {
      const cards = [...document.querySelectorAll('#sfShopGrid .sf-card')];
      const t = cards[0].getBoundingClientRect().top;
      const c = cards[0].getBoundingClientRect();
      return { perRow: cards.filter(e => e.getBoundingClientRect().top === t).length, card: Math.round(c.width), x: Math.round(document.querySelector('.sf-shop-band').getBoundingClientRect().left) };
    });
    console.log('width', w, JSON.stringify(info));
    if ([320, 768, 1024, 1280, 1920].includes(w)) await q.screenshot({ path: `${S}/shots/s4-${w}.png`, fullPage: w !== 1920 });
    if (w === 320) await q.screenshot({ path: `${S}/shots/s4-320-top.png` });
    if (w === 1280 || w === 1200) {
      const clipped = await q.evaluate(() => [...document.querySelectorAll('.sf-cat-row')].filter(r => { const n = r.querySelector('.sf-cat-row-name'), c = r.querySelector('.sf-cat-row-count'); const t = document.createRange(); t.selectNodeContents(n); return t.getBoundingClientRect().right > c.getBoundingClientRect().left; }).length);
      ok(`category names clear of the count at ${w}`, clipped === 0, clipped + ' overlapping');
      const overlap = await q.evaluate(() => [...document.querySelectorAll('.sf-card-bottom')].filter(b => { const p = b.querySelector('.sf-price-now'), a = b.querySelector('.sf-add'); if (!p || !a) return false; const r = document.createRange(); r.selectNodeContents(p); const pr = r.getBoundingClientRect(), ar = a.getBoundingClientRect(); return pr.right > ar.left && pr.bottom > ar.top && pr.top < ar.bottom; }).length);
      ok(`price clear of Add at ${w}`, overlap === 0, overlap + ' overlapping');
    }
    await q.close();
  }
  const refColumns = { 320: 1, 390: 1, 576: 2, 768: 3, 992: 3, 1024: 3, 1200: 5, 1280: 5, 1440: 5, 1920: 5 };
  console.log('reference columns per width', JSON.stringify(refColumns));

  // ---- Home page still fine after moving the countdown ----
  const h = await open({ width: 1440, height: 900 });
  await go(h, '/');
  const s1 = await h.textContent('.sf-deal [data-unit=secs]');
  await h.waitForTimeout(2200);
  ok('home countdown still ticks', s1 !== await h.textContent('.sf-deal [data-unit=secs]'));
  await h.close();

  console.log('--- errors seen ---');
  const unexpected = [...errs].filter(e => !e.includes('does-not-exist'));
  console.log(unexpected.length ? unexpected.join('\n') : 'none');
  ok('no page errors or failed requests', unexpected.length === 0);
  console.log(failures ? `\n${failures} FAILED` : '\nALL PASSED');
  await br.close();
})().catch(e => { console.error(e); process.exit(1); });
