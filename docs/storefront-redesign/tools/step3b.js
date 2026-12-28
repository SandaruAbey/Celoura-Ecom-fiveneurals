const { chromium } = require('playwright-core');
const S = process.argv[2], B = 'http://spices-ecom.test';
const ok = (l, c, extra = '') => console.log((c ? 'PASS ' : 'FAIL ') + l + (extra ? ' ' + extra : ''));
(async () => {
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  p.setDefaultTimeout(45000);
  const errs = new Set();
  p.on('pageerror', e => errs.add(p.url().replace(B, '') + ' pageerror: ' + e.message));
  await p.goto(B + '/', { waitUntil: 'networkidle' });
  const rated = await p.evaluate(() => document.querySelectorAll('.sf-lists > div')[3].querySelector('.sf-rating > span:last-child').textContent);
  ok('Top Rated leads with a 5-star product', rated === '(5.0)', rated);
  const x = await p.evaluate(() => Math.round(document.querySelector('.sf-countdown-box').getBoundingClientRect().left));
  ok('countdown starts at x=45', x === 45, String(x));
  await p.evaluate(() => { document.querySelectorAll('[data-deal-ends]').forEach(d => { d.dataset.dealEnds = new Date(Date.now() + 1000).toISOString(); }); });
  await p.waitForTimeout(2300);
  ok('whole Deals section hides when every deal ends', await p.locator('#sfDealsSection').count() === 0);

  // Real admin form.
  await p.goto(B + '/login', { waitUntil: 'networkidle' });
  await p.fill('input[name=email]', 'admin@auth.com'); await p.fill('input[name=password]', '123456');
  await p.click('button[type=submit]'); await p.waitForLoadState('domcontentloaded');
  const create = await p.goto(B + '/products/create', { waitUntil: 'domcontentloaded' });
  ok('create form has deal end date', create.status() === 200 && await p.locator('input[name=deal_ends_at]').count() === 1, 'status ' + create.status());
  const edit = await p.goto(B + '/products/edit/15', { waitUntil: 'domcontentloaded' });
  ok('edit form has deal end date', edit.status() === 200 && await p.locator('input[name=deal_ends_at]').count() === 1, 'status ' + edit.status());
  const when = new Date(Date.now() + 9 * 86400000).toISOString().slice(0, 16);
  await p.fill('input[name=deal_ends_at]', when);
  await p.locator('input[name=deal_ends_at]').evaluate(e => e.form.requestSubmit());
  await p.waitForLoadState('domcontentloaded'); await p.waitForTimeout(500);
  const back = await p.goto(B + '/products/edit/15', { waitUntil: 'domcontentloaded' });
  const saved = await p.inputValue('input[name=deal_ends_at]');
  ok('admin form saves the deal end date', back.status() === 200 && saved === when, 'saved ' + saved + ' sent ' + when);
  console.log('Errors: ' + (errs.size ? [...errs].join(' | ') : 'none'));
  await br.close();
})().catch(e => { console.error('SCRIPT ERROR', e.message.split('\n').slice(0, 4).join(' | ').slice(0, 400)); process.exit(1); });
