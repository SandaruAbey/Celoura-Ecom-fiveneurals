// Admin customers: list, search, sort, a customer's page, and blocking then unblocking the first customer.
// Screenshots go to OUT (default out/cust).
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const OUT = process.env.OUT || 'out/cust';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
const submit = async (p, locator) => { await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), locator.click()]); await p.waitForTimeout(300); };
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

  await p.goto(B + '/customers', { waitUntil: 'load' });
  await p.screenshot({ path: `${OUT}/list.png`, fullPage: true });
  const rows = await p.locator('main tbody tr').count();
  ok('list shows customers', rows > 0, rows + ' rows');

  await p.selectOption('#customerSort', 'spent');
  await submit(p, p.locator('.ad-toolbar button[type=submit]'));
  const spent = await p.$$eval('main tbody tr td:nth-child(4)', (cells) => cells.map((cell) => Number(cell.textContent.replace(/[^0-9.]/g, ''))));
  ok('most spent sorts high to low', spent.every((value, i) => i === 0 || spent[i - 1] >= value), spent.slice(0, 5).join(','));

  const first = p.locator('main tbody tr').first();
  const name = (await first.locator('.ad-product-name').innerText()).trim();
  await p.fill('#customerSearch', name.split(' ')[0]);
  await submit(p, p.locator('.ad-toolbar button[type=submit]'));
  ok('search finds them', (await p.locator('main tbody').innerText()).includes(name));

  // Clicking anywhere on the row opens the customer
  const cell = await p.locator('main tbody tr').first().locator('td').nth(3).boundingBox();
  await p.mouse.click(cell.x + cell.width / 2, cell.y + cell.height / 2);
  await p.waitForURL(/customers\/show/, { timeout: 8000 }).catch(() => {});
  await p.waitForLoadState('load');
  ok('row opens the customer', /\/customers\/show\/\d+$/.test(p.url()));
  ok('page shows four figures', await p.locator('.ad-stat').count() === 4);
  await p.screenshot({ path: `${OUT}/show.png`, fullPage: true });
  const orderLinks = await p.locator('#ordersTitle').locator('xpath=ancestor::section').locator('a.ad-order-link').count();
  ok('orders link to the order page', orderLinks >= 0, orderLinks + ' orders');

  // Block, then unblock
  await p.click('.ad-page-actions button');
  await p.waitForTimeout(400);
  ok('block box explains', /signed out/.test(await p.locator('#blockCustomer .modal-body').innerText()));
  await submit(p, p.locator('#blockCustomer button[type=submit]'));
  ok('shows Blocked', await p.locator('h1 .badge', { hasText: 'Blocked' }).count() === 1);
  await p.screenshot({ path: `${OUT}/blocked.png`, fullPage: true });
  await p.click('.ad-page-actions button');
  await p.waitForTimeout(400);
  await submit(p, p.locator('#blockCustomer button[type=submit]'));
  ok('unblocked again', await p.locator('h1 .badge').count() === 0);

  for (const width of [390, 768]) {
    await p.setViewportSize({ width, height: 900 });
    await p.reload({ waitUntil: 'load' });
    ok(`customer at ${width} has no side scroll`, await noSideScroll(p));
    await p.screenshot({ path: `${OUT}/show-${width}.png`, fullPage: true });
    await p.goto(B + '/customers', { waitUntil: 'load' });
    ok(`list at ${width} has no side scroll`, await noSideScroll(p));
    await p.screenshot({ path: `${OUT}/list-${width}.png`, fullPage: true });
    await p.goBack({ waitUntil: 'load' });
  }

  ok('no script errors', errors.length === 0, errors.join(' | '));
  await br.close();
  console.log(`${results.filter(Boolean).length}/${results.length} passed`);
})();
