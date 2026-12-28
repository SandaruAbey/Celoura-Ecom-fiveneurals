// Step 8 phone checks, in touch mode: sideways scrolling, bottom bar, iPhone zoom on inputs, tap targets, covered content.
// Usage: node step8-phones.js <output folder> [chromium|webkit]
const pw = require('playwright-core');
const S = process.argv[2], ENGINE = process.argv[3] || 'chromium', B = 'http://spices-ecom.test';
const SIZES = [[320, 568], [360, 740], [390, 844], [430, 932], [844, 390]];
const GUEST = ['/', '/search', '/search?q=cinnamon', '/categories/list', '/product/3', '/about', '/contact', '/cart', '/login', '/register', '/forgot-password', '/send-verify-email/a@example.com', '/no-such-page'];
const CUSTOMER = ['/', '/product/1', '/cart', '/cart/checkout', '/my-profile', '/my-orders', '/my-profile?tab=address', '/my-profile?tab=details'];
let failures = 0;
const ok = (l, c, extra = '') => { if (!c) failures++; if (!c || process.env.VERBOSE) console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : '')); };

const inspect = page => page.evaluate(() => {
  const vw = document.documentElement.clientWidth;
  const label = e => e.tagName.toLowerCase() + (e.id ? '#' + e.id : '') + (typeof e.className === 'string' && e.className ? '.' + e.className.trim().split(/\s+/)[0] : '');
  const seen = e => { const r = e.getBoundingClientRect(), c = getComputedStyle(e); return r.width > 0 && r.height > 0 && c.visibility !== 'hidden' && c.display !== 'none'; };
  const inOffcanvas = e => e.closest('.offcanvas, .sf-panel, .dropdown-menu, .toast, .sf-buy-bar');
  const clipped = e => { for (let p = e.parentElement; p && p !== document.body; p = p.parentElement) { const o = getComputedStyle(p).overflowX; if (o !== 'visible') return true; } return false; };

  const wide = [...document.querySelectorAll('body *')].filter(e => seen(e) && !inOffcanvas(e) && !clipped(e) && !e.closest('svg') && getComputedStyle(e).position !== 'fixed' && e.getBoundingClientRect().right > vw + 1).slice(0, 6).map(label);
  const zoom = [...document.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=file]):not([type=range]), select, textarea')].filter(e => seen(e) && parseFloat(getComputedStyle(e).fontSize) < 16).map(e => label(e) + ' ' + getComputedStyle(e).fontSize);
  const nav = document.querySelector('.mobile-nav');
  const navItems = nav ? [...nav.querySelectorAll('.mobile-nav-item')] : [];
  const cut = navItems.filter(e => { const r = e.getBoundingClientRect(); const s = e.querySelector('span'); const t = s ? s.getBoundingClientRect() : r; return r.left < 0 || r.right > vw + 0.5 || t.left < 0 || t.right > vw + 0.5 || (! s.querySelector('[data-cart-badge]') && s.scrollWidth > s.clientWidth + 1 && getComputedStyle(s).display === 'block'); }).map(e => e.textContent.trim());
  const small = [...document.querySelectorAll('a, button, label, select, input:not([type=hidden])')].filter(e => {
    if (!seen(e) || inOffcanvas(e) || e.closest('.mobile-nav, .sf-footer, .sf-shop-crumbs, p') || e.classList.contains('visually-hidden') || e.closest('.sf-check, .sf-radio')) return false;
    const r = e.getBoundingClientRect();
    return r.top + scrollY > 0 && (r.width < 24 || r.height < 24);
  }).slice(0, 8).map(e => { const r = e.getBoundingClientRect(); return label(e) + ' ' + Math.round(r.width) + 'x' + Math.round(r.height); });
  return { sideways: document.documentElement.scrollWidth, vw, wide, zoom, cut, small, hasNav: !!nav && getComputedStyle(nav).display !== 'none' };
});

