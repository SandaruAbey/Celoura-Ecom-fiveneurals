// Scans every admin page for leftover template blue, cyan or the old bright colours,
// and for text too pale to read. Reports each distinct case once.
const { chromium } = require('playwright-core');
const B = 'http://spices-ecom.test';
const PAGES = ['/dashboard', '/categories', '/categories/create', '/products', '/products/create', '/product-lists', '/product-lists/create', '/orders', '/variations', '/variations/create', '/customers', '/configurations', '/search-trackings', '/users', '/notifications', '/roles', '/activity-log', '/settings', '/profile'];
const scan = () => {
  const old = /^(90, 141, 238|13, 110, 253|102, 16, 242|0, 207, 221|57, 218, 138|255, 91, 92|253, 172, 65|123, 164, 241|219, 228, 243|240, 248, 255)/;
  const rgb = s => { const m = s && s.match(/rgba?\(([^)]+)\)/); return m ? m[1] : null; };
  const lum = c => { const a = c.split(',').slice(0, 3).map(v => { v = +v / 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; }); return .2126 * a[0] + .7152 * a[1] + .0722 * a[2]; };
  const cr = (a, b) => { const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p); return (x + .05) / (y + .05); };
  const bgOf = el => { for (let e = el; e; e = e.parentElement) { const c = getComputedStyle(e).backgroundColor, v = rgb(c); if (v && (v.split(',').length === 3 || +v.split(',')[3] > .9)) return v; } return '255, 255, 255'; };
  const name = e => e.tagName.toLowerCase() + (e.className && e.className.baseVal === undefined ? '.' + String(e.className).trim().split(/\s+/).slice(0, 3).join('.') : '');
  const out = new Set();
  for (const e of document.querySelectorAll('body *')) {
    const r = e.getBoundingClientRect();
    if (!r.width || !r.height) continue;
    const s = getComputedStyle(e);
    if (s.visibility === 'hidden' || s.display === 'none') continue;
    for (const k of ['color', 'backgroundColor', 'borderTopColor', 'fill']) {
      if (k === 'borderTopColor' && parseFloat(s.borderTopWidth) === 0) continue;
      const v = rgb(s[k]);
      if (v && old.test(v) && !(v.split(',').length === 4 && +v.split(',')[3] === 0)) out.add(`OLD ${k} ${v} ${name(e)}`);
    }
    const own = [...e.childNodes].some(n => n.nodeType === 3 && n.textContent.trim());
    if (own && +s.opacity > .9) {
      const c = rgb(s.color);
      if (c) { const ratio = cr(c, bgOf(e)); const large = parseFloat(s.fontSize) >= 24 || (parseFloat(s.fontSize) >= 18.66 && +s.fontWeight >= 700); if (ratio < (large ? 3 : 4.5)) out.add(`PALE ${ratio.toFixed(2)} ${name(e)} "${e.textContent.trim().slice(0, 24)}"`); }
    }
    const f = s.fontFamily.split(',')[0].replace(/"/g, '');
    if (!['Figtree', 'Fraunces', 'boxicons', 'Font Awesome 6 Free', 'Font Awesome 6 Brands', 'FontAwesome'].includes(f) && e.textContent.trim() && own) out.add(`FONT ${f} ${name(e)}`);
  }
  return [...out];
};
(async () => {
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const ctx = await br.newContext({ viewport: { width: 1505, height: 941 } });
  const p = await ctx.newPage();
  await p.goto(B + '/login', { waitUntil: 'load' });
  await p.fill('input[name=email]', 'admin@auth.com');
  await p.fill('input[name=password]', '123456');
  await p.press('input[name=password]', 'Enter');
  await p.waitForLoadState('load');
  const seen = new Map();
  for (const path of PAGES) {
    const res = await p.goto(B + path, { waitUntil: 'load' });
    await p.waitForTimeout(350);
    if (res.status() !== 200) console.log('STATUS', res.status(), path);
    for (const line of await p.evaluate(scan)) { if (!seen.has(line)) seen.set(line, path); }
  }
  const rows = [...seen.entries()].map(([l, pg]) => `${l}  [${pg}]`).sort();
  console.log(rows.length, 'distinct cases');
  console.log(rows.slice(0, 70).join('\n'));
  await br.close(); process.exit(0);
})();
