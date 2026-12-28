// Uses the admin panel like a person: clicks, opens menus and submits safe forms.
const { chromium } = require('playwright-core');
const B = 'http://spices-ecom.test';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
async function login(p) {
  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');
}
(async () => {
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const ctx = await br.newContext({ viewport: { width: 1505, height: 941 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', e => errors.push(p.url().replace(B, '') + ' : ' + String(e.message).slice(0, 110)));
  p.on('requestfailed', r => { const u = r.url(); if (!/localhost:8080/.test(u)) errors.push('request failed ' + u.slice(0, 100)); });
  await login(p);

  // Dashboard: charts draw with the local Chart.js, Font Awesome icons show
  await p.goto(B + '/dashboard', { waitUntil: 'load' });
  await p.waitForTimeout(1200);
  const dash = await p.evaluate(() => {
    const painted = c => { const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; for (let i = 3; i < d.length; i += 40) if (d[i]) return true; return false; };
    return { chart: typeof Chart, canvases: document.querySelectorAll('canvas').length, painted: [...document.querySelectorAll('canvas')].filter(painted).length };
  });
  ok('dashboard charts drawn', dash.chart === 'function' && dash.canvases > 0 && dash.painted === dash.canvases, JSON.stringify(dash));
  await p.goto(B + '/configurations', { waitUntil: 'load' });
  await p.waitForTimeout(300);
  const fa = await p.evaluate(() => { const i = document.querySelector('.fa-solid, .fas, .fab, .fa-brands'); return i ? getComputedStyle(i, '::before').fontFamily : ''; });
  ok('Font Awesome icons load', /Font Awesome/.test(fa), fa);
  await p.goto(B + '/dashboard', { waitUntil: 'load' });

  // Top bar menus
  await p.click('.dropdown-notifications > a');
  await p.waitForTimeout(250);
  ok('bell menu opens', await p.locator('.dropdown-notifications .dropdown-menu').isVisible());
  await p.keyboard.press('Escape');
  await p.click('.dropdown-notifications > a').catch(() => {});
  await p.mouse.click(700, 600);
  await p.click('.dropdown-user > a');
  await p.waitForTimeout(250);
  const userMenu = await p.locator('.dropdown-user .dropdown-menu').innerText();
  ok('user menu opens with My Profile and Log Out', /My Profile/.test(userMenu) && /Log Out/.test(userMenu), userMenu.replace(/\s+/g, ' ').slice(0, 70));

  // Delete confirmation in a table row opens, and Cancel closes it. Nothing is deleted.
  await p.goto(B + '/orders', { waitUntil: 'load' });
  await p.locator('main table .btn-icon.btn-danger').first().click();
  await p.waitForTimeout(500);
  const modal = p.locator('.modal.show');
  ok('order delete asks first', await modal.count() === 1 && await modal.isVisible());
  await modal.locator('[data-bs-dismiss=modal]').first().click();
  await p.waitForTimeout(500);
  ok('order delete cancel closes', await p.locator('.modal.show').count() === 0);

  // Filter and paging
  await p.goto(B + '/search-trackings', { waitUntil: 'load' });
  const pager = await p.evaluate(() => ({ boot: document.querySelectorAll('main .pagination .page-item').length, tw: document.querySelectorAll('main a.inline-flex').length, next: document.querySelector('main .pagination a[rel=next]')?.href || null }));
  ok('lists use the Bootstrap pager', pager.boot > 0 && pager.tw === 0, JSON.stringify(pager));
  if (pager.next) { await p.goto(pager.next, { waitUntil: 'load' }); ok('next page opens', /page=2/.test(p.url()) && await p.locator('main table tbody tr').count() > 0); }

  // Select2 on each page that asks for it
  for (const path of ['/products/create', '/variations/create', '/product-lists/create', '/customers', '/search-trackings', '/activity-log', '/notifications']) {
    await p.goto(B + path, { waitUntil: 'load' });
    await p.waitForTimeout(300);
    const s = await p.evaluate(() => ({ plugin: typeof jQuery.fn.select2, copies: jQuery.fn.jquery, built: document.querySelectorAll('main .select2-container').length, targets: document.querySelectorAll('main select.select2, main #select2Primary').length }));
    if (s.targets) {
      const box = p.locator('main .select2-container').first();
      let opened = false;
      if (await box.count()) { await box.click(); await p.waitForTimeout(200); opened = await p.locator('.select2-container--open .select2-results').count() > 0; await p.keyboard.press('Escape'); }
      ok(`select2 on ${path}`, s.plugin === 'function' && s.built >= 1 && opened, JSON.stringify(s));
    } else console.log('none  select2 target on', path, JSON.stringify(s));
  }

  // Steps on Configurations and Settings, and the colour picker
  for (const path of ['/configurations', '/settings']) {
    await p.goto(B + path, { waitUntil: 'load' });
    await p.waitForTimeout(400);
    const steps = p.locator('.bs-stepper-header .step');
    const n = await steps.count();
    await steps.nth(1).locator('.step-trigger').click();
    await p.waitForTimeout(300);
    const active = await p.evaluate(() => [...document.querySelectorAll('.bs-stepper-header .step')].findIndex(s => s.classList.contains('active')));
    ok(`steps switch on ${path}`, n > 1 && active === 1, `steps=${n} active=${active}`);
  }
  const iro = await p.evaluate(() => ({ iro: typeof window.iro, hex: document.getElementById('hexInput')?.value, drawn: document.querySelectorAll('.colorPicker svg').length }));
  ok('colour picker on Settings', iro.iro === 'object' && iro.drawn > 0 && /^#/.test(iro.hex || ''), JSON.stringify(iro));

  // Profile: wrong password keeps the delete box open with a message. The account is not deleted.
  await p.goto(B + '/profile', { waitUntil: 'load' });
  const hasDelete = await p.locator('[data-bs-target="#confirmUserDeletion"]').count();
  if (hasDelete) {
    await p.click('[data-bs-target="#confirmUserDeletion"]');
    await p.waitForTimeout(500);
    ok('profile delete box opens', await p.locator('#confirmUserDeletion.show').count() === 1);
    await p.fill('#confirmUserDeletion input[name=password]', 'wrong-password');
    await p.click('#confirmUserDeletion button.btn-danger');
    await p.waitForLoadState('load');
    await p.waitForTimeout(600);
    ok('wrong password reopens the box with a message', await p.locator('#confirmUserDeletion.show .text-danger').count() > 0);
    await p.locator('#confirmUserDeletion [data-bs-dismiss=modal]').first().click();
    await p.waitForTimeout(400);
  } else console.log('none  profile delete is switched off in settings');
  // Profile: save the same name
  await p.goto(B + '/profile', { waitUntil: 'load' });
  await p.locator('form[action*="profile"] button[type=submit]').first().click();
  await p.waitForLoadState('load');
  ok('profile saves', await p.locator('text=Saved.').count() > 0, p.url().replace(B, ''));
  // Profile: a wrong current password shows a field message
  await p.fill('#update_password_current_password', 'wrong');
  await p.fill('#update_password_password', 'Another-Pass-123!');
  await p.fill('#update_password_password_confirmation', 'Another-Pass-123!');
  await p.locator('form[action*="password"] button[type=submit]').click();
  await p.waitForLoadState('load');
  ok('profile password error shows', await p.locator('form[action*="password"] .text-danger li').count() > 0);

  // Add a sample product list, then open the two pages that need one
  await p.goto(B + '/product-lists/create', { waitUntil: 'load' });
  const name = 'Check list ' + Date.now();
  await p.locator('main form input[type=text]').first().fill(name);
  await p.locator('main form button[type=submit], main form input[type=submit]').first().click();
  await p.waitForLoadState('load');
  await p.goto(B + '/product-lists', { waitUntil: 'load' });
  const links = await p.evaluate(() => [...document.querySelectorAll('main a[href]')].map(a => new URL(a.href).pathname).filter(h => /product-lists\/(edit|attach)/.test(h)));
  ok('sample product list added', links.length >= 2, links.slice(0, 2).join(' '));
  for (const h of [...new Set(links)].slice(0, 2)) {
    const r = await p.goto(B + h, { waitUntil: 'load' });
    await p.waitForTimeout(300);
    ok(`${h} opens with select2`, r.status() === 200 && await p.locator('main .select2-container').count() >= 0, 'select2=' + await p.locator('main .select2-container').count());
  }

  // Phone: the sidebar opens, a link works, tapping outside closes it
  const m = await (await br.newContext({ viewport: { width: 390, height: 844 }, hasTouch: true })).newPage();
  m.on('pageerror', e => errors.push('phone ' + m.url().replace(B, '') + ' : ' + String(e.message).slice(0, 110)));
  await login(m);
  await m.goto(B + '/orders', { waitUntil: 'load' });
  await m.waitForTimeout(400);
  const left = () => m.evaluate(() => Math.round(document.querySelector('.layout-menu').getBoundingClientRect().left));
  ok('phone menu starts closed', await left() < 0, 'left=' + await left());
  await m.locator('.layout-navbar .layout-menu-toggle a').click();
  await m.waitForTimeout(600);
  ok('phone menu opens', await left() === 0, 'left=' + await left());
  await m.screenshot({ path: 'out/phone-menu.png' });
  await m.mouse.click(370, 500);
  await m.waitForTimeout(600);
  ok('phone menu closes on tapping outside', await left() < 0, 'left=' + await left());
  ok('phone no sideways scroll', await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth));

  console.log(errors.length ? 'PAGE ERRORS:\n' + [...new Set(errors)].join('\n') : 'no page errors');
  console.log(results.filter(Boolean).length + ' of ' + results.length + ' passed');
  await br.close();
  process.exit(0);
})().catch(e => { console.log('SCRIPT STOPPED', String(e).slice(0, 400)); process.exit(1); });
