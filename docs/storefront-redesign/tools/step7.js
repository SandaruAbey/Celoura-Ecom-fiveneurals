// Step 7 checks: sizes against the reference, full customer journeys, behaviour, sideways scrolling.
// Usage: node step7.js <output folder>. Needs the sample data from preview-seed, step3, step4, step5 and step7,
// a MAIL_FROM_ADDRESS in .env and MAIL_MAILER=log. Temporarily switches on Google and reCAPTCHA (Google's public test keys).
const { chromium } = require('playwright-core');
const { execFileSync } = require('child_process');
const fs = require('fs');
const S = process.argv[2], B = 'http://spices-ecom.test', R = 'https://nest-frontend-v6.vercel.app/';
const ROOT = '/Users/malithjayasinghe/Developer/spices-ecom', LOG = ROOT + '/storage/logs/laravel.log';
const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const PASS = 'Sup3r-Secret-Pass!';
let failures = 0;
const ok = (l, c, extra = '') => { if (!c) failures++; console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : '')); };
const tinker = code => execFileSync('herd', ['php', 'artisan', 'tinker', '--execute=' + code], { cwd: ROOT, encoding: 'utf8' });
const logSize = () => fs.statSync(LOG).size;
// Mail goes to the log in quoted-printable form.
const linkFromLog = (from, pattern) => {
  const text = fs.readFileSync(LOG, 'utf8').slice(from).replace(/=\r?\n/g, '').replace(/=3D/g, '=').replace(/&amp;/g, '&');
  const found = text.match(pattern);
  return found && found[0];
};

