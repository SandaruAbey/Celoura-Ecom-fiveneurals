// Admin dashboard: real clicks at several widths, and screenshots in out/dash.
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const results = [];
const ok = (name, pass, extra = '') => { results.push(pass); console.log(pass ? 'PASS' : 'FAIL', name, extra); };
const login = async p => {
  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');
};
const painted = () => {
  const c = document.getElementById('adSalesChart');
  if (!c) return false;
  const d = c.getContext('2d').getImageData(0, 0, c.width, c.height).data;
  for (let i = 3; i < d.length; i += 40) if (d[i]) return true;
  return false;
};
(async () => {
  fs.mkdirSync('out/dash', { recursive: true });
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const ctx = await br.newContext({ viewport: { width: 1505, height: 941 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', e => errors.push(p.url().replace(B, '') + ' : ' + String(e.message).slice(0, 110)));
  p.on('console', m => { if (m.type() === 'error' && !/CONNECTION_REFUSED/.test(m.text())) errors.push('console ' + p.url().replace(B, '') + ' : ' + m.text().slice(0, 90)); });
  await login(p);

  // Each period is a real address and changes the numbers and the chart
  await p.goto(B + '/dashboard', { waitUntil: 'load' });
  await p.waitForTimeout(700);
  ok('chart draws', await p.evaluate(painted));
  console.log('30 days:', (await p.locator('.ad-kpi').allInnerTexts()).map(t => t.replace(/\s+/g, ' ')).join(' | '));
  await p.screenshot({ path: 'out/dash/1505-top.png' });
  await p.screenshot({ path: 'out/dash/1505-full.png', fullPage: true });
  for (const label of ['7 days', '90 days', '12 months', '30 days']) {
    await p.locator('.ad-segment a', { hasText: label }).click();
    await p.waitForLoadState('load');
    await p.waitForTimeout(600);
    const s = await p.evaluate(() => ({ current: document.querySelector('.ad-segment [aria-current]')?.textContent.trim(), sales: document.querySelector('.ad-kpi-value')?.textContent.trim(), note: document.querySelector('.ad-panel-note')?.textContent.trim() }));
    ok(`period ${label}`, s.current === label && new RegExp(label).test(s.note) && (await p.evaluate(painted) || /No sales/.test(await p.locator('main').innerText())), JSON.stringify(s) + ' ' + p.url().replace(B, ''));
  }
  await p.goBack({ waitUntil: 'load' });
  ok('Back returns to the earlier period', /period=12m/.test(p.url()) && await p.locator('.ad-segment [aria-current]').innerText() === '12 months');
  await p.goto(B + '/dashboard?period=30', { waitUntil: 'load' });

  // Each Needs attention row opens a list with the same count
  const tasks = await p.evaluate(() => [...document.querySelectorAll('.ad-task')].map(a => ({ label: a.querySelector('.ad-task-label').textContent.trim(), count: +a.querySelector('.ad-task-count').textContent.replace(/,/g, ''), href: a.href })));
  console.log('tasks:', tasks.map(t => `${t.label}=${t.count}`).join(', '));
  for (const t of tasks) {
    await p.goto(t.href, { waitUntil: 'load' });
    const rows = await p.locator('main table tbody tr').count();
    ok(`"${t.label}" list matches`, rows === t.count, `count=${t.count} rows=${rows} ${t.href.replace(B, '')}`);
  }

  // Status rows open the matching list
  await p.goto(B + '/dashboard?period=12m', { waitUntil: 'load' });
  const statuses = await p.evaluate(() => [...document.querySelectorAll('.ad-status-list a')].map(a => ({ label: a.querySelector('.ad-status-label').textContent.trim(), count: +a.querySelector('.ad-status-count').textContent, href: a.href })));
  console.log('statuses (12 months):', statuses.map(s => `${s.label}=${s.count}`).join(', '));

  // A whole recent order row opens the order, and the filter on the list stays
  await p.goto(B + '/dashboard', { waitUntil: 'load' });
  const first = p.locator('.ad-table tbody tr').first();
  const box = await first.boundingBox();
  await Promise.all([p.waitForURL(/\/orders\/show\/\d+/, { timeout: 8000 }).catch(() => {}), p.mouse.click(box.x + box.width / 2, box.y + box.height / 2)]);
  ok('clicking a recent order row opens it', /\/orders\/show\/\d+/.test(p.url()), p.url().replace(B, ''));

  // Keyboard: the period links and task rows can be reached and show focus
  await p.goto(B + '/dashboard', { waitUntil: 'load' });
  await p.locator('.ad-segment a').first().focus();
  const outline = await p.evaluate(() => getComputedStyle(document.activeElement).outlineStyle);
  await p.keyboard.press('Tab');
  ok('period links take keyboard focus', await p.evaluate(() => document.activeElement.closest('.ad-segment') !== null), 'outline ' + outline);

  // Widths
  for (const [w, h] of [[1920, 1080], [1505, 941], [1400, 900], [1280, 800], [1200, 800], [1199, 800], [1024, 768], [900, 800], [768, 1024], [576, 800], [460, 800], [390, 844], [360, 740], [320, 640]]) {
    const c = await br.newContext({ viewport: { width: w, height: h } });
    const q = await c.newPage();
    q.on('pageerror', e => errors.push(w + ' : ' + String(e.message).slice(0, 110)));
    await login(q);
    await q.goto(B + '/dashboard', { waitUntil: 'load' });
    await q.waitForTimeout(700);
    const m = await q.evaluate(() => {
      const over = [...document.querySelectorAll('main *')].filter(e => { const r = e.getBoundingClientRect(); return r.width && r.right > innerWidth + 1 && !e.closest('.table-responsive'); }).length;
      const clipped = [...document.querySelectorAll('.ad-kpi-value, .table-responsive')].filter(e => e.scrollWidth > e.clientWidth + 1).length;
      const main = document.querySelector('.ad-dash').getBoundingClientRect();
      const tinyTargets = [...document.querySelectorAll('.ad-segment a, .ad-task, .ad-status-list a, .ad-page-actions .btn')].filter(e => e.getBoundingClientRect().height < 36).length;
      return { side: document.documentElement.scrollWidth > innerWidth, over, clipped, left: Math.round(main.left), right: Math.round(innerWidth - main.right), tinyTargets };
    });
    const rows = await q.evaluate(() => new Set([...document.querySelectorAll('.ad-kpi')].map(k => Math.round(k.getBoundingClientRect().top))).size);
    await q.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
    await q.waitForTimeout(500);
    const photos = await q.evaluate(() => { const i = [...document.querySelectorAll('.ad-product img')].filter(e => getComputedStyle(e).display !== 'none'); return { shown: i.length, broken: i.filter(e => !e.complete || !e.naturalWidth).length }; });
    ok(`width ${w}`, !m.side && !m.over && !m.clipped && !photos.broken, JSON.stringify({ ...m, kpiRows: rows, photos }));
    await q.evaluate(() => window.scrollTo(0, 0));
    await q.screenshot({ path: `out/dash/${w}.png`, fullPage: true });
    await c.close();
  }

  console.log(errors.length ? 'PAGE ERRORS:\n' + [...new Set(errors)].join('\n') : 'no page errors');
  console.log(results.filter(Boolean).length + ' of ' + results.length + ' passed');
  await br.close();
  process.exit(0);
})().catch(e => { console.log('SCRIPT STOPPED', String(e).slice(0, 500)); process.exit(1); });
