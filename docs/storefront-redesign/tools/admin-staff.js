// Admin Staff: list, invite page and its errors, an edit page, and widths. Invites nobody. Screenshots go to OUT.
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const OUT = process.env.OUT || 'out/staff';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
const noSideScroll = (p) => p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1505, height: 941 } })).newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(p.url().replace(B, '') + ' : ' + e.message));

  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');

  await p.goto(B + '/users', { waitUntil: 'load' });
  await p.screenshot({ path: `${OUT}/list.png`, fullPage: true });
  const body = await p.locator('main').innerText();
  ok('list shows staff, not customers', body.includes('admin@auth.com') && !body.includes('buyer@example.com'));
  ok('own row marked You', /\bYou\b/i.test(body));

  await p.click('text=Invite staff'); await p.waitForLoadState('load');
  await p.fill('#staffName', 'Test'); await p.fill('#staffEmail', 'buyer@example.com');
  await Promise.all([p.waitForNavigation(), p.click('button:has-text("Send invitation")')]);
  await p.screenshot({ path: `${OUT}/invite-error.png`, fullPage: true });
  ok('existing email refused', (await p.locator('.invalid-feedback').innerText()).includes('already has an account'));
  ok('typed name kept', (await p.inputValue('#staffName')) === 'Test');

  await p.goto(B + '/users/1/edit', { waitUntil: 'load' });
  await p.screenshot({ path: `${OUT}/edit-self.png`, fullPage: true });
  ok('own role locked', await p.locator('#staffRoleField').isDisabled());
  ok('no suspend on self', (await p.locator('button:has-text("Suspend")').count()) === 0);

  for (const w of [1920, 1200, 768, 390, 320]) {
    await p.setViewportSize({ width: w, height: 900 });
    for (const path of ['/users', '/users/invite']) {
      await p.goto(B + path, { waitUntil: 'load' });
      ok(`no sideways scroll ${path} at ${w}`, await noSideScroll(p));
    }
    if (w === 390) await p.screenshot({ path: `${OUT}/phone.png`, fullPage: true });
  }

  ok('no script errors', errors.length === 0, errors.join(' | '));
  console.log(`${results.filter(Boolean).length}/${results.length} passed`);
  await br.close();
})();
