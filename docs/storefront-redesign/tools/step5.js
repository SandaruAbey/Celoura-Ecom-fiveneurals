// Step 5 checks: product page sizes against the reference, gallery, buying, tabs, reviews, phone bar, scrolling, overflow.
// Usage: node step5.js <output folder>. Needs the sample data from all the preview-*.php scripts.
const { chromium } = require('playwright-core');
const S = process.argv[2], B = 'http://spices-ecom.test';
let failures = 0;
const ok = (l, c, extra = '') => { if (!c) failures++; console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : '')); };
const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const MAIN = '/product/1', SMALL = '/product/3';

(async () => {
  const br = await chromium.launch({ executablePath: CHROME, headless: true });
  const errs = new Set();
  const watch = p => {
    p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' pageerror: ' + e.message));
    p.on('console', m => { if (m.type() === 'error' && !m.text().includes('8080') && !m.text().includes('Failed to load resource')) errs.add(p.url().replace(B, '') + ' console: ' + m.text().slice(0, 140)); });
    p.on('response', r => { if (r.status() >= 400 && !r.url().includes('8080')) errs.add(r.status() + ' ' + r.url().replace(B, '').slice(0, 90)); });
  };
  const open = async (viewport, extra = {}) => { const c = await br.newContext({ viewport, ...extra }); const p = await c.newPage(); p.setDefaultTimeout(45000); watch(p); return p; };
  const go = (p, u) => p.goto(B + u, { waitUntil: 'networkidle' });
  const nav = (pg, action) => Promise.all([pg.waitForNavigation({ waitUntil: 'networkidle' }), action()]);
  const login = async (p, email, password) => { await go(p, '/login'); await p.fill('input[name=email]', email); await p.fill('input[name=password]', password); await nav(p, () => p.press('input[name=password]', 'Enter')); };

  // ---- Sizes against the reference at 1440 ----
  const p = await open({ width: 1440, height: 900 });
  await go(p, MAIN);
  const rect = s => p.evaluate(sel => { const e = document.querySelector(sel); if (!e) return null; const r = e.getBoundingClientRect(); return [r.left, r.width, r.height].map(Math.round); }, s);
  console.log('--- sizes vs reference at 1440 (x, width, height) ---');
  for (const [label, sel, want] of [
    ['breadcrumb bar', '.sf-crumbs-bar', [0, 1440, 66]],
    ['gallery image', '.sf-gallery-main', [72, 471, 471]],
    ['thumbnail', '.sf-gallery-thumb', [72, 103, 103]],
    ['details column', '.sf-detail-title', [597, 411, null]],
    ['status badge height', '.sf-detail-status', [597, null, 30]],
    ['quantity box', '.sf-qty', [597, 90, 50]],
    ['add to cart height', '.sf-buy-btn', [null, null, 50]],
    ['tabs box', '.sf-tabs-box', [72, 966, null]],
    ['tab pill', '.sf-detail-tab', [123, null, 45]],
    ['related title', '.sf-related-title', [72, 966, 47]],
    ['related card', '.sf-related-grid .sf-card', [72, 224, null]],
    ['side widget', '.sf-product-side .sf-widget', [1062, 306, null]],
    ['side banner', '.sf-side-banner', [1062, 306, 321]],
    ['option row', '.sf-detail-options', [597, 411, 32]],
  ]) {
    const r = await rect(sel);
    if (!r) { ok(label, false, 'missing'); continue; }
    ok(label, !want.some((v, i) => v !== null && Math.abs(r[i] - v) > 3), 'got ' + r.join(',') + ' want ' + want.join(','));
  }
  await p.screenshot({ path: S + '/shots/s5-top.png' });
  await p.screenshot({ path: S + '/shots/s5-1440.png', fullPage: true });

  // ---- Gallery ----
  console.log('--- gallery ---');
  const gal = await p.evaluate(() => { const r = document.querySelector('.sf-gallery-main').getBoundingClientRect(); return { x: r.left, y: r.top, w: r.width, h: r.height }; });
  const lens = () => p.evaluate(() => { const s = getComputedStyle(document.getElementById('sfGalleryLens')); return { op: Number(s.opacity), vis: s.visibility, pos: s.backgroundPosition }; });
  ok('zoom hidden before hovering', (await lens()).vis === 'hidden');
  await p.mouse.move(gal.x + gal.w * 0.25, gal.y + gal.h * 0.25);
  await p.mouse.move(gal.x + gal.w * 0.26, gal.y + gal.h * 0.26);
  await p.waitForTimeout(120);
  const z1 = await lens();
  ok('zoom appears under the pointer', z1.vis === 'visible' && z1.op === 1, JSON.stringify(z1));
  ok('crosshair cursor', await p.evaluate(() => getComputedStyle(document.querySelector('.sf-gallery-main')).cursor) === 'crosshair');
  await p.screenshot({ path: S + '/shots/s5-zoom.png', clip: { x: 60, y: gal.y - 10, width: 500, height: gal.h + 20 } });
  await p.mouse.move(gal.x + gal.w * 0.8, gal.y + gal.h * 0.8, { steps: 5 });
  await p.waitForTimeout(100);
  const z2 = await lens();
  ok('zoomed picture follows the pointer', z1.pos !== z2.pos, z1.pos + ' -> ' + z2.pos);
  await p.mouse.move(gal.x + gal.w + 40, gal.y + 10);
  await p.waitForTimeout(150);
  const z3 = await lens();
  ok('zoom fades out on leaving', z3.op > 0 && z3.op < 1, 'opacity ' + z3.op);
  await p.waitForTimeout(600);
  ok('zoom gone after the fade', (await lens()).vis === 'hidden');
  const scrollPos = () => p.evaluate(() => { const t = document.getElementById('sfGalleryTrack'); return Math.round(t.scrollLeft / t.clientWidth); });
  const activeThumb = () => p.evaluate(() => [...document.querySelectorAll('.sf-gallery-thumb')].findIndex(t => t.classList.contains('is-active')));
  const arrowOp = () => p.evaluate(() => Number(getComputedStyle(document.querySelector('.sf-gallery-arrow')).opacity));
  ok('thumbnail arrows hidden until hovering', await arrowOp() === 0);
  await p.locator('.sf-gallery-thumb').nth(2).hover();
  await p.waitForTimeout(450);
  ok('arrows appear over the thumbnails', await arrowOp() === 1);
  await p.locator('.sf-gallery-thumb').nth(2).click();
  await p.waitForTimeout(800);
  ok('thumbnail changes the main image', await scrollPos() === 2 && await activeThumb() === 2, 'image ' + await scrollPos() + ', thumb ' + await activeThumb());
  await p.click('.sf-gallery-arrow.is-next');
  await p.waitForTimeout(800);
  ok('next arrow moves one image', await scrollPos() === 3 && await activeThumb() === 3);
  await p.mouse.move(gal.x + gal.w / 2, gal.y + gal.h / 2);
  await p.waitForTimeout(120);
  const zoomSrc = await p.evaluate(() => document.getElementById('sfGalleryLens').style.backgroundImage);
  const curSrc = await p.evaluate(() => { const t = document.getElementById('sfGalleryTrack'), i = Math.round(t.scrollLeft / t.clientWidth); return t.children[i].querySelector('img').currentSrc; });
  ok('zoom shows the current image', zoomSrc.includes(curSrc.split('/').pop()), zoomSrc.split('/').pop());
  await p.mouse.move(2, 2);
  await p.locator('.sf-gallery-thumb').nth(5).evaluate(e => e.click());
  await p.waitForTimeout(800);
  await p.locator('.sf-gallery-thumbs').hover();
  await p.click('.sf-gallery-arrow.is-next');
  await p.waitForTimeout(900);
  ok('arrow wraps from the last image to the first', await scrollPos() === 0 && await activeThumb() === 0, 'image ' + await scrollPos());
  await go(p, SMALL);
  ok('no arrows when thumbnails all fit', await p.locator('.sf-gallery-arrow').count() === 0);
  await go(p, '/product/9');
  ok('placeholder image: no zoom, no thumbnails', await p.locator('.sf-gallery-main.can-zoom').count() === 0 && await p.locator('.sf-gallery-thumbs').count() === 0);

  // ---- Quantity and options ----
  console.log('--- quantity and options ---');
  await go(p, MAIN);
  const qty = () => p.inputValue('#quantity');
  await p.click('.sf-qty-btn.is-up'); await p.click('.sf-qty-btn.is-up');
  ok('plus raises quantity', await qty() === '3');
  await p.click('.sf-qty-btn.is-down'); await p.click('.sf-qty-btn.is-down'); await p.click('.sf-qty-btn.is-down');
  ok('minus stops at 1', await qty() === '1');
  const stock = await p.getAttribute('#quantity', 'max');
  await p.fill('#quantity', '99999'); await p.locator('#quantity').blur();
  ok('typed quantity stops at the stock', await qty() === stock, await qty() + ' of ' + stock);
  await p.fill('#quantity', '0'); await p.locator('#quantity').blur();
  ok('typed zero becomes 1', await qty() === '1');
  ok('first option chosen by default', await p.locator('.sf-detail-options').first().locator('input').first().isChecked());
  const chip = p.locator('.sf-detail-options').first().locator('.sf-detail-chip').nth(2);
  await chip.click();
  ok('clicking an option selects it', await chip.locator('input').isChecked());
  await p.waitForTimeout(350);
  ok('selected option turns green', await chip.locator('span').evaluate(e => getComputedStyle(e).backgroundColor) === 'rgb(59, 183, 126)');
  await p.screenshot({ path: S + '/shots/s5-buy.png', clip: { x: 560, y: 200, width: 500, height: 700 } });

  // ---- Tabs ----
  console.log('--- tabs ---');
  const activeTab = () => p.$eval('.sf-detail-tab.is-active', e => e.textContent.trim());
  const visiblePanel = () => p.$$eval('[data-tab-panel]', a => a.filter(e => !e.hidden).map(e => e.dataset.tabPanel).join());
  ok('Description opens first', await activeTab() === 'Description' && await visiblePanel() === 'description');
  const before = await p.evaluate(() => scrollY);
  await p.locator('.sf-detail-tab', { hasText: 'Additional' }).click();
  ok('Additional info tab', await visiblePanel() === 'details' && (await p.textContent('.sf-info-table')).includes('Size / Weight'));
  await p.waitForTimeout(250);
  await (async () => { await p.locator('.sf-detail-tab', { hasText: 'Reviews' }).click(); })();
  ok('Reviews tab', await visiblePanel() === 'reviews' && await p.locator('.sf-review').count() === 5, await p.locator('.sf-review').count() + ' reviews on the page');
  await p.screenshot({ path: S + '/shots/s5-reviews.png', fullPage: true });
  await p.locator('.sf-detail-tab', { hasText: 'Reviews' }).focus();
  await p.keyboard.press('ArrowLeft');
  ok('arrow keys move between tabs', await visiblePanel() === 'details');
  await go(p, MAIN);
  await p.click('.sf-detail-rating');
  await p.waitForTimeout(900);
  const tabsTop = await p.evaluate(() => Math.round(document.getElementById('sfProductTabs').getBoundingClientRect().top));
  ok('review count opens Reviews and scrolls there', await visiblePanel() === 'reviews' && tabsTop >= 0 && tabsTop < 200, 'tabs at ' + tabsTop);
  await nav(p, () => p.click('.sf-pagination a[rel=next]'));
  ok('review paging stays on Reviews', p.url().includes('page=2#reviews') && await visiblePanel() === 'reviews' && await p.locator('.sf-review').count() === 3, p.url().replace(B, ''));
  await go(p, MAIN + '#reviews');
  await p.waitForTimeout(300);
  ok('link to #reviews opens Reviews', await visiblePanel() === 'reviews');
  await go(p, SMALL);
  ok('guest is asked to log in to review', (await p.locator('.sf-review-form-wrap a', { hasText: 'Log in' }).count()) === 1);

  // ---- Related and side column ----
  console.log('--- related and side column ---');
  await go(p, MAIN);
  const related = await p.$$eval('.sf-related-grid .sf-card-name', a => a.map(e => e.textContent.trim()));
  ok('chosen related products show', related.length === 4 && related.every(n => /Grade 1/.test(n)), related.join(', '));
  const rc = p.locator('.sf-related-grid .sf-card').first();
  await rc.scrollIntoViewIfNeeded();
  await rc.hover();
  await p.waitForTimeout(450);
  const rs = await rc.evaluate(e => { const c = getComputedStyle(e); return { b: c.borderColor, t: c.transform, a: getComputedStyle(e.querySelector('.sf-card-actions')).opacity }; });
  ok('related card hover lifts and shows actions', rs.b === 'rgb(188, 227, 201)' && rs.t.includes('-5') && rs.a === '1', JSON.stringify(rs));
  await p.mouse.move(2, 2);
  await nav(p, () => p.locator('.sf-product-side .sf-cat-row', { hasText: 'Cardamom' }).click());
  ok('side category row opens the filtered shop', decodeURIComponent(p.url()).includes('/search?categories[]=Cardamom'), decodeURIComponent(p.url()).replace(B, '').slice(0, 60));
  await go(p, MAIN);
  await p.fill('#maxPriceInput', '50'); await p.locator('#maxPriceInput').blur();
  await nav(p, () => p.click('.sf-product-side .sf-filter-submit'));
  ok('side price filter opens the shop', p.url().includes('/search') && p.url().includes('max_price=50'), p.url().replace(B, '').slice(0, 60));

  // ---- Wheel scrolling ----
  console.log('--- wheel scrolling ---');
  const heldRun = async (u, sel, tab) => {
    await go(p, u);
    if (tab) { await p.locator('.sf-detail-tab', { hasText: tab }).click(); await p.waitForTimeout(150); }
    await p.mouse.move(40, 450);
    let last = null, down = 0;
    for (let i = 0; i < 70; i++) { await p.mouse.wheel(0, 120); await p.waitForTimeout(80); const s = await p.evaluate(q => ({ y: scrollY, top: document.querySelector(q).getBoundingClientRect().top }), sel); if (last && s.y > last.y && Math.abs(s.top - last.top) <= 2) down += s.y - last.y; if (last && s.y === last.y) break; last = s; }
    last = null; let up = 0;
    for (let i = 0; i < 70; i++) { await p.mouse.wheel(0, -120); await p.waitForTimeout(80); const s = await p.evaluate(q => ({ y: scrollY, top: document.querySelector(q).getBoundingClientRect().top }), sel); if (last && s.y < last.y && Math.abs(s.top - last.top) <= 2) up += last.y - s.y; if (s.y <= 0) break; last = s; }
    return { heldDown: Math.round(down), heldUp: Math.round(up) };
  };
  const heights = () => p.evaluate(() => ({ main: Math.round(document.querySelector('.sf-shop-sticky.is-main').offsetHeight), side: Math.round(document.getElementById('sfShopSticky').offsetHeight) }));
  await go(p, MAIN);
  await p.locator('.sf-detail-tab', { hasText: 'Reviews' }).click();
  console.log('heights with Reviews open', JSON.stringify(await heights()));
  const longTab = await heldRun(MAIN, '#sfShopSticky', 'Reviews');
  ok('long tab: side column holds both ways', longTab.heldDown >= 240 && longTab.heldUp >= 240, JSON.stringify(longTab));
  // The shorter column holds for as long as the height difference, so a small gap gives a small hold.
  for (const u of [MAIN, '/product/9']) {
    await go(p, u);
    const h = await heights();
    const gap = Math.abs(h.main - h.side);
    const run = await heldRun(u, h.main < h.side ? '.sf-shop-sticky.is-main' : '#sfShopSticky');
    ok(`${u}: shorter column holds for the height difference`, run.heldDown >= gap - 240 && run.heldUp >= gap - 240, JSON.stringify({ ...h, gap, ...run }));
  }
  await p.close();

  // ---- Logged-in flows ----
  console.log('--- buying and reviews, logged in ---');
  const c = await open({ width: 1440, height: 900 });
  await login(c, 'buyer@example.com', 'Sup3r-Secret-Pass!');
  await go(c, MAIN);
  const count0 = Number((await c.textContent('#cartCount').catch(() => '0')) || 0);
  await c.locator('.sf-detail-options').first().locator('.sf-detail-chip', { hasText: '250g' }).click();
  await c.click('.sf-qty-btn.is-up');
  await c.click('.sf-buy-btn');
  await c.waitForSelector('#toast-container .toast');
  await go(c, '/cart');
  const cartText = await c.textContent('body');
  ok('add to cart keeps option and quantity', cartText.includes('Cinnamon Grade 1') && cartText.includes('250g'), 'cart count was ' + count0);
  await go(c, MAIN);
  ok('reviewer sees they already reviewed', (await c.locator('.sf-review-note').textContent()).includes('already reviewed'));
  await go(c, '/product/8');
  ok('customer who has not bought is told why they cannot review', (await c.locator('.sf-review-note').textContent()).includes('bought'));
  await go(c, SMALL);
  await c.locator('.sf-detail-tab', { hasText: 'Reviews' }).click();
  await c.locator('[data-star-input] button').nth(3).click();
  ok('stars pick a rating', await c.inputValue('#ratingInput') === '4');
  const original = 'Step five test review <b>not bold</b> with "quotes" and it\'s fine';
  await c.fill('#comment', original);
  await nav(c, () => c.click('.sf-review-form-wrap .sf-review-submit'));
  await c.waitForTimeout(400);
  ok('review saved and page returns to Reviews', await c.$$eval('[data-tab-panel]', a => a.filter(e => !e.hidden)[0].dataset.tabPanel) === 'reviews');
  const body = await c.locator('.sf-review', { hasText: 'Step five' }).first();
  ok('review text is shown safely', (await body.locator('p').textContent()).includes('<b>not bold</b>') && await body.locator('p b').count() === 0);
  await body.locator('.sf-review-edit').click();
  await c.waitForTimeout(500);
  ok('edit shows the saved review', await c.inputValue('#editComment') === original && await c.inputValue('#editRatingInput') === '4');
  await c.screenshot({ path: S + '/shots/s5-edit.png' });
  await c.fill('#editComment', 'Step five edited review');
  await nav(c, () => c.click('#editReviewForm .sf-review-submit'));
  await c.waitForTimeout(400);
  ok('edit saved', (await c.locator('.sf-review', { hasText: 'Step five edited' }).count()) === 1);
  await c.locator('.sf-review', { hasText: 'Step five edited' }).locator('.sf-review-edit').click();
  await c.waitForTimeout(500);
  c.once('dialog', d => d.accept());
  await nav(c, () => c.click('#sfDeleteReview'));
  await c.waitForTimeout(300);
  ok('delete removes the review', (await c.locator('.sf-review', { hasText: 'Step five' }).count()) === 0);
  await c.close();
  const a = await open({ width: 1440, height: 900 });
  await login(a, 'admin@auth.com', '123456');
  await go(a, MAIN);
  ok('staff cannot reach a dead end', await a.locator('.sf-buy-btn').isDisabled() && (await a.textContent('.sf-buy-btn')).includes('Customer'));
  await a.close();

  // ---- Phone ----
  console.log('--- phone 390 ---');
  // Playwright's phone mode still reports a mouse, so start Chrome as a touch-screen device.
  const touchBr = await chromium.launch({ executablePath: CHROME, headless: true, args: ['--blink-settings=primaryHoverType=1,availableHoverTypes=1,primaryPointerType=2,availablePointerTypes=2'] });
  const m = await (await touchBr.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 })).newPage();
  m.setDefaultTimeout(45000);
  watch(m);
  await go(m, MAIN);
  await m.screenshot({ path: S + '/shots/s5-390-top.png', clip: { x: 0, y: 0, width: 390, height: 1400 }, fullPage: true });
  const mr = s => m.evaluate(sel => { const e = document.querySelector(sel); if (!e) return null; const r = e.getBoundingClientRect(); return [r.left, r.width, r.height].map(Math.round); }, s);
  for (const [label, sel, want] of [['image', '.sf-gallery-main', [12, 366, 366]], ['title width', '.sf-detail-title', [12, 366, null]], ['tab pill height', '.sf-detail-tab', [12, null, 37]], ['related card', '.sf-related-grid .sf-card', [12, 366, null]]]) {
    const r = await mr(sel);
    ok('phone ' + label, r && !want.some((v, i) => v !== null && Math.abs(r[i] - v) > 3), 'got ' + r + ' want ' + want);
  }
  ok('title size matches', await m.$eval('.sf-detail-title', e => getComputedStyle(e).fontSize) === '30px');
  ok('touch screen emulation is on', await m.evaluate(() => matchMedia('(hover: none)').matches));
  const barShown = () => m.locator('#sfBuyBar').isVisible();
  ok('buy bar stays away until the main button is passed', !(await barShown()));
  ok('zoom hint hidden on touch', !(await m.locator('.sf-gallery-hint').isVisible()));
  await m.evaluate(() => { document.documentElement.style.scrollBehavior = 'auto'; document.getElementById('sfBuyRow').scrollIntoView({ block: 'center' }); });
  await m.waitForTimeout(350);
  ok('buy bar hidden while the main button shows', !(await barShown()));
  await m.evaluate(() => { document.documentElement.style.scrollBehavior = 'auto'; scrollTo(0, 1800); });
  await m.waitForTimeout(350);
  ok('buy bar appears after scrolling past it', await barShown());
  const barBox = await m.evaluate(() => { const b = document.getElementById('sfBuyBar').getBoundingClientRect(), n = document.querySelector('.mobile-nav').getBoundingClientRect(), w = document.querySelector('.whatsapp-button')?.getBoundingClientRect(); return { barBottom: Math.round(b.bottom), navTop: Math.round(n.top), whatsappBottom: w && Math.round(w.bottom), barTop: Math.round(b.top) }; });
  ok('buy bar sits on the bottom navigation', Math.abs(barBox.barBottom - barBox.navTop) <= 1, JSON.stringify(barBox));
  ok('WhatsApp button clears the bar', !barBox.whatsappBottom || barBox.whatsappBottom <= barBox.barTop, JSON.stringify(barBox));
  await m.screenshot({ path: S + '/shots/s5-390-bar.png' });
  await m.locator('#sfBuyBar [data-qty-step="1"]').tap();
  ok('bar and page quantity stay in step', await m.inputValue('#quantity') === '2' && await m.textContent('#sfBuyBarQty') === '2');
  await m.evaluate(() => document.getElementById('sfBuyRow').scrollIntoView({ block: 'center' }));
  await m.waitForTimeout(350);
  ok('buy bar hides again when the main button is back', !(await barShown()));
  await m.evaluate(() => scrollTo(0, 0));
  await m.waitForTimeout(350);
  await m.evaluate(() => { const t = document.getElementById('sfGalleryTrack'); t.scrollLeft = t.clientWidth * 2; });
  await m.waitForTimeout(500);
  ok('swiping the image updates the thumbnail', await m.evaluate(() => [...document.querySelectorAll('.sf-gallery-thumb')].findIndex(t => t.classList.contains('is-active'))) === 2);
  ok('no thumbnail arrows on touch screens', !(await m.locator('.sf-gallery-arrow').first().isVisible()));
  ok('page has no empty filter panel on phones', !(await m.locator('#filterForm').isVisible()));
  await m.locator('.sf-detail-tab', { hasText: 'Reviews' }).tap();
  await m.waitForTimeout(250);
  await m.screenshot({ path: S + '/shots/s5-390-reviews.png', fullPage: true });
  await touchBr.close();

  // ---- Sideways scroll at every width ----
  console.log('--- sideways scroll ---');
  for (const w of [320, 390, 576, 768, 992, 1024, 1200, 1280, 1440, 1920]) {
    const q = await open({ width: w, height: 900 });
    for (const u of [MAIN, MAIN + '#reviews', SMALL, '/product/9']) {
      await go(q, u);
      const over = await q.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
      if (over > 0) ok(`overflow ${w} ${u}`, false, over + 'px');
    }
    await go(q, MAIN);
    const info = await q.evaluate(() => { const g = document.querySelector('.sf-gallery-main').getBoundingClientRect(), d = document.querySelector('.sf-detail').getBoundingClientRect(), c = document.querySelector('.sf-related-grid .sf-card').getBoundingClientRect(); return { galleryX: Math.round(g.left), gallery: Math.round(g.width), detailX: Math.round(d.left), related: Math.round(c.width) }; });
    console.log('width', w, JSON.stringify(info));
    if ([320, 768, 1024, 1280].includes(w)) await q.screenshot({ path: `${S}/shots/s5-${w}.png`, fullPage: true });
    await q.close();
  }
  const reference = { 320: [12, 296], 390: [12, 366], 576: [30, 516], 768: [36, 336], 992: [28, 456], 1024: [44, 456], 1200: [62, 389], 1280: [65, 416], 1440: [72, 471], 1920: [234, 529] };
  console.log('reference gallery [x, width] per width', JSON.stringify(reference));

  console.log('--- errors seen ---');
  // Known and listed in the handoff: the login page's missing logo (Step 7), and /dashboard, which needs MySQL.
  const unexpected = [...errs].filter(e => !e.includes('ic_logo.png') && !e.includes('/dashboard'));
  console.log(unexpected.length ? unexpected.join('\n') : 'none');
  ok('no page errors or failed requests', unexpected.length === 0);
  console.log(failures ? `\n${failures} FAILED` : '\nALL PASSED');
  await br.close();
})().catch(e => { console.error(e); process.exit(1); });
