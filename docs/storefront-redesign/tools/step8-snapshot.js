// Records the position and style of every visible element on every customer page, to prove a cleanup changed nothing.
// Usage: node step8-snapshot.js <output folder> <label> [block-pattern]
//        node step8-snapshot.js <output folder> --diff <label a> <label b>
// block-pattern: a request URL to refuse, to see what depends on a file before deleting it.
const { chromium } = require('playwright-core');
const { execFileSync } = require('child_process');
const fs = require('fs');
const S = process.argv[2], B = 'http://spices-ecom.test', ROOT = '/Users/malithjayasinghe/Developer/spices-ecom';
const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const WIDTHS = [[390, 844], [768, 1024], [1024, 768], [1440, 900]];
const GUEST = ['/', '/search', '/search?q=cinnamon', '/categories/list', '/product/3', '/about', '/contact', '/login', '/register', '/forgot-password', '/send-verify-email/a@example.com', '/no-such-page'];
const CUSTOMER = ['/', '/product/1', '/cart', '/cart/checkout', '/my-profile', '/my-orders', '/my-profile?tab=address', '/my-profile?tab=details'];
const PROPS = ['color', 'backgroundColor', 'fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'letterSpacing', 'textTransform', 'textDecorationLine', 'display', 'position', 'zIndex', 'marginTop', 'marginRight', 'marginBottom', 'marginLeft', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft', 'borderTopWidth', 'borderTopColor', 'borderBottomWidth', 'borderBottomColor', 'borderTopLeftRadius', 'boxShadow', 'opacity', 'transform', 'cursor', 'objectFit', 'listStyleType', 'gridTemplateColumns', 'justifyContent', 'alignItems', 'gap'];

function diff(a, b) {
  const A = JSON.parse(fs.readFileSync(`${S}/snap-${a}.json`)), Bb = JSON.parse(fs.readFileSync(`${S}/snap-${b}.json`));
  let total = 0;
  for (const page of Object.keys(A)) {
    const x = A[page], y = Bb[page] || {}, lines = [];
    const heightA = x.__height, heightB = y.__height;
    if (heightA !== heightB) lines.push(`  PAGE HEIGHT ${heightA} -> ${heightB}`);
    for (const key of new Set([...Object.keys(x), ...Object.keys(y)])) {
      if (key === '__height') continue;
      if (!x[key]) { lines.push(`  added   ${key}`); continue; }
      if (!y[key]) { lines.push(`  removed ${key}`); continue; }
      const changes = [];
      for (let i = 0; i < x[key].length; i++) if (x[key][i] !== y[key][i]) changes.push((i === 0 ? 'rect' : PROPS[i - 1]) + ': ' + x[key][i] + ' -> ' + y[key][i]);
      if (changes.length) lines.push(`  ${key} | ${changes.join('; ').slice(0, 240)}`);
    }
    if (lines.length) { total += lines.length; console.log(`\n${page} (${lines.length})`); lines.slice(0, Number(process.env.MAX || 12)).forEach(l => console.log(l)); }
  }
  console.log(`\nTOTAL differences: ${total}`);
}

if (process.argv[3] === '--diff') { diff(process.argv[4], process.argv[5]); process.exit(0); }
const label = process.argv[3], block = process.argv[4];

const capture = page => page.evaluate(PROPS => {
  const out = { __height: document.documentElement.scrollHeight };
  const path = el => {
    const parts = [];
    for (let e = el; e && e !== document.body; e = e.parentElement) {
      let i = 0, s = e;
      while ((s = s.previousElementSibling)) if (s.tagName === e.tagName) i++;
      const id = e.id ? '#' + e.id : '';
      const cls = typeof e.className === 'string' ? e.className.split(/\s+/).find(c => c.startsWith('sf-')) : '';
      parts.unshift(e.tagName.toLowerCase() + id + (cls ? '.' + cls : '') + (i ? `:${i}` : ''));
    }
    return parts.join('>');
  };
  document.querySelectorAll('body *').forEach(el => {
    if (['SCRIPT', 'STYLE', 'NOSCRIPT', 'BR'].includes(el.tagName) || el.closest('svg') && el.tagName !== 'svg') return;
    // Sliders and countdowns move by themselves.
    if (el.closest('.sf-hero-slide, .sf-hero-track, [data-countdown], .sf-countdown')) return;
    const r = el.getBoundingClientRect();
    if (r.width === 0 && r.height === 0) return;
    const c = getComputedStyle(el);
    if (c.visibility === 'hidden') return;
    out[path(el)] = [[r.left, r.top + scrollY, r.width, r.height].map(Math.round).join(',')].concat(PROPS.map(p => p === 'fontFamily' ? c[p].split(',')[0] : c[p]));
  });
  return out;
}, PROPS);

(async () => {
  const br = await chromium.launch({ executablePath: CHROME, headless: true });
  const result = {};
  const run = async (who, urls, width, height) => {
    const ctx = await br.newContext({ viewport: { width, height } });
    if (block) await ctx.route(new RegExp(block), r => r.abort());
    const p = await ctx.newPage(); p.setDefaultTimeout(45000);
    await p.addInitScript(() => { window.addEventListener('DOMContentLoaded', () => { const s = document.createElement('style'); s.textContent = '*,*::before,*::after{transition:none!important;animation:none!important;scroll-behavior:auto!important}'; document.head.appendChild(s); }); });
    if (who === 'customer') {
      await p.goto(B + '/login', { waitUntil: 'networkidle' });
      await p.fill('#email', 'buyer@example.com');
      await p.fill('#password', 'Sup3r-Secret-Pass!');
      await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle' }), p.click('.sf-auth-form button[type=submit]')]);
    }
    for (const u of urls) {
      await p.goto(B + u, { waitUntil: 'networkidle' });
      await p.waitForTimeout(250);
      result[`${who} ${width} ${u}`] = await capture(p);
      if (width === 390 || width === 1440) await p.screenshot({ path: `${S}/shots/${label}-${who}-${width}-${u.replace(/\W+/g, '_') || 'home'}.png` });
    }
    await ctx.close();
  };
  // A fixed cart, so the pages that need one have something to show.
  execFileSync('herd', ['php', 'artisan', 'tinker', '--execute=' + "$u=App\\Models\\User::where('email','buyer@example.com')->first();App\\Models\\Cart::where('user_id',$u->id)->delete();App\\Models\\Cart::create(['user_id'=>$u->id,'product_id'=>3,'quantity'=>2,'price'=>App\\Models\\Product::find(3)->sellingPrice(),'total'=>2*App\\Models\\Product::find(3)->sellingPrice(),'status'=>'pending','variation'=>'[]']);echo 1;"], { cwd: ROOT });
  for (const [w, h] of WIDTHS) {
    await run('guest', GUEST, w, h);
    await run('customer', CUSTOMER, w, h);
  }
  fs.writeFileSync(`${S}/snap-${label}.json`, JSON.stringify(result));
  console.log(label + ': ' + Object.keys(result).length + ' pages, ' + Object.values(result).reduce((n, x) => n + Object.keys(x).length, 0) + ' elements');
  await br.close();
})();
