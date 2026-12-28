// Step 6 checks: cart and checkout sizes against the reference, the full guest journey, Australian checkout, phone, overflow.
// Usage: node step6.js <output folder>. Needs the sample data from all the preview-*.php scripts.
const { chromium } = require('playwright-core');
const S = process.argv[2], B = 'http://spices-ecom.test';
let failures = 0;
const ok = (l, c, extra = '') => { if (!c) failures++; console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : '')); };
const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const SIMPLE = '/product/3', OPTIONS = '/product/1';

(async () => {
  const br = await chromium.launch({ executablePath: CHROME, headless: true });
  const errs = new Set();
  const watch = p => {
    p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' pageerror: ' + e.message));
    p.on('console', m => { if (m.type() === 'error' && !m.text().includes('8080') && !m.text().includes('Failed to load resource')) errs.add(p.url().replace(B, '') + ' console: ' + m.text().slice(0, 140)); });
    p.on('response', r => { if (r.status() >= 500 && !r.url().includes('8080') && !r.url().includes('/dashboard')) errs.add(r.status() + ' ' + r.url().replace(B, '').slice(0, 90)); });
  };
  const open = async (viewport, extra = {}) => { const c = await br.newContext({ viewport, ...extra }); const p = await c.newPage(); p.setDefaultTimeout(45000); watch(p); return p; };
  const go = (p, u) => p.goto(B + u, { waitUntil: 'networkidle' });
  const nav = (pg, action) => Promise.all([pg.waitForNavigation({ waitUntil: 'networkidle' }), action()]);
  const badge = p => p.$eval('#cartCount', e => (e.hidden ? 0 : Number(e.textContent)));
  const rectOf = (p, s) => p.evaluate(sel => { const e = [...document.querySelectorAll(sel)].find(x => x.getBoundingClientRect().width > 0); if (!e) return null; const r = e.getBoundingClientRect(); return [r.left, r.width, r.height].map(Math.round); }, s);
  const sizes = async (p, list) => { for (const [label, sel, want] of list) { const r = await rectOf(p, sel); if (!r) { ok(label, false, 'missing'); continue; } ok(label, !want.some((v, i) => v !== null && Math.abs(r[i] - v) > 3), 'got ' + r.join(',') + ' want ' + want.join(',')); } };

  // ---- The guest journey ----
  console.log('--- guest journey ---');
  const g = await open({ width: 1440, height: 900 });
  await go(g, '/search');
  ok('guest starts with an empty cart', await badge(g) === 0);
  await g.evaluate(() => { document.documentElement.style.scrollBehavior = 'auto'; scrollTo(0, 900); });
  await g.waitForTimeout(250);
  // A real mouse click on a centred button: Playwright's own click scrolls the page first, which hides the result.
  const addBox = await g.evaluate(() => { const button = document.querySelector('#sfShopGrid form[data-cart-action] button.sf-add'); button.scrollIntoView({ block: 'center' }); window.sfNotReloaded = true; const r = button.getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; });
  await g.waitForTimeout(300);
  const startUrl = g.url(), startY = await g.evaluate(() => scrollY);
  await g.mouse.click(addBox.x, addBox.y);
  await g.waitForSelector('#toast-container .toast');
  ok('Add works without logging in', await badge(g) === 1 && !g.url().includes('login'), 'cart shows ' + await badge(g));
  ok('Add keeps the shopper in place, with no reload', g.url() === startUrl && await g.evaluate(() => window.sfNotReloaded === true) && Math.abs(await g.evaluate(() => scrollY) - startY) < 5);
  ok('confirmation appears', (await g.textContent('#toast-container .toast')).includes('added to cart'));
  await g.screenshot({ path: S + '/shots/s6-added.png' });
  await g.evaluate(() => scrollTo(0, 0));
  await g.waitForTimeout(200);
  await g.locator('.sf-action').first().hover();
  await g.waitForTimeout(450);
  ok('mini cart updates without a reload', await g.locator('#sfMiniCart .sf-cart-item').count() === 1);
  await g.screenshot({ path: S + '/shots/s6-mini.png', clip: { x: 900, y: 0, width: 540, height: 460 } });
  await g.mouse.move(2, 500);

  await go(g, OPTIONS);
  await g.locator('.sf-detail-options').first().locator('.sf-detail-chip', { hasText: '250g' }).click();
  await g.click('.sf-qty-btn.is-up');
  await g.click('.sf-buy-btn');
  await g.waitForSelector('#toast-container .toast');
  ok('product page adds with option and quantity, staying on the page', await badge(g) === 2 && g.url().endsWith(OPTIONS));

  // cookie lasts, session does not matter
  const cookies = await g.context().cookies();
  const cartCookie = cookies.find(c => c.name === 'guest_cart');
  ok('cart cookie lasts about 30 days and is hidden from scripts', cartCookie && (cartCookie.expires - Date.now() / 1000) > 29 * 86400 && cartCookie.httpOnly);
  await g.context().clearCookies({ name: 'spices_ecom_session' }).catch(() => {});
  const fresh = await g.context().cookies();
  await g.context().clearCookies();
  await g.context().addCookies(fresh.filter(c => c.name === 'guest_cart'));
  await go(g, '/cart');
  ok('cart survives a new browser session', await g.locator('[data-cart-line]').count() === 2 && await badge(g) === 2);

  // ---- Cart page ----
  console.log('--- cart page ---');
  await sizes(g, [
    ['breadcrumb bar', '.sf-crumbs-bar', [0, 1440, 66]],
    ['title', '.sf-order-title', [12, 936, 58]],
    ['cart table', '.sf-cart-table', [12, 936, null]],
    ['table heading', '.sf-cart-table thead tr', [12, null, 60]],
    ['thumbnail', '.sf-cart-image img', [null, 120, 120]],
    ['quantity box', '.sf-cart-quantity .sf-qty', [null, 90, 50]],
    ['totals box', '.sf-cart-totals', [1002, 426, null]],
    ['checkout button', '.sf-cart-totals .sf-order-btn', [1027, 376, 47]],
    ['continue button height', '.sf-order-main .sf-order-btn', [12, null, 47]],
  ]);
  await g.screenshot({ path: S + '/shots/s6-cart.png', fullPage: true });
  const line = g.locator('[data-cart-line]').filter({ hasText: 'Cinnamon Grade 1' });
  ok('chosen option shows on the line', (await line.textContent()).includes('250g'));
  const lineTotal = () => line.locator('[data-line-total]').textContent();
  const before = await lineTotal(), totalBefore = await g.textContent('[data-cart-total]');
  await line.locator('[data-line-step="1"]').click();
  await g.waitForResponse(r => r.url().includes('/cart/update/'));
  await g.waitForTimeout(200);
  ok('changing quantity updates the line and total without reloading', await line.locator('[data-line-qty]').inputValue() === '3' && await lineTotal() !== before && await g.textContent('[data-cart-total]') !== totalBefore, before + ' -> ' + await lineTotal());
  await line.locator('[data-line-qty]').fill('99999');
  await line.locator('[data-line-qty]').blur();
  await g.waitForResponse(r => r.url().includes('/cart/update/'));
  await g.waitForTimeout(200);
  ok('typed quantity stops at the stock', await line.locator('[data-line-qty]').inputValue() === await line.locator('[data-line-qty]').getAttribute('max'));
  await line.locator('[data-line-qty]').fill('2');
  await line.locator('[data-line-qty]').blur();
  await g.waitForResponse(r => r.url().includes('/cart/update/'));
  await g.waitForTimeout(200);
  const hover = async (sel, prop) => { const h = g.locator(sel).first(); await h.hover(); await g.waitForTimeout(450); const v = await h.evaluate((e, k) => getComputedStyle(e)[k], prop); await g.mouse.move(2, 500); return v; };
  ok('button hover', await hover('.sf-cart-totals .sf-order-btn', 'backgroundColor') === 'rgb(253, 192, 64)');
  ok('product link hover', await hover('.sf-cart-product h6 a', 'color') === 'rgb(253, 192, 64)');
  await nav(g, () => g.locator('[data-cart-line]').last().locator('.sf-cart-remove-btn').click());
  ok('remove takes one line out', await g.locator('[data-cart-line]').count() === 1);
  ok('guest is told what happens next', (await g.textContent('.sf-cart-totals')).includes('log in or create an account'));

  // ---- Login merges and returns to checkout ----
  console.log('--- login at checkout ---');
  await nav(g, () => g.click('.sf-cart-totals .sf-order-btn'));
  ok('checkout asks a guest to log in', g.url().includes('/login'), g.url().replace(B, ''));
  await g.fill('input[name=email]', 'buyer@example.com');
  await g.fill('input[name=password]', 'Sup3r-Secret-Pass!');
  await nav(g, () => g.press('input[name=password]', 'Enter'));
  ok('login returns to checkout, not the home page', g.url().endsWith('/cart/checkout'), g.url().replace(B, ''));
  ok('guest cart arrived in the account', (await g.textContent('.sf-order-items')).length > 0 && await g.locator('.sf-order-items tr').count() >= 1);

  // ---- Checkout ----
  console.log('--- checkout page ---');
  await sizes(g, [
    ['title', '.sf-order-title', [12, null, 58]],
    ['field', '.sf-input', [12, 396, 64]],
    ['country field', '#country', [12, 396, 64]],
    ['order box', '.sf-order-box', [882, 546, null]],
    ['payment block', '.sf-choice-block:last-child', [882, 546, null]],
    ['place order height', '#placeOrderBtn', [882, null, 47]],
  ]);
  await g.screenshot({ path: S + '/shots/s6-checkout.png', fullPage: true });
  ok('Australia is chosen by default', await g.inputValue('#country') === 'AU');
  ok('Australian states offered', await g.locator('#stateSelect option', { hasText: 'Victoria' }).count() === 1 && await g.locator('#stateSelect').isVisible() && !(await g.locator('#stateText').isVisible()));
  await g.selectOption('#country', 'NZ');
  ok('other countries type their region', await g.locator('#stateText').isVisible() && !(await g.locator('#stateSelect').isVisible()));
  await g.selectOption('#country', 'AE');
  ok('postcode optional where not used', !(await g.$eval('#zip', e => e.required)));
  await g.selectOption('#country', 'AU');
  ok('postcode required in Australia', await g.$eval('#zip', e => e.required));
  ok('delivery chosen and included in the total', await g.locator('input[name=delivery_fee]:checked').count() === 1 && await g.textContent('#sfDeliveryAmount') !== '0.00', await g.textContent('#totalPrice'));

  // a server-side refusal keeps what was typed
  await g.fill('#first_name', 'Sam'); await g.fill('#last_name', 'Lee');
  await g.fill('#address', '1 George St'); await g.fill('#address_line2', 'Unit 4');
  await g.fill('#city', 'Sydney'); await g.selectOption('#stateSelect', 'NSW'); await g.fill('#zip', '2000');
  await g.fill('#phone', '+61 412 345 678');
  await g.$eval('#zip', e => { e.required = false; e.value = ''; });
  await nav(g, () => g.click('#placeOrderBtn'));
  ok('mistake keeps typed values and shows the message', await g.inputValue('#city') === 'Sydney' && await g.inputValue('#stateSelect') === 'NSW' && (await g.textContent('.sf-checkout-main')).includes('postcode'), await g.inputValue('#city'));
  await g.fill('#zip', '2000');
  await g.locator('.sf-radio', { hasText: /cash/i }).click();
  await nav(g, () => g.click('#placeOrderBtn'));
  ok('Australian order goes through', g.url().includes('/order/success/'), g.url().replace(B, ''));
  await g.close();

  // ---- Other visitors' carts stay private; merge adds up ----
  console.log('--- privacy ---');
  const a = await open({ width: 1280, height: 800 }), b = await open({ width: 1280, height: 800 });
  await go(a, SIMPLE);
  await a.click('.sf-buy-btn');
  await a.waitForSelector('#toast-container .toast');
  await go(b, '/cart');
  ok('another visitor does not see that cart', (await b.textContent('.sf-order-page')).includes('Your cart is empty') && await badge(b) === 0);
  await a.close(); await b.close();

  const s = await open({ width: 1440, height: 900 });
  await go(s, '/login');
  await s.fill('input[name=email]', 'admin@auth.com'); await s.fill('input[name=password]', '123456');
  await nav(s, () => s.press('input[name=password]', 'Enter'));
  await go(s, '/search');
  ok('staff get no Add form on cards', await s.locator('form[data-cart-action]').count() === 0);
  await s.close();

  // ---- Long cart: the totals box stays in reach while scrolling ----
  console.log('--- long cart scrolling ---');
  const l = await open({ width: 1440, height: 800 });
  await go(l, '/search');
  const addForms = l.locator('#sfShopGrid form[data-cart-action] button.sf-add');
  for (let i = 0; i < 7; i++) { await addForms.nth(i).click(); await l.waitForTimeout(350); }
  await go(l, '/cart');
  await l.screenshot({ path: S + '/shots/s6-cart-long.png', fullPage: true });
  await l.mouse.move(500, 400);
  const boxTop = () => l.evaluate(() => Math.round(document.querySelector('.sf-cart-totals').getBoundingClientRect().top));
  for (let i = 0; i < 5; i++) { await l.mouse.wheel(0, 120); await l.waitForTimeout(120); }
  const held1 = await boxTop();
  await l.mouse.wheel(0, 120); await l.waitForTimeout(200);
  const held2 = await boxTop();
  ok('totals box holds under the nav on a long cart', held1 === 100 && held2 === 100, held1 + ', ' + held2);
  await l.close();

  // ---- Empty cart ----
  const e = await open({ width: 1440, height: 900 });
  await go(e, '/cart');
  ok('empty cart has a way back to the shop', await e.locator('.sf-cart-empty-state a').count() === 1 && await e.locator('.sf-cart-totals').count() === 0);
  await e.screenshot({ path: S + '/shots/s6-empty.png' });
  await e.close();

  // ---- Logged-in nav stays on one line ----
  for (const w of [992, 1024, 1100, 1200]) {
    const n = await open({ width: w, height: 800 });
    await go(n, '/login');
    await n.fill('input[name=email]', 'buyer@example.com'); await n.fill('input[name=password]', 'Sup3r-Secret-Pass!');
    await nav(n, () => n.press('input[name=password]', 'Enter'));
    await go(n, '/');
    const st = await n.evaluate(() => { const r = document.getElementById('sfNav').getBoundingClientRect(); return { h: Math.round(r.height), over: document.documentElement.scrollWidth - document.documentElement.clientWidth }; });
    ok(`logged-in nav fits at ${w}`, st.h <= 75 && st.over <= 0, JSON.stringify(st));
    await n.close();
  }

  // ---- Phone ----
  console.log('--- phone 390 ---');
  const touchBr = await chromium.launch({ executablePath: CHROME, headless: true, args: ['--blink-settings=primaryHoverType=1,availableHoverTypes=1,primaryPointerType=2,availablePointerTypes=2'] });
  const m = await (await touchBr.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 })).newPage();
  m.setDefaultTimeout(45000); watch(m);
  await go(m, SIMPLE);
  await m.locator('.sf-buy-btn').tap();
  await m.waitForSelector('#toast-container .toast');
  ok('phone bottom navigation badge updates', await m.$eval('[data-cart-badge]:not(#cartCount)', e => !e.hidden && e.textContent.trim() === '1').catch(() => false));
  await go(m, '/search');
  await m.locator('#sfShopGrid form[data-cart-action] button.sf-add').first().tap();
  await m.waitForTimeout(800);
  await go(m, '/cart');
  await m.screenshot({ path: S + '/shots/s6-390-cart.png', fullPage: true });
  await sizesPhone(m);
  const qtyLine = m.locator('[data-cart-line]').first();
  await qtyLine.locator('[data-line-step="1"]').tap();
  await m.waitForResponse(r => r.url().includes('/cart/update/'));
  await m.waitForTimeout(200);
  ok('phone quantity buttons work', await qtyLine.locator('[data-line-qty]').inputValue() === '2');
  const priceParts = await m.$eval('.sf-cart-amount.is-total', el => el.children.length);
  ok('phone price stays together', priceParts === 1);
  await touchBr.close();

  // ---- Sideways scroll ----
  console.log('--- sideways scroll ---');
  for (const w of [320, 390, 576, 768, 992, 1024, 1200, 1280, 1440, 1920]) {
    const q = await open({ width: w, height: 900 });
    await go(q, SIMPLE);
    await q.locator('.sf-buy-btn').click();
    await q.waitForSelector('#toast-container .toast');
    await go(q, OPTIONS);
    await q.locator('.sf-buy-btn').click();
    await q.waitForTimeout(600);
    await go(q, '/cart');
    const over = await q.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    ok(`cart fits at ${w}`, over <= 0, over + 'px');
    if ([320, 768, 1024].includes(w)) await q.screenshot({ path: `${S}/shots/s6-cart-${w}.png`, fullPage: true });
    await q.goto(B + '/login', { waitUntil: 'networkidle' });
    await q.fill('input[name=email]', 'buyer@example.com'); await q.fill('input[name=password]', 'Sup3r-Secret-Pass!');
    await nav(q, () => q.press('input[name=password]', 'Enter'));
    await go(q, '/cart/checkout');
    const overC = await q.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    ok(`checkout fits at ${w}`, overC <= 0 && q.url().endsWith('/cart/checkout'), overC + 'px');
    if ([320, 768, 1024].includes(w)) await q.screenshot({ path: `${S}/shots/s6-checkout-${w}.png`, fullPage: true });
    await q.close();
  }

  console.log('--- errors seen ---');
  const unexpected = [...errs];
  console.log(unexpected.length ? unexpected.join('\n') : 'none');
  ok('no page errors or server failures', unexpected.length === 0);
  console.log(failures ? `\n${failures} FAILED` : '\nALL PASSED');
  await br.close();

  async function sizesPhone(page) {
    const r = await rectOf(page, '.sf-cart-table tbody tr');
    ok('phone cart line', r && Math.abs(r[0] - 12) <= 3 && Math.abs(r[1] - 366) <= 3, String(r));
    const i = await rectOf(page, '.sf-cart-image img');
    ok('phone thumbnail', i && Math.abs(i[1] - 180) <= 3, String(i));
  }
})().catch(e => { console.error(e); process.exit(1); });
