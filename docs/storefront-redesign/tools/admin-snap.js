// node admin-snap.js save <label> [--block-tw] [--width=1505]
// node admin-snap.js diff <a> <b>
const { chromium } = require('playwright-core');
const fs = require('fs');
const B = 'http://spices-ecom.test';
const [mode, a, b] = process.argv.slice(2);

const LISTS = ['/dashboard', '/categories', '/categories/create', '/products', '/products/create', '/product-lists', '/product-lists/create', '/orders', '/variations', '/variations/create', '/customers', '/configurations', '/search-trackings', '/users', '/notifications', '/roles', '/activity-log', '/settings', '/profile'];

function diff() {
  const A = JSON.parse(fs.readFileSync(`out/snap-${a}.json`)), C = JSON.parse(fs.readFileSync(`out/snap-${b}.json`));
  for (const path of Object.keys(A)) {
    const x = A[path], y = C[path];
    if (!y) { console.log(path, 'missing in', b); continue; }
    const notes = [];
    if (x.mode !== y.mode) notes.push(`mode ${x.mode}>${y.mode}`);
    if (x.h !== y.h) notes.push(`height ${x.h}>${y.h}`);
    if (x.errors.join() !== y.errors.join()) notes.push(`errors ${JSON.stringify(x.errors)} > ${JSON.stringify(y.errors)}`);
    if (x.els.length !== y.els.length) notes.push(`elements ${x.els.length}>${y.els.length}`);
    const moved = {};
    let total = 0;
    for (let i = 0; i < Math.min(x.els.length, y.els.length); i++) {
      if (x.els[i][0] !== y.els[i][0]) continue;
      const d = [1, 2, 3, 4].map(k => Math.abs(x.els[i][k] - y.els[i][k]));
      if (Math.max(...d) > 1) {
        total++;
        moved[x.els[i][0]] = (moved[x.els[i][0]] || 0) + 1;
      }
    }
    const top = Object.entries(moved).sort((m, n) => n[1] - m[1]).slice(0, 5).map(([k, v]) => `${k} x${v}`).join(', ');
    console.log((notes.length || total) ? `CHANGED ${path}` : `same    ${path}`, notes.join('; '), total ? `moved ${total}: ${top}` : '');
  }
}

async function save() {
  const block = process.argv.includes('--block-tw');
  const wArg = process.argv.find(s => s.startsWith('--width='));
  const width = wArg ? +wArg.split('=')[1] : 1505;
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const ctx = await br.newContext({ viewport: { width, height: 941 } });
  const p = await ctx.newPage();
  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');
  if (block) await p.route(/\/build\/assets\/.*\.css/, r => r.abort());

  // Find one real address for each edit or detail page
  const pages = [...LISTS];
  const find = async (list, re) => {
    await p.goto(B + list, { waitUntil: 'load' });
    const href = await p.evaluate(s => { const m = [...document.querySelectorAll('main a[href]')].map(x => new URL(x.href).pathname).find(h => new RegExp(s).test(h)); return m || null; }, re);
    if (href) pages.push(href); else console.log('no link for', list, re);
  };
  await find('/categories', '/categories/edit/');
  await find('/products', '/products/edit/');
  await find('/variations', '/variations/edit/');
  await find('/orders', '/orders/(show|view)/|/orders/\\d+$');
  await find('/orders', '/orders/edit/');
  await find('/customers', '/customers/(show/)?\\d+');
  await find('/product-lists', '/product-lists/edit/');
  await find('/product-lists', '/product-lists/attach/');

  const out = {};
  for (const path of pages) {
    const errors = [];
    const onErr = e => errors.push(String(e.message || e).slice(0, 90));
    p.on('pageerror', onErr);
    const res = await p.goto(B + path, { waitUntil: 'load' });
    await p.waitForTimeout(450);
    p.off('pageerror', onErr);
    const data = await p.evaluate(() => {
      const els = [];
      for (const e of document.querySelectorAll('main *, .layout-navbar *, .content-footer *, .layout-menu *')) {
        const r = e.getBoundingClientRect();
        const c = e.className && e.className.baseVal === undefined ? String(e.className).trim().split(/\s+/).slice(0, 4).join('.') : '';
        els.push([e.tagName.toLowerCase() + (c ? '.' + c : ''), Math.round(r.left), Math.round(r.top + scrollY), Math.round(r.width), Math.round(r.height)]);
      }
      return { mode: document.compatMode, h: document.documentElement.scrollHeight, side: document.documentElement.scrollWidth > innerWidth, els };
    });
    out[path] = { status: res.status(), errors: [...new Set(errors)], ...data };
    console.log(res.status(), path, data.mode, 'h=' + data.h, data.side ? 'SIDE' : '', errors.length ? JSON.stringify(out[path].errors) : '');
  }
  fs.writeFileSync(`out/snap-${a}.json`, JSON.stringify(out));
  await br.close();
}

(mode === 'diff' ? Promise.resolve(diff()) : save()).then(() => process.exit(0));