(async () => {
  const engine = pw[ENGINE];
  const opts = ENGINE === 'chromium' ? { executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true } : { headless: true };
  const br = await engine.launch(opts);
  const errs = new Set();
  const mobile = ENGINE === 'chromium' ? { isMobile: true } : {};

  const check = async (who, urls, w, h) => {
    const ctx = await br.newContext({ viewport: { width: w, height: h }, hasTouch: true, ...mobile });
    const p = await ctx.newPage(); p.setDefaultTimeout(45000);
    p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' ' + e.message.slice(0, 140)));
    p.on('response', r => { if (r.url().startsWith(B) && r.status() >= 400 && !/no-such|8080/.test(r.url())) errs.add(r.status() + ' ' + r.url().replace(B, '').slice(0, 80)); });
    if (who === 'customer') {
      await p.goto(B + '/login', { waitUntil: 'load' });
      await p.fill('#email', 'buyer@example.com');
      await p.fill('#password', 'Sup3r-Secret-Pass!');
      await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.tap('.sf-auth-form button[type=submit]')]);
    }
    for (const u of urls) {
      await p.goto(B + u, { waitUntil: 'load' });
      await p.waitForTimeout(150);
      const r = await inspect(p);
      const tag = `${ENGINE} ${who} ${w}x${h} ${u}`;
      ok(tag + ' no sideways scroll', r.sideways <= r.vw + 1, r.sideways + ' ' + r.wide.join(', '));
      ok(tag + ' inputs do not trigger iPhone zoom', r.zoom.length === 0, r.zoom.join(', '));
      if (r.hasNav) ok(tag + ' bottom bar fits', r.cut.length === 0, r.cut.join(', '));
      if (r.small.length && process.env.SMALL) console.log('INFO small ' + tag + ': ' + r.small.join(', '));
      // Nothing is left under the bottom bar at the very end of the page.
      if (r.hasNav) {
        const covered = await p.evaluate(async () => {
          window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'instant' });
          await new Promise(res => setTimeout(res, 120));
          const bar = document.querySelector('.mobile-nav').getBoundingClientRect();
          const footer = document.querySelector('.sf-footer');
          const last = [...footer.querySelectorAll('a, p, span')].filter(e => e.getBoundingClientRect().height > 0).pop();
          return { barTop: Math.round(bar.top), lastBottom: Math.round(last.getBoundingClientRect().bottom) };
        });
        ok(tag + ' end of page clear of the bottom bar', covered.lastBottom <= covered.barTop + 1, JSON.stringify(covered));
      }
      if (w === 320 || (w === 844 && u === '/')) await p.screenshot({ path: `${S}/shots/ph-${ENGINE}-${who}-${w}-${u.replace(/\W+/g, '_') || 'home'}.png` });
    }
    await ctx.close();
  };

  for (const [w, h] of SIZES) {
    await check('guest', GUEST, w, h);
    await check('customer', CUSTOMER, w, h);
  }

  // Real tapping through the phone menus and search, at one size.
  const ctx = await br.newContext({ viewport: { width: 390, height: 844 }, hasTouch: true, ...mobile });
  const p = await ctx.newPage(); p.setDefaultTimeout(45000);
  p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' ' + e.message.slice(0, 140)));
  await p.goto(B + '/', { waitUntil: 'load' });
  ok(ENGINE + ' burger icon can be seen', await p.$$eval('.sf-burger span', l => l.every(x => x.getBoundingClientRect().width === 24)));
  await p.tap('.sf-burger');
  await p.waitForTimeout(450);
  ok(ENGINE + ' burger opens the menu', await p.isVisible('.offcanvas.show'));
  await p.tap('.offcanvas.show [data-bs-dismiss="offcanvas"]');
  await p.waitForTimeout(450);
  ok(ENGINE + ' menu closes', !(await p.$('.offcanvas.show')));
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.tap('.mobile-nav-item:has-text("Categories")')]);
  ok(ENGINE + ' bottom bar: Categories', p.url().includes('/categories/list'));
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.tap('.mobile-nav-item:has-text("Search")')]);
  ok(ENGINE + ' bottom bar: Search', p.url().includes('/search'));
  await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.tap('.mobile-nav-item:has-text("Profile")')]);
  ok(ENGINE + ' bottom bar: Profile asks a guest to log in', p.url().endsWith('/login'));

  // Search suggestions: a dangerous product name stays plain text.
  const d = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  d.setDefaultTimeout(45000);
  await d.route('**/search/suggestions*', r => r.fulfill({ json: [{ type: 'product', name: '<img src=x onerror="window.sfHacked=1">Pepper', url: '/product/3', image: null, price: 10, discount_price: 5, currancy: 'AUD' }, { type: 'category', name: 'Spices', url: '/search' }, { type: 'suggestion', name: 'Salt', url: '/search?q=salt' }] }));
  await d.goto(B + '/', { waitUntil: 'load' });
  await d.fill('#searchInput', 'pep');
  await d.waitForSelector('.suggestion-item');
  await d.waitForTimeout(250);
  ok(ENGINE + ' suggestions show', (await d.$$('.suggestion-item')).length === 3);
  ok(ENGINE + ' a dangerous product name is only text', (await d.evaluate(() => !window.sfHacked)) && (await d.textContent('.suggestion-name')).includes('<img'));
  await d.screenshot({ path: `${S}/shots/ph-${ENGINE}-suggestions.png` });
  await d.press('#searchInput', 'ArrowDown');
  ok(ENGINE + ' arrow key moves through suggestions', (await d.$$('.suggestion-item.active')).length === 1);
  await Promise.all([d.waitForNavigation({ waitUntil: 'load' }), d.press('#searchInput', 'Enter')]);
  ok(ENGINE + ' Enter opens the chosen suggestion', d.url().endsWith('/product/3'));
  const stars = await d.evaluate(() => { const s = document.querySelector('.sf-stars'), f = s && getComputedStyle(s, '::before'); return f && [f.width, f.height, f.backgroundColor].join(' / '); });
  ok(ENGINE + ' stars are drawn', !!stars && stars.includes('68px'), String(stars));

  console.log('\nPage errors and failed requests:', errs.size ? '' : 'none');
  for (const x of errs) console.log('  ' + x);
  console.log(failures ? `\n${failures} FAILED` : '\nALL PASSED');
  await br.close();
})();
