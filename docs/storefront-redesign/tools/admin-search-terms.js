// Admin Search Terms: periods, tabs, finding a term, export, and widths. Screenshots go to OUT (default out/search).
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const OUT = process.env.OUT || 'out/search';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
const noSideScroll = (p) => p.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);

(async () => {
  fs.mkdirSync(OUT, { recursive: true });
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const ctx = await br.newContext({ viewport: { width: 1505, height: 941 }, acceptDownloads: true });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(p.url().replace(B, '') + ' : ' + e.message));

  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');

  await p.goto(B + '/search-trackings?period=90', { waitUntil: 'load' });
  await p.screenshot({ path: `${OUT}/top.png`, fullPage: true });
  const counts = await p.$$eval('main tbody tr td:nth-child(2)', (c) => c.map((x) => Number(x.textContent.replace(/\D/g, ''))));
  ok('top terms sorted by searches', counts.length > 0 && counts.every((v, i) => i === 0 || counts[i - 1] >= v), counts.slice(0, 5).join(','));
  ok('three figures', (await p.locator('.ad-kpi').count()) === 3);

  await p.click('.ad-tabs a:has-text("No results")'); await p.waitForLoadState('load');
  await p.screenshot({ path: `${OUT}/none.png`, fullPage: true });
  ok('no results tab keeps period', p.url().includes('period=90') && p.url().includes('tab=none'));
  ok('no results shows store status', (await p.locator('main tbody .badge').count()) > 0);

  await p.click('.ad-tabs a:has-text("Recent")'); await p.waitForLoadState('load');
  await p.screenshot({ path: `${OUT}/recent.png`, fullPage: true });
  await p.fill('#termSearch', 'pepper'); await Promise.all([p.waitForNavigation(), p.click('.ad-toolbar button[type=submit]')]);
  const terms = await p.$$eval('main tbody tr td:first-child a', (c) => c.map((x) => x.textContent.toLowerCase()));
  ok('find a term', terms.length > 0 && terms.every((t) => t.includes('pepper')), terms.length + ' rows');

  const [dl] = await Promise.all([p.waitForEvent('download'), p.click('a:has-text("Export CSV")')]);
  ok('export downloads', /search-terms-recent-.*\.csv/.test(dl.suggestedFilename()), dl.suggestedFilename());

  for (const w of [1920, 1200, 768, 390, 320]) {
    await p.setViewportSize({ width: w, height: 900 });
    await p.goto(B + '/search-trackings?period=90', { waitUntil: 'load' });
    ok(`no sideways scroll at ${w}`, await noSideScroll(p));
    if (w === 390) await p.screenshot({ path: `${OUT}/phone.png`, fullPage: true });
  }

  ok('no script errors', errors.length === 0, errors.join(' | '));
  console.log(`${results.filter(Boolean).length}/${results.length} passed`);
  await br.close();
})();