(async () => {
  const br = await chromium.launch({ executablePath: CHROME, headless: true });
  const errs = new Set();
  const watch = p => {
    p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' pageerror: ' + e.message));
    p.on('console', m => { if (m.type() === 'error' && !/8080|Failed to load resource|recaptcha|ERR_|www\.google\.com/.test(m.text())) errs.add(p.url().replace(B, '') + ' console: ' + m.text().slice(0, 160)); });
    p.on('response', r => {
      if (!r.url().startsWith(B)) return;
      const expected404 = /nothing-here|no-such|product\/999/.test(r.url());
      if ((r.status() >= 500 && !/8080|\/dashboard/.test(r.url())) || (r.status() === 404 && !expected404)) errs.add(r.status() + ' ' + r.url().replace(B, '').slice(0, 90));
    });
  };
  const open = async (viewport, extra = {}) => { const c = await br.newContext({ viewport, ...extra }); const p = await c.newPage(); p.setDefaultTimeout(45000); watch(p); return p; };
  const go = (p, u) => p.goto(B + u, { waitUntil: 'networkidle' });
  const nav = (p, action) => Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), action()]);
  const rect = (p, s) => p.evaluate(sel => { const e = [...document.querySelectorAll(sel)].find(x => x.getBoundingClientRect().width > 0); if (!e) return null; const r = e.getBoundingClientRect(); return [r.left, r.width, r.height].map(Math.round); }, s);
  const sizes = async (p, label, list) => { for (const [name, sel, want] of list) { const r = await rect(p, sel); if (!r) { ok(label + ' ' + name, false, 'missing'); continue; } ok(label + ' ' + name, !want.some((v, i) => v !== null && Math.abs(r[i] - v) > 3), 'got ' + r.join(',') + ' want ' + want.join(',')); } };
  const css = (p, s, k) => p.evaluate(([s, k]) => getComputedStyle(document.querySelector(s))[k], [s, k]);
  const login = async (p, email, password = PASS) => {
    await go(p, '/login');
    await p.fill('#email', email);
    await p.fill('#password', password);
    await nav(p, () => p.click('.sf-auth-form button[type=submit]'));
  };
  const badge = p => p.$eval('#cartCount', e => (e.hidden ? 0 : Number(e.textContent)));

  // Switch the optional parts on so their layout can be measured.
  let uploaded = null;
  const before = tinker("echo json_encode(App\\Models\\Setting::latest()->first()->only('google_signin_enable','enable_recaptcha','recaptcha_site_key','recaptcha_secret_key'));").trim();
  const restore = () => tinker('$b=json_decode(' + JSON.stringify(before.slice(before.indexOf('{'))).replace(/\$/g, '\\$') + ',true);App\\Models\\Setting::latest()->first()->forceFill($b)->save();echo 1;');
  tinker("App\\Models\\Setting::latest()->first()->forceFill(['google_signin_enable'=>1])->save();echo 1;");

  try {
    console.log('--- sizes against the reference ---');
    for (const [w, h, expected] of [
      [1440, 900, {
        login: [['image', '.sf-auth-image', [252, 438, 514]], ['title', '.sf-auth-title', [732, 456, 58]], ['email', '#email', [732, 456, 64]], ['button', '.sf-btn-dark', [732, 130, 54]]],
        register: [['title', '.sf-auth-title', [252, 456, null]], ['email', '#email', [252, 456, 64]], ['submit', '.sf-btn-fill', [252, 225, 56]], ['card', '.sf-auth-card', [762, 408, null]], ['google', '.sf-social-login', [813, 306, 60]]],
        forgot: [['heading', '.sf-auth-heading', [492, 456, 48]], ['email', '#email', [492, 456, 64]], ['button', '.sf-btn-dark', [492, null, 54]]],
        reset: [['heading', '.sf-auth-heading', [372, 696, 48]], ['email', '#email', [372, 336, 64]], ['button', '.sf-btn-dark', [372, 210, 54]], ['rules', '.sf-auth-reset-rules h6', [770, 298, 19]]],
        notfound: [['art', '.sf-404-art img', [570, 300, 114]], ['title', '.sf-404 h1', [252, 936, 72]], ['search', '.sf-404-search .sf-input', [520, 400, 64]], ['button', '.sf-404-btn', [601, 237, 47]]],
      }],
      [1024, 768, {
        login: [['image', '.sf-auth-image', [124, 358, 420]], ['email', '#email', [524, 376, 64]]],
        register: [['email', '#email', [124, 376, 64]], ['card', '.sf-auth-card', [554, 328, null]]],
        forgot: [['email', '#email', [284, 456, 64]]],
        reset: [['email', '#email', [204, 296, 64]]],
        notfound: [['title', '.sf-404 h1', [124, 776, 64]], ['search', '.sf-404-search .sf-input', [312, 400, 64]], ['button', '.sf-404-btn', [393, 237, 47]]],
      }],
      [768, 1024, {
        login: [['email', '#email', [36, 456, 64]]],
        register: [['email', '#email', [36, 456, 64]]],
        forgot: [['email', '#email', [36, 696, 64]]],
        reset: [['email', '#email', [36, 456, 64]]],
        notfound: [['title', '.sf-404 h1', [36, 696, 64]], ['search', '.sf-404-search .sf-input', [184, 400, 64]]],
      }],
      [390, 844, {
        login: [['title', '.sf-auth-title', [12, 366, 58]], ['email', '#email', [12, 366, 64]], ['button', '.sf-btn-dark', [12, 130, 54]]],
        register: [['email', '#email', [12, 366, 64]]],
        forgot: [['email', '#email', [12, 366, 64]]],
        reset: [['email', '#email', [12, 366, 64]]],
        notfound: [['art', '.sf-404-art img', [45, 300, 114]], ['title', '.sf-404 h1', [12, 366, 128]], ['search', '.sf-404-search .sf-input', [12, 366, 64]], ['button', '.sf-404-btn', [76, 237, 47]]],
      }],
      [1920, 1080, {
        login: [['image', '.sf-auth-image', [435, 495, 580]], ['email', '#email', [972, 513, 64]]],
        register: [['email', '#email', [435, 513, 64]]],
        forgot: [['email', '#email', [704, 513, 64]]],
        reset: [['email', '#email', [570, 379, 64]]],
        notfound: [['title', '.sf-404 h1', [435, 1049, 72]]],
      }],
    ]) {
      const p = await open({ width: w, height: h });
      const pages = { login: '/login', register: '/register', forgot: '/forgot-password', reset: '/reset-password/token?email=a@b.c', notfound: '/nothing-here' };
      for (const [name, url] of Object.entries(pages)) {
        await p.goto(B + url, { waitUntil: 'networkidle' });
        await sizes(p, w + ' ' + name, expected[name]);
        const sideways = await p.evaluate(() => document.documentElement.scrollWidth);
        ok(w + ' ' + name + ' no sideways scroll', sideways <= w, 'width ' + sideways);
        await p.screenshot({ path: `${S}/shots/s7-${name}-${w}.png`, fullPage: w === 390 });
      }
      await p.context().close();
    }

    const d = await open({ width: 1440, height: 900 });
    await login(d, 'buyer@example.com');
    await go(d, '/my-profile');
    await sizes(d, '1440 account', [['menu item', '.sf-account-menu li', [132, 276, 57]], ['active tab', '.sf-account-tab.is-active', [133, 274, 55]], ['title', '.sf-account-title', [498, 794, 38]]]);
    const top = await d.evaluate(() => Math.round(document.querySelector('.sf-account-menu').getBoundingClientRect().top - document.querySelector('.sf-crumbs-bar').getBoundingClientRect().bottom));
    ok('1440 account starts 150px under the breadcrumb bar', Math.abs(top - 150) <= 1, 'got ' + top);
    const pitch = await d.evaluate(() => { const l = document.querySelectorAll('.sf-account-menu li'); return Math.round(l[1].getBoundingClientRect().top - l[0].getBoundingClientRect().top); });
    ok('1440 menu rows 67px apart', pitch === 67, 'got ' + pitch);
    ok('1440 tab font', (await css(d, '.sf-account-tab', 'fontSize')) === '16px' && (await css(d, '.sf-account-tab', 'fontWeight')) === '700');
    ok('1440 active colour', (await css(d, '.sf-account-tab.is-active', 'backgroundColor')) === 'rgb(59, 183, 126)');
    await go(d, '/my-orders');
    await sizes(d, '1440 orders', [['table', '.sf-orders-table', [498, 794, null]], ['heading cell', '.sf-orders-table th', [499, null, 41]], ['row cell', '.sf-orders-row td', [499, null, 41]]]);
    await d.screenshot({ path: `${S}/shots/s7-orders-1440.png` });
    for (const [w, h, want] of [[1024, 768, [[124, 176], [324, 576]]], [768, 1024, [[36, 156], [216, 516]]], [390, 844, [[12, 366], [12, 366]]], [1920, 1080, [[301, 311], [637, 982]]]]) {
      await d.setViewportSize({ width: w, height: h });
      await go(d, '/my-profile');
      const menu = await rect(d, '.sf-account-menu'), content = await rect(d, '.sf-account-card');
      const contentLeft = w === 390 ? content : content;
      ok(w + ' account menu', Math.abs(menu[0] - want[0][0]) <= 3 && Math.abs(menu[1] - want[0][1]) <= 3, 'got ' + menu.slice(0, 2) + ' want ' + want[0]);
      ok(w + ' account content', Math.abs(contentLeft[0] - want[1][0]) <= 3 && Math.abs(contentLeft[1] - want[1][1]) <= 3, 'got ' + contentLeft.slice(0, 2) + ' want ' + want[1]);
    }
    await d.setViewportSize({ width: 768, height: 1024 });
    await go(d, '/my-orders');
    await d.screenshot({ path: `${S}/shots/s7-orders-768.png` });
    for (const w of [992, 1024, 1100, 1199]) {
      await d.setViewportSize({ width: w, height: 800 });
      await go(d, '/my-orders');
      const browse = await d.$eval('.sf-browse-btn', b => [b.scrollWidth, b.clientWidth]);
      const row = await d.$eval('.sf-nav-row', r => [r.scrollWidth, r.clientWidth]);
      ok(w + ' logged-in nav: Browse label and links fit', browse[0] <= browse[1] && row[0] <= row[1], browse + ' / ' + row);
    }
    await d.setViewportSize({ width: 1440, height: 900 });

    console.log('--- hover and focus against the reference ---');
    const a = await open({ width: 1440, height: 900 });
    await go(a, '/login');
    const btn = await a.$('.sf-btn-dark');
    await btn.scrollIntoViewIfNeeded(); await btn.hover(); await a.waitForTimeout(450);
    const bh = await btn.evaluate(e => { const c = getComputedStyle(e); return [c.backgroundColor, c.transform].join(' / '); });
    ok('dark button hover: green, up 5px', bh === 'rgb(41, 165, 108) / matrix(1, 0, 0, 1, 0, -5)', bh);
    await go(a, '/register');
    const gl = await a.$('.sf-social-login');
    await gl.scrollIntoViewIfNeeded(); await gl.hover(); await a.waitForTimeout(450);
    const gh = await gl.evaluate(e => { const c = getComputedStyle(e); return [c.transform, c.boxShadow].join(' / '); });
    ok('Google button hover: up 3px with shadow', gh.includes('-3') && gh.includes('15px'), gh);
    await go(a, '/nothing-here');
    const hb = await a.$('.sf-404-btn');
    await hb.hover(); await a.waitForTimeout(450);
    ok('404 button hover: yellow, up 5px', (await hb.evaluate(e => { const c = getComputedStyle(e); return c.backgroundColor + c.transform; })) === 'rgb(253, 192, 64)matrix(1, 0, 0, 1, 0, -5)');
    await a.context().close();

    console.log('--- real reCAPTCHA widget, with Google public test keys ---');
    tinker("App\\Models\\Setting::latest()->first()->forceFill(['enable_recaptcha'=>1,'recaptcha_site_key'=>'6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI','recaptcha_secret_key'=>'6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe'])->save();echo 1;");
    for (const [w, h] of [[1440, 900], [320, 640]]) {
      const c = await open({ width: w, height: h });
      await go(c, '/login');
      await c.waitForSelector('.g-recaptcha iframe', { timeout: 20000 }).catch(() => null);
      const size = await rect(c, '.g-recaptcha iframe');
      ok(w + ' reCAPTCHA widget loads', !!size, size ? size.join(',') : 'none');
      const over = await c.evaluate(() => document.documentElement.scrollWidth);
      ok(w + ' reCAPTCHA causes no sideways scroll', over <= w, 'width ' + over);
      await c.screenshot({ path: `${S}/shots/s7-recaptcha-${w}.png`, fullPage: true });
      await c.context().close();
    }
    {
      // Without ticking the box, the server refuses and returns to the form.
      const c = await open({ width: 1440, height: 900 });
      await go(c, '/login');
      await c.fill('#email', 'buyer@example.com');
      await c.fill('#password', PASS);
      await nav(c, () => c.click('.sf-auth-form button[type=submit]'));
      ok('login without ticking reCAPTCHA is refused', (await c.textContent('.sf-recaptcha')).length > 0 && c.url().endsWith('/login'));
      await c.context().close();
    }
    tinker("App\\Models\\Setting::latest()->first()->forceFill(['enable_recaptcha'=>0])->save();echo 1;");

    console.log('--- journey: guest, checkout, register, verify on another device, buy ---');
    const stamp = Date.now(), newEmail = `qa${stamp}@example.com`;
    const g = await open({ width: 1440, height: 900 });
    await go(g, '/product/3');
    await g.click('#mainAddBtn, .sf-product-add button[type=submit], form[action*="add-single-page"] button[type=submit]');
    await g.waitForSelector('#toast-container .toast');
    ok('guest adds to cart', await badge(g) === 1);
    await nav(g, () => g.goto(B + '/cart'));
    await nav(g, () => g.click('main a[href$="/cart/checkout"]'));
    ok('checkout sends a guest to login', g.url().endsWith('/login'));
    ok('login explains the cart is kept', (await g.textContent('.sf-auth-notice')).includes('cart is saved'));
    await g.screenshot({ path: `${S}/shots/s7-login-from-checkout.png` });
    await nav(g, () => g.click('.sf-auth-lead a'));
    ok('register says the same', (await g.textContent('.sf-auth-notice')).includes('cart is saved'));

    // A mistake first: everything typed stays, except passwords.
    await g.fill('#name', 'QA Customer');
    await g.fill('#email', 'Buyer@Example.com');
    await g.fill('#password', PASS);
    await g.fill('#password_confirmation', PASS);
    await nav(g, () => g.click('.sf-btn-fill'));
    ok('an address already in use is explained', (await g.textContent('.sf-field-error')).toLowerCase().includes('taken'), await g.textContent('.sf-field-error'));
    ok('typed name is kept', (await g.inputValue('#name')) === 'QA Customer');
    await g.screenshot({ path: `${S}/shots/s7-register-error.png` });

    const logStart = logSize();
    await g.fill('#email', newEmail.replace('qa', 'QA'));
    await g.fill('#password', PASS);
    await g.fill('#password_confirmation', PASS);
    await nav(g, () => g.click('.sf-btn-fill'));
    ok('capitals in the email are accepted, and it goes to check your email', g.url().includes('/send-verify-email/' + newEmail), g.url());
    ok('it says the cart is saved', (await g.textContent('.sf-auth-page')).includes('Your cart is saved'));
    await g.screenshot({ path: `${S}/shots/s7-check-email-1440.png` });
    const link = linkFromLog(logStart, /http:\/\/spices-ecom\.test\/verify-email\/[^\s"<]+/);
    ok('verification email was written', !!link);

    // Resend from this page, without being logged in.
    const beforeResend = logSize();
    await nav(g, () => g.click('.sf-btn-dark'));
    ok('resend works while logged out', (await g.textContent('.sf-auth-page')).includes('new link is on its way') && !g.url().includes('login'));
    ok('resend really sends', !!linkFromLog(beforeResend, /http:\/\/spices-ecom\.test\/verify-email\/[^\s"<]+/));

    // Opening the mail on a phone: a new browser with no cookies.
    const m = await open({ width: 390, height: 844 });
    await nav(m, () => m.goto(link));
    ok('verifying on another device reaches login', m.url().endsWith('/login'));
    ok('it says verified', (await m.textContent('.sf-auth-col:not(.is-image)')).toLowerCase().includes('verified'));
    await m.screenshot({ path: `${S}/shots/s7-verified-390.png`, fullPage: true });
    await m.fill('#email', newEmail);
    await m.fill('#password', PASS);
    await nav(m, () => m.click('.sf-btn-dark'));
    ok('logging in on that device goes to checkout', m.url().endsWith('/cart/checkout'), m.url());
    ok('and the cart came along', (await m.textContent('.sf-order-items')).length > 0 && await badge(m) === 1);
    await m.context().close();

    // And back on the first device: the session still remembers checkout.
    await go(g, '/login');
    await g.fill('#email', newEmail);
    await g.fill('#password', PASS);
    await nav(g, () => g.click('.sf-btn-dark'));
    ok('first device also returns to checkout', g.url().endsWith('/cart/checkout'), g.url());
    ok('cart not doubled', await badge(g) === 1, 'cart ' + await badge(g));

    await g.fill('#first_name', 'Charlotte');
    await g.fill('#last_name', 'Nguyen');
    await g.fill('#address', '12 Harbour Street');
    await g.selectOption('#stateSelect', 'VIC');
    await g.fill('#city', 'Melbourne');
    await g.fill('#zip', '3000');
    await g.fill('#phone', '+61 400 123 456');
    const pay = await g.$('input[name=payment_method][value=cash_on_delivery]');
    if (pay) await g.check('input[name=payment_method][value=cash_on_delivery]');
    await nav(g, () => g.click('#placeOrderBtn'));
    ok('order placed and order page shown', /\/order\/success\/\d+/.test(g.url()), g.url());
    const body = await g.textContent('main');
    ok('order page shows the real address', body.includes('12 Harbour Street') && body.includes('Melbourne, VIC 3000') && body.includes('Australia'));
    ok('order page has no made-up details', !/123 Main Street|New York|John Doe|business days/.test(body));
    ok('no confetti', !(await g.$('.confetti')));
    await g.screenshot({ path: `${S}/shots/s7-success-1440.png`, fullPage: true });
    await g.emulateMedia({ media: 'print' });
    await g.screenshot({ path: `${S}/shots/s7-success-print.png`, fullPage: true });
    const printHidden = await g.evaluate(() => ['header', 'footer', '#sfNav', '.sf-success-actions'].every(s => { const e = document.querySelector(s); return !e || getComputedStyle(e).display === 'none'; }));
    ok('printing shows only the receipt', printHidden);
    await g.emulateMedia({ media: 'screen' });
    ok('cart empty after the order', await badge(g) === 0);
    await g.setViewportSize({ width: 390, height: 844 });
    await g.reload({ waitUntil: 'networkidle' });
    await g.screenshot({ path: `${S}/shots/s7-success-390.png`, fullPage: true });
    ok('order page fits a phone', await g.evaluate(() => document.documentElement.scrollWidth) <= 390);
    await g.setViewportSize({ width: 1024, height: 768 });
    await g.reload({ waitUntil: 'networkidle' });
    await g.screenshot({ path: `${S}/shots/s7-success-1024.png`, fullPage: true });
    await g.setViewportSize({ width: 1440, height: 900 });

    console.log('--- journey: existing customer at checkout ---');
    const e = await open({ width: 1440, height: 900 });
    await go(e, '/product/3');
    await e.click('#mainAddBtn, .sf-product-add button[type=submit], form[action*="add-single-page"] button[type=submit]');
    await e.waitForSelector('#toast-container .toast');
    await nav(e, () => e.goto(B + '/cart/checkout'));
    ok('sent to login', e.url().endsWith('/login'));
    await e.fill('#email', 'buyer@example.com');
    await e.fill('#password', 'wrong-password');
    await nav(e, () => e.click('.sf-btn-dark'));
    ok('wrong password stays on login with a message', e.url().endsWith('/login') && (await e.textContent('.sf-field-error')).length > 0);
    ok('email kept, password cleared', (await e.inputValue('#email')) === 'buyer@example.com' && (await e.inputValue('#password')) === '');
    ok('button usable again', await e.isEnabled('.sf-btn-dark'));
    await e.fill('#password', PASS);
    await e.click('.sf-password-toggle');
    ok('show password works', (await e.getAttribute('#password', 'type')) === 'text' && (await e.getAttribute('.sf-password-toggle', 'aria-pressed')) === 'true');
    await e.click('.sf-password-toggle');
    ok('hide password works', (await e.getAttribute('#password', 'type')) === 'password');
    await nav(e, () => e.click('.sf-btn-dark'));
    ok('then returns to checkout with the cart', e.url().endsWith('/cart/checkout') && await badge(e) >= 1, e.url());
    await e.context().close();
    tinker("App\\Models\\Cart::whereHas('user', fn (\\$q) => \\$q->where('email','buyer@example.com'))->delete();echo 1;".replace(/\\\$/g, '$'));

    console.log('--- journey: forgotten password ---');
    const f = await open({ width: 1440, height: 900 });
    const fp = await open({ width: 1440, height: 900 });
    await go(f, '/login');
    await nav(f, () => f.click('.sf-auth-muted'));
    ok('forgot password link', f.url().endsWith('/forgot-password'));
    await f.fill('#email', newEmail);
    const beforeReset = logSize();
    await nav(f, () => f.click('.sf-btn-dark'));
    ok('reset link confirmed on the page', (await f.textContent('.sf-auth-notice')).length > 0, await f.textContent('.sf-auth-notice'));
    const resetLink = linkFromLog(beforeReset, /http:\/\/spices-ecom\.test\/reset-password\/[^\s"<]+/);
    ok('reset email written', !!resetLink);
    await nav(fp, () => fp.goto(resetLink));
    ok('email filled in from the link', (await fp.inputValue('#email')) === newEmail);
    await fp.screenshot({ path: `${S}/shots/s7-reset-link-1440.png` });
    await fp.fill('#password', 'Another-Secret-9');
    await fp.fill('#password_confirmation', 'Another-Secret-9');
    await nav(fp, () => fp.click('.sf-btn-dark'));
    ok('password reset returns to login with a message', fp.url().endsWith('/login') && (await fp.textContent('.sf-auth-notice')).length > 0);
    await fp.fill('#email', newEmail);
    await fp.fill('#password', 'Another-Secret-9');
    await nav(fp, () => fp.click('.sf-btn-dark'));
    ok('new password logs in', !fp.url().endsWith('/login'), fp.url());
    await f.context().close();
    await fp.context().close();

    console.log('--- account behaviour ---');
    await go(d, '/my-profile');
    await d.evaluate(() => { window.sfNotReloaded = true; document.documentElement.style.scrollBehavior = 'auto'; });
    const activeTab = () => d.$eval('.sf-account-tab.is-active', x => x.dataset.sfTab);
    const shownPane = () => d.$$eval('[data-sf-pane]', ps => ps.filter(p => !p.hidden).map(p => p.dataset.sfPane).join(','));
    for (const [text, name, url] of [['Orders', 'orders', '/my-orders'], ['My Address', 'address', '/my-profile?tab=address'], ['Account details', 'details', '/my-profile?tab=details'], ['Dashboard', 'dashboard', '/my-profile']]) {
      await d.click(`.sf-account-tab:has-text("${text}")`);
      await d.waitForTimeout(450);
      const shot = await d.evaluate(() => ({ same: window.sfNotReloaded === true, y: scrollY, url: location.pathname + location.search }));
      ok(`tab ${text} switches without a reload`, shot.same && await activeTab() === name && await shownPane() === name);
      ok(`tab ${text} changes the address and keeps the scroll`, shot.url === url && shot.y === 0, shot.url + ' y=' + shot.y);
      await d.screenshot({ path: `${S}/shots/s7-account-${name}-1440.png` });
    }
    // Fade: the old pane goes first, as on the reference.
    await d.click('.sf-account-tab:has-text("Orders")');
    const fade = [];
    for (let i = 0; i < 8; i++) { fade.push(await d.evaluate(() => { const p = document.querySelector('[data-sf-pane]:not([hidden])'); return p.dataset.sfPane + ':' + Number(getComputedStyle(p).opacity).toFixed(1); })); await d.waitForTimeout(35); }
    ok('tabs fade out and in', fade.some(x => x.startsWith('dashboard') && !x.endsWith(':1.0')) && fade.some(x => x.startsWith('orders')), fade.join(' '));
    await d.waitForTimeout(350);
    await d.goBack(); await d.waitForTimeout(450);
    ok('browser Back returns to the previous tab with no reload', await activeTab() === 'dashboard' && await shownPane() === 'dashboard' && await d.evaluate(() => window.sfNotReloaded === true));
    await d.goForward(); await d.waitForTimeout(450);
    ok('Forward works too', await activeTab() === 'orders');
    ok('the top navigation follows the tab', await d.$eval('.sf-nav-link[href$="/my-orders"]', x => x.classList.contains('is-active')));
    await d.reload({ waitUntil: 'networkidle' });
    ok('reloading keeps the tab', await activeTab() === 'orders' && await shownPane() === 'orders');
    await d.evaluate(() => { window.sfNotReloaded = true; });
    await go(d, '/my-profile');
    await d.click('.sf-account-card a:has-text("recent orders")');
    await d.waitForTimeout(450);
    ok('dashboard links switch tabs too', await activeTab() === 'orders');

    // Orders: open details, filter, page.
    await go(d, '/my-orders');
    const rows = await d.$$eval('.sf-orders-row', r => r.length);
    const placed = Number(tinker("echo App\\Models\\Order::whereHas('customerInfo', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('email','buyer@example.com')))->placed()->count();").trim().split('\n').pop());
    const allOrders = Number(tinker("echo App\\Models\\Order::whereHas('customerInfo', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('email','buyer@example.com')))->count();").trim().split('\n').pop());
    ok('sample customer sees real orders, not the abandoned card payment', rows === Math.min(placed, 10) && allOrders > placed, `rows ${rows}, placed ${placed}, all ${allOrders}`);
    const view = await d.$('[data-sf-order-toggle]');
    await view.click();
    ok('View opens the details and becomes Hide', (await view.textContent()) === 'Hide' && (await view.getAttribute('aria-expanded')) === 'true');
    await d.screenshot({ path: `${S}/shots/s7-orders-open-1440.png`, fullPage: true });
    await view.click();
    ok('Hide closes them', (await view.textContent()) === 'View');
    await nav(d, () => d.click('.sf-order-filter a:has-text("Shipped")'));
    const statuses = () => d.$$eval('.sf-orders-row td[data-label=Status]', c => c.map(x => x.textContent.trim()));
    ok('filter works', (await statuses()).length > 0 && (await statuses()).every(x => x === 'Shipped') && d.url().includes('status=shipped'));
    await nav(d, () => d.click('.sf-order-filter a:has-text("Processing")'));
    ok('Processing lists orders with the pending status', (await statuses()).length > 0 && (await statuses()).every(x => x === 'Processing'));
    await d.click('.sf-account-tab:has-text("Dashboard")'); await d.waitForTimeout(350);
    await d.click('.sf-account-tab:has-text("Orders")'); await d.waitForTimeout(350);
    ok('filter survives leaving and returning to the tab', d.url().includes('status=pending'), d.url());

    // Address: edit, cancel, mistakes, other countries, save.
    await go(d, '/my-profile?tab=address');
    await d.click('#sfAddressEdit');
    ok('Edit opens the form', await d.isVisible('#sfAddressForm') && !(await d.isVisible('#sfAddressView')));
    const oldCity = await d.inputValue('#city');
    await d.fill('#city', 'Changed Then Cancelled');
    await d.selectOption('#country', 'NZ');
    ok('state becomes a typed field for New Zealand', await d.isVisible('#stateText') && !(await d.isVisible('#stateSelect')));
    await d.click('#sfAddressCancel');
    ok('Cancel closes without reload', !(await d.isVisible('#sfAddressForm')) && await d.isVisible('#sfAddressView'));
    await d.click('#sfAddressEdit');
    ok('Cancel restored the values', (await d.inputValue('#city')) === oldCity && (await d.inputValue('#country')) === 'AU' && await d.isVisible('#stateSelect'));
    await d.screenshot({ path: `${S}/shots/s7-address-form-1440.png`, fullPage: true });
    await d.fill('#zip', '');
    await d.evaluate(() => { document.getElementById('zip').required = false; });
    await nav(d, () => d.click('#sfAddressForm button[type=submit]'));
    ok('a mistake reopens the form with the message', await d.isVisible('#sfAddressForm') && (await d.textContent('#sfAddressForm')).includes('Please enter your postcode'));
    await d.fill('#zip', '2010');
    await d.selectOption('#stateSelect', 'NSW');
    await nav(d, () => d.click('#sfAddressForm button[type=submit]'));
    ok('saving returns to the address tab with the text', d.url().includes('tab=address') && await d.isVisible('#sfAddressView') && (await d.textContent('#sfAddressView')).includes('NSW 2010'));
    ok('saved confirmation shows', (await d.textContent('#toast-container')).includes('address has been saved'));

    // Details: name, photo, password.
    await go(d, '/my-profile?tab=details');
    const name = await d.inputValue('#name');
    await d.fill('#name', name + ' X');
    await nav(d, () => d.click('form[action$="/my-profile/update"] button[type=submit]'));
    ok('name saves and stays on the tab', d.url().includes('tab=details') && (await d.inputValue('#name')) === name + ' X');
    await d.fill('#name', name);
    await nav(d, () => d.click('form[action$="/my-profile/update"] button[type=submit]'));
    ok('email cannot be edited', (await d.getAttribute('#accountEmail', 'readonly')) !== null);
    const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M/wHwAEBgIApD5fRAAAAABJRU5ErkJggg==', 'base64');
    fs.writeFileSync(S + '/photo.png', png);
    const oldPhoto = await d.getAttribute('.sf-account-photo img', 'src');
    await d.setInputFiles('#profile_picture', S + '/photo.png');
    await d.waitForLoadState('networkidle'); await d.waitForTimeout(400);
    const newPhoto = await d.getAttribute('.sf-account-photo img', 'src');
    ok('choosing a photo uploads it', newPhoto !== oldPhoto && (await d.textContent('#toast-container')).includes('photo'), newPhoto);
    const loaded = await d.evaluate(src => fetch(src).then(r => r.status), newPhoto);
    ok('the new photo really loads', loaded === 200);
    uploaded = newPhoto.split('/').pop();
    fs.writeFileSync(S + '/notes.txt', 'not a picture');
    await d.setInputFiles('#profile_picture', S + '/notes.txt');
    await d.waitForLoadState('networkidle'); await d.waitForTimeout(400);
    ok('a file that is not a picture gets a message on the right tab', d.url().includes('tab=details') && (await d.textContent('.sf-account-photo')).length > 30 && await d.$('.sf-account-photo .sf-field-error') !== null);
    await d.fill('#current_password', 'wrong');
    await d.fill('#password', 'Whatever-123');
    await d.fill('#password_confirmation', 'Whatever-123');
    await nav(d, () => d.click('form[action$="change-password"] button[type=submit]'));
    ok('wrong current password gets a message on the tab', d.url().includes('tab=details') && (await d.textContent('form[action$="change-password"]')).includes('incorrect'));
    await d.screenshot({ path: `${S}/shots/s7-details-error-1440.png`, fullPage: true });

    // Many orders and paging, with real wheel scrolling beside the reference.
    console.log('--- many orders and scrolling, compared with the reference ---');
    const many = await open({ width: 1440, height: 900 });
    await login(many, 'many-orders@example.com');
    await go(many, '/my-orders');
    ok('10 orders on a page', (await many.$$eval('.sf-orders-row', r => r.length)) === 10);
    await many.screenshot({ path: `${S}/shots/s7-orders-many-1440.png`, fullPage: true });
    await nav(many, () => many.click('.sf-pagination a[rel=next]'));
    ok('next page opens on the Orders tab', many.url().includes('page=2') && await many.$eval('.sf-account-tab.is-active', x => x.dataset.sfTab) === 'orders');
    await many.evaluate(() => { document.querySelectorAll('[data-sf-order-toggle]').forEach(b => b.click()); });
    await many.waitForTimeout(200);
    const wheelMenu = async (p, sel) => {
      await p.mouse.move(720, 600);
      const trace = [];
      for (let i = 0; i < 8; i++) { await p.mouse.wheel(0, 200); await p.waitForTimeout(250); trace.push(await p.evaluate(s => Math.round(document.querySelector(s).getBoundingClientRect().top), sel)); }
      return trace;
    };
    const ours = await wheelMenu(many, '.sf-account-menu');
    ok('our menu scrolls away with the page', ours[ours.length - 1] < ours[0] - 800, ours.join(' '));
    const refPage = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
    refPage.setDefaultTimeout(45000);
    await refPage.goto(R + 'page-account', { waitUntil: 'networkidle' });
    await refPage.click('.dashboard-menu .nav-link[href="#account-detail"]');
    await refPage.waitForTimeout(400);
    const theirs = await wheelMenu(refPage, '.dashboard-menu');
    console.log('INFO reference menu tops ' + theirs.join(' '));
    ok('reference menu also scrolls away, so no sticky menu', theirs[theirs.length - 1] < theirs[0] - 400);
    await refPage.context().close();
    await many.context().close();

    console.log('--- phone behaviour ---');
    const ph = await open({ width: 390, height: 844 }, { hasTouch: true, isMobile: true });
    await login(ph, 'buyer@example.com');
    await go(ph, '/my-profile');
    await ph.screenshot({ path: `${S}/shots/s7-account-dashboard-390.png`, fullPage: true });
    await ph.tap('.sf-account-tab[data-sf-tab=orders]');
    await ph.waitForTimeout(500);
    const titleClear = () => ph.evaluate(() => { const pane = document.querySelector('[data-sf-pane]:not([hidden])'); const t = (pane.querySelector('.sf-account-title') || pane).getBoundingClientRect().top; const h = document.querySelector('.sf-header').getBoundingClientRect().bottom; return { t: Math.round(t), h: Math.round(h), ok: t >= h && t < 260 }; });
    const tc = await titleClear();
    ok('tapping a tab shows the title, not hidden under the sticky header', tc.ok, JSON.stringify(tc));
    await ph.screenshot({ path: `${S}/shots/s7-orders-390.png` });
    await ph.tap('[data-sf-order-toggle]');
    await ph.waitForTimeout(200);
    await ph.screenshot({ path: `${S}/shots/s7-orders-open-390.png`, fullPage: true });
    await ph.tap('[data-sf-order-toggle]');
    await nav(ph, () => ph.tap('.sf-order-filter a:has-text("Shipped")'));
    await ph.waitForTimeout(200);
    ok('after a filter on a phone, the title is in view', (await titleClear()).ok, JSON.stringify(await titleClear()));
    await ph.screenshot({ path: `${S}/shots/s7-orders-filtered-390.png` });
    await go(ph, '/my-profile?tab=address');
    await ph.tap('#sfAddressEdit');
    await ph.screenshot({ path: `${S}/shots/s7-address-form-390.png`, fullPage: true });
    await go(ph, '/my-profile?tab=details');
    await ph.screenshot({ path: `${S}/shots/s7-details-390.png`, fullPage: true });
    await ph.context().close();

    console.log('--- different amounts of content, no sideways scrolling, no errors ---');
    const longName = await open({ width: 390, height: 844 });
    await login(longName, 'a-very-long-email-address-for-testing-wrapping@example-long-domain.com.au');
    const fresh = await open({ width: 1440, height: 900 });
    await login(fresh, 'new-customer@example.com');
    await go(fresh, '/my-profile?tab=address');
    ok('new customer is invited to add an address', (await fresh.textContent('#sfAddressView')).includes('not saved an address'));
    await fresh.screenshot({ path: `${S}/shots/s7-address-empty-1440.png` });
    await go(fresh, '/my-orders');
    ok('new customer sees the empty state', (await fresh.textContent('.sf-shop-empty')).includes('No orders yet'));
    await fresh.screenshot({ path: `${S}/shots/s7-orders-empty-1440.png` });
    await go(fresh, '/no-such-page');
    ok('404 keeps the customer logged in', (await fresh.textContent('.sf-account-name')).length > 0);
    await fresh.fill('#sf404Search', 'cinnamon');
    await nav(fresh, () => fresh.press('#sf404Search', 'Enter'));
    ok('404 search works', fresh.url().includes('/search?q=cinnamon'));
    await nav(fresh, () => fresh.goto(B + '/logout'));
    ok('opening /logout does not log out', (await fresh.$('.sf-account-name')) !== null && fresh.url() === B + '/');
    await fresh.hover('.sf-action:has(.sf-account-panel)');
    await fresh.waitForTimeout(350);
    await nav(fresh, () => fresh.click('.sf-account-panel button[type=submit]'));
    ok('Sign out in the header works', (await fresh.$('.sf-account-name')) === null);
    await go(fresh, '/my-orders');
    ok('a logged out visitor goes to login', fresh.url().endsWith('/login'));

    for (const w of [320, 390, 768, 1024, 1280, 1920]) {
      await longName.setViewportSize({ width: w, height: w < 500 ? 844 : 900 });
      for (const u of ['/my-profile', '/my-profile?tab=address', '/my-profile?tab=details', '/my-orders', '/send-verify-email/a-very-long-email-address-for-testing-wrapping@example-long-domain.com.au']) {
        await longName.goto(B + u, { waitUntil: 'load' });
        const over = await longName.evaluate(() => document.documentElement.scrollWidth);
        ok(`${w} ${u.slice(0, 26)} fits`, over <= w, 'width ' + over);
      }
      if (w === 320 || w === 768 || w === 1024) await longName.screenshot({ path: `${S}/shots/s7-long-details-${w}.png`, fullPage: true });
    }
    for (const w of [320, 1280]) {
      await d.setViewportSize({ width: w, height: 800 });
      for (const u of ['/my-orders', '/my-profile?tab=address']) {
        await go(d, u);
        ok(`${w} ${u} with orders fits`, await d.evaluate(() => document.documentElement.scrollWidth) <= w);
      }
      await d.evaluate(() => document.querySelectorAll('[data-sf-order-toggle]').forEach(b => b.click()));
      ok(`${w} open order details fit`, await d.evaluate(() => document.documentElement.scrollWidth) <= w);
      await d.screenshot({ path: `${S}/shots/s7-orders-open-${w}.png`, fullPage: true });
    }

    console.log('--- reCAPTCHA off: its script is not loaded for nothing ---');
    const q = await open({ width: 1440, height: 900 });
    const asked = [];
    q.on('request', r => asked.push(r.url()));
    await go(q, '/login');
    ok('no reCAPTCHA request when switched off', !asked.some(u => u.includes('recaptcha')));
    await q.context().close();

    tinker(`App\\Models\\User::where('email','like','qa%@example.com')->get()->each(function ($u) { App\\Models\\Order::where('user_id',$u->id)->delete(); App\\Models\\CustomerInfo::where('user_id',$u->id)->delete(); $u->forceDelete(); });echo 1;`);
  } finally {
    restore();
    if (uploaded) {
      fs.rmSync(ROOT + '/public/assets/img/avatars/' + uploaded, { force: true });
      tinker("App\\Models\\User::where('email','buyer@example.com')->update(['profile_picture'=>null]);echo 1;");
    }
  }

  console.log('\nBrowser errors and failed requests:', errs.size ? '' : 'none');
  for (const x of errs) console.log('  ' + x);
  console.log(failures ? `\n${failures} FAILED` : '\nALL PASSED');
  await br.close();
})();
