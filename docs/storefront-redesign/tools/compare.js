const { chromium } = require('playwright-core');
const S = process.argv[2], B = 'http://spices-ecom.test';
// [label, our selector, target x, y, width, height]; null means "do not compare this value".
const TARGETS = [
  ['header row height', '.sf-header-row', null, 0, null, 122],
  ['search box', '.sf-search', 262, 34, 700, 54],
  ['nav row', '#sfNav', 0, 122, 1440, 73],
  ['browse button', '.sf-browse-btn', 12, 137, 255, 44],
  ['hotline right edge', '.sf-hotline', null, null, null, null],
  ['hero section', '.sf-hero', 0, 195, 1440, 638],
  ['hero slider', '.sf-slider', 12, 245, 936, 538],
  ['hero promo', '.sf-hero-promo', 972, 245, 456, 538],
  ['subscribe box', '.carousel-item.active .sf-subscribe', 68, null, 450, 64],
  ['promo banner 1', '.sf-promo', 12, 883, 456, 274],
  ['section title', '.sf-section-title', 12, 1207, null, 38],
  ['product card', '.sf-card', 12, 1290, 264, null],
  ['add button', '.sf-add', null, null, 85, 36],
  ['newsletter', '.sf-newsletter', 12, null, 1416, null],
  ['benefit card', '.sf-value', 12, null, 264, null],
];
const STYLE = [
  ['.sf-browse-btn', 'fontFamily', 'Quicksand'], ['.sf-browse-btn', 'fontSize', '16px'], ['.sf-browse-btn', 'fontWeight', '700'], ['.sf-browse-btn', 'borderRadius', '5px'],
  ['.sf-search', 'borderTopWidth', '2px'], ['.sf-search', 'borderTopColor', 'rgb(188, 227, 201)'], ['.sf-search', 'borderRadius', '4px'],
  ['.sf-nav-link', 'fontSize', '16px'], ['.sf-nav-link', 'fontWeight', '700'], ['.sf-nav-link.is-active', 'color', 'rgb(59, 183, 126)'],
  ['.sf-hotline-number', 'fontSize', '26px'], ['.sf-hotline-label', 'fontSize', '12px'], ['.sf-action-label', 'fontSize', '16px'],
  ['.sf-slider', 'borderRadius', '30px'], ['.sf-hero-promo', 'borderRadius', '15px'], ['.sf-hero-promo-title', 'fontSize', '40px'], ['.sf-subscribe', 'borderRadius', '50px'],
  ['.sf-btn-xs', 'fontSize', '12px'], ['.sf-btn-xs', 'height', '32px'], ['.sf-promo', 'borderRadius', '10px'], ['.sf-promo-title', 'fontSize', '24px'],
  ['.sf-section-title', 'fontSize', '32px'], ['.sf-tab', 'fontWeight', '600'], ['.sf-card', 'borderRadius', '15px'], ['.sf-card', 'borderTopColor', 'rgb(236, 236, 236)'],
  ['.sf-card-name', 'fontSize', '16px'], ['.sf-card-category', 'fontSize', '12px'], ['.sf-price-now', 'fontSize', '18px'], ['.sf-add', 'backgroundColor', 'rgb(222, 249, 236)'],
  ['.sf-newsletter', 'borderRadius', '20px'], ['.sf-newsletter', 'paddingTop', '84px'], ['.sf-newsletter-title', 'fontSize', '40px'], ['.sf-newsletter-text', 'fontSize', '18px'],
  ['.sf-value', 'backgroundColor', 'rgb(244, 246, 250)'], ['.sf-value-title', 'fontSize', '18px'], ['.sf-value-text', 'fontSize', '16px'], ['.sf-footer-title', 'fontSize', '24px'], ['.sf-footer-links a', 'fontSize', '15px'], ['.sf-social', 'width', '30px'],
];
const ok = (l, c, extra = '') => console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : ''));
(async () => {
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const errs = new Set();
  const watch = (p, tag) => {
    p.on('pageerror', e => errs.add(tag + ' ' + p.url().replace(B, '') + ' pageerror: ' + e.message));
    p.on('response', r => { if (r.status() >= 400 && !r.url().includes('8080')) errs.add(tag + ' ' + r.status() + ' ' + r.url().replace(B, '').slice(0, 90)); });
  };
  const overflow = p => p.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
  const ctx = await br.newContext({ viewport: { width: 1440, height: 900 } });
  const p = await ctx.newPage(); p.setDefaultTimeout(10000); watch(p, 'desktop');
  await p.goto(B + '/', { waitUntil: 'networkidle' });

  console.log('--- geometry vs reference at 1440px (tolerance 3px) ---');
  for (const [label, sel, x, y, w, h] of TARGETS) {
    const r = await p.evaluate(s => { const e = document.querySelector(s); if (!e) return null; const b = e.getBoundingClientRect(); return [b.left, b.top + scrollY, b.width, b.height].map(Math.round); }, sel);
    if (!r) { ok(label, false, 'missing ' + sel); continue; }
    const want = [x, y, w, h], names = ['x', 'y', 'w', 'h'];
    const diffs = want.map((v, i) => v === null ? null : r[i] - v);
    const bad = diffs.some(d => d !== null && Math.abs(d) > 3);
    ok(label, !bad, 'got x=' + r[0] + ' y=' + r[1] + ' w=' + r[2] + ' h=' + r[3] + (bad ? ' diff ' + diffs.map((d, i) => d === null ? '' : names[i] + (d > 0 ? '+' : '') + d).join(' ') : ''));
  }
  const hl = await p.evaluate(() => Math.round(document.querySelector('.sf-hotline').getBoundingClientRect().right)); ok('hotline ends at 1428', Math.abs(hl - 1428) <= 1, 'got ' + hl);
  const ac = await p.evaluate(() => Math.round(document.querySelector('.sf-actions').getBoundingClientRect().right)); ok('header actions end at 1428', Math.abs(ac - 1428) <= 1, 'got ' + ac);

  console.log('--- styles vs reference ---');
  let sOk = 0;
  for (const [sel, prop, want] of STYLE) {
    const got = await p.evaluate(([s, k]) => { const e = document.querySelector(s); if (!e) return 'missing'; const v = getComputedStyle(e)[k]; return k === 'fontFamily' ? v.split(',')[0].replace(/"/g, '') : v; }, [sel, prop]);
    if (got === want) sOk++; else ok(sel + ' ' + prop, false, 'got ' + got + ' want ' + want);
  }
  console.log('style values matching: ' + sOk + '/' + STYLE.length);
  ok('desktop no sideways scroll', await overflow(p) <= 0, String(await overflow(p)));
  console.log('fonts: ' + JSON.stringify(await p.evaluate(() => ({ status: document.fonts.status, loading: [...document.fonts].filter(f => f.status === 'loading').map(f => f.family + ' ' + f.weight).slice(0, 8), failed: [...document.fonts].filter(f => f.status === 'error').map(f => f.family + ' ' + f.weight).slice(0, 8) }))));
  p.setDefaultTimeout(45000);
  await p.screenshot({ path: S + '/shots/n-top.png', clip: { x: 0, y: 0, width: 1440, height: 1200 } });
  await p.screenshot({ path: S + '/shots/n-full.png', fullPage: true });

  console.log('--- behaviour ---');
  await p.hover('.sf-slider'); await p.waitForTimeout(400);
  ok('slider arrows appear on hover', await p.evaluate(() => getComputedStyle(document.querySelector('.sf-slider-arrow.is-next')).opacity) === '1');
  await p.screenshot({ path: S + '/shots/n-hero-hover.png', clip: { x: 0, y: 190, width: 1440, height: 660 } });
  const firstTitle = await p.textContent('.carousel-item.active .sf-slide-title');
  await p.click('.sf-slider-arrow.is-next'); await p.waitForTimeout(1000);
  ok('next arrow changes slide', (await p.textContent('.carousel-item.active .sf-slide-title')) !== firstTitle);
  ok('dot follows slide', await p.evaluate(() => [...document.querySelectorAll('.sf-slider-dots button')].findIndex(b => b.classList.contains('active'))) === 1);
  await p.mouse.move(5, 870);

  await p.click('.sf-browse-btn'); await p.waitForTimeout(400);
  const bm = await p.evaluate(() => { const r = document.querySelector('.sf-browse-menu').getBoundingClientRect(); return [r.left, r.top, r.width].map(Math.round); });
  ok('browse panel position matches 12,207 w474', Math.abs(bm[0] - 12) <= 2 && Math.abs(bm[1] - 207) <= 2 && Math.abs(bm[2] - 474) <= 2, bm.join(','));
  const bi = await p.evaluate(() => { const r = document.querySelector('.sf-browse-item').getBoundingClientRect(); return [r.width, r.height].map(Math.round); });
  ok('browse item 204x50', Math.abs(bi[0] - 204) <= 2 && bi[1] === 50, bi.join('x'));
  ok('caret flips when open', await p.evaluate(() => getComputedStyle(document.querySelector('.sf-browse-caret')).transform !== 'none'));
  await p.screenshot({ path: S + '/shots/n-browse.png', clip: { x: 0, y: 0, width: 1440, height: 760 } });
  await p.click('.sf-browse-btn'); await p.waitForTimeout(200);

  await p.hover('.sf-action:nth-child(2)'); await p.waitForTimeout(400);
  ok('account panel opens on hover', await p.evaluate(() => getComputedStyle(document.querySelector('.sf-account-panel')).visibility) === 'visible');
  await p.screenshot({ path: S + '/shots/n-account-guest.png', clip: { x: 760, y: 0, width: 680, height: 520 } });
  await p.mouse.move(5, 870); await p.waitForTimeout(350);
  ok('account panel closes after leaving', await p.evaluate(() => getComputedStyle(document.querySelector('.sf-account-panel')).visibility) === 'hidden');

  await p.fill('#searchInput', 'Cin'); await p.waitForTimeout(800);
  ok('search suggestions still work', await p.locator('#suggestionsDropdown .suggestion-item').count() > 0);
  await p.fill('#searchInput', '');

  await p.locator('.sf-tab[data-category]:not([data-category=all])').first().click(); await p.waitForTimeout(150);
  const tabInfo = await p.evaluate(() => { const active = document.querySelector('.sf-tab.is-active').dataset.category; const vis = [...document.querySelectorAll('#sfPopularGrid > [data-category]')].filter(i => !i.hidden); return { active, n: vis.length, same: vis.every(i => i.dataset.category === active) }; });
  ok('category tab filters products', tabInfo.n > 0 && tabInfo.same, JSON.stringify(tabInfo));
  await p.click('.sf-tab[data-category=all]'); await p.waitForTimeout(100);
  ok('All tab shows 10 products', await p.evaluate(() => [...document.querySelectorAll('#sfPopularGrid > [data-category]')].filter(i => !i.hidden).length) === 10);
  await p.locator('#sfPopularGrid .sf-card').first().scrollIntoViewIfNeeded();
  await p.locator('#sfPopularGrid .sf-card').first().hover(); await p.waitForTimeout(400);
  ok('card actions appear on hover', await p.evaluate(() => getComputedStyle(document.querySelector('#sfPopularGrid .sf-card-actions')).visibility) === 'visible');
  await p.evaluate(() => window.scrollTo(0, 700)); await p.waitForTimeout(300);
  ok('nav stays fixed with shadow on scroll', await p.evaluate(() => { const n = document.getElementById('sfNav'); return n.getBoundingClientRect().top === 0 && n.classList.contains('is-stuck'); }));
  await p.screenshot({ path: S + '/shots/n-sticky.png' });

  // Customer flow
  await p.goto(B + '/login', { waitUntil: 'networkidle' });
  await p.fill('input[name=email]', 'buyer@example.com'); await p.fill('input[name=password]', 'Sup3r-Secret-Pass!'); await p.click('.sf-auth-form button[type=submit]'); await p.waitForLoadState('networkidle');
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  await p.locator('#sfPopularGrid .sf-add').first().click(); await p.waitForSelector('#toast-container .toast');
  ok('Add button adds to cart and shows count', parseInt(await p.textContent('#cartCount')) >= 1, 'count=' + (await p.textContent('#cartCount')).trim());
  await p.hover('.sf-action:nth-child(1)'); await p.waitForTimeout(400);
  const cp = await p.evaluate(() => { const e = document.querySelector('.sf-cart-panel'); const r = e.getBoundingClientRect(); return { v: getComputedStyle(e).visibility, w: Math.round(r.width), items: e.querySelectorAll('.sf-cart-item').length, total: e.querySelector('.sf-cart-total strong')?.textContent.trim() }; });
  ok('cart panel opens on hover with items and total', cp.v === 'visible' && cp.w === 320 && cp.items > 0 && !!cp.total, JSON.stringify(cp));
  await p.screenshot({ path: S + '/shots/n-cart-panel.png', clip: { x: 760, y: 0, width: 680, height: 520 } });
  await p.locator('.sf-cart-panel .sf-cart-btn.is-solid').click(); await p.waitForLoadState('networkidle');
  ok('Checkout button opens checkout', p.url().endsWith('/cart/checkout'), p.url().replace(B, ''));
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  await p.hover('.sf-action:nth-child(1)'); await p.waitForTimeout(300);
  await p.locator('.sf-cart-remove').first().click(); await p.waitForLoadState('networkidle');
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  await p.hover('.sf-action:nth-child(2)'); await p.waitForTimeout(400);
  await p.screenshot({ path: S + '/shots/n-account.png', clip: { x: 760, y: 0, width: 680, height: 520 } });
  for (const path of ['/search', '/product/1', '/categories/list', '/category/cinnamon', '/cart', '/my-orders', '/my-profile']) {
    const r = await p.goto(B + path, { waitUntil: 'networkidle' });
    ok('page ' + path, r.status() === 200 && await overflow(p) <= 0, 'status=' + r.status() + ' overflow=' + await overflow(p));
  }

  // Footer
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  await p.locator('.sf-footer').screenshot({ path: S + '/shots/n-footer.png' });
  ok('social icons clear of WhatsApp', await p.evaluate(() => { window.scrollTo(0, document.body.scrollHeight); const a = document.querySelector('.sf-socials').getBoundingClientRect(), b = document.querySelector('.whatsapp-button').getBoundingClientRect(); return !(a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top); }));

  // Mobile
  const mctx = await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 });
  const m = await mctx.newPage(); m.setDefaultTimeout(10000); watch(m, 'mobile');
  for (const w of [320, 390, 768, 1024, 1280]) { await m.setViewportSize({ width: w, height: 844 }); await m.goto(B + '/', { waitUntil: 'networkidle' }); ok('width ' + w + ' no sideways scroll', await overflow(m) <= 0, String(await overflow(m))); }
  await m.setViewportSize({ width: 390, height: 844 }); await m.goto(B + '/', { waitUntil: 'networkidle' });
  const mr = await m.evaluate(() => { const g = s => { const r = document.querySelector(s).getBoundingClientRect(); return [r.left, r.top, r.width, r.height].map(Math.round).join(','); }; return { topbar: g('.sf-topbar'), row: g('.sf-header-row'), burger: g('.sf-burger'), slider: g('.sf-slider'), promo: g('.sf-promo') }; });
  console.log('mobile geometry (reference slider 12,158,366,350 and promo width 366):', JSON.stringify(mr));
  await m.screenshot({ path: S + '/shots/n-mobile.png' });
  await m.tap('.sf-burger'); await m.waitForTimeout(450);
  ok('mobile menu opens', await m.locator('#sfMobileMenu.show').count() === 1);
  await m.screenshot({ path: S + '/shots/n-mobile-menu.png' });
  await m.tap('#sfMobileMenu .btn-close'); await m.waitForTimeout(450);
  await m.locator('#sfPopularGrid').scrollIntoViewIfNeeded(); await m.waitForTimeout(300);
  await m.screenshot({ path: S + '/shots/n-mobile-products.png' });
  console.log('Errors seen: ' + (errs.size ? '\n  ' + [...errs].join('\n  ') : 'none'));
  await br.close();
})().catch(e => { console.error('SCRIPT ERROR', e.message.split('\n').slice(0, 4).join(' | ').slice(0, 400)); process.exit(1); });
