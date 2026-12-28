const { chromium } = require('playwright-core');
const S = process.argv[2], U = 'https://nest-frontend-v6.vercel.app/index-2';
const PROPS = ['fontFamily', 'fontSize', 'fontWeight', 'lineHeight', 'color', 'backgroundColor', 'padding', 'margin', 'border', 'borderRadius', 'boxShadow', 'display', 'position'];
const SKIP = ['none', 'normal', '0px', 'rgba(0, 0, 0, 0)'];
const DUMP = {
  daily: ['.section-title', '.section-title h3', '.nav-tabs', '.nav-tabs .nav-link', '.banner-img.style-2', '.banner-img.style-2 h2', '.banner-img.style-2 .btn', '.product-cart-wrap', '.product-img-action-wrap', '.product-content-wrap', '.product-content-wrap h2', '.product-rate-cover', '.product-price', '.product-price span', '.product-price span.old-price', '.sold', '.progress', '.progress-bar', '.font-xs', '.btn.w-100', '.sold .btn', '.product-badges span', '.slider-arrow-2', '.slider-arrow-2 span', '.slick-arrow'],
  deals: ['.section-title', '.section-title h3', '.section-title a', '.product-cart-wrap', '.product-img', '.deals-countdown-wrap', '.deals-countdown', '.countdown-section', '.countdown-amount', '.countdown-period', '.deals-content', '.deals-content h2', '.product-rate-cover', '.font-small', '.product-card-bottom', '.product-price', '.product-price span', '.add-cart .add'],
  lists: ['.section-title', '.section-title.style-1', '.col-xl-3', 'h4', '.product-list-small', '.product-list-small article', 'figure', 'figure img', '.title-small', 'h6', '.product-rate-cover', '.product-price', '.product-price span'],
  cats: ['.section-title', '.section-title h3', '.title', 'h3', '.carausel-10-columns', '.card-1', '.card-1 figure', '.card-1 img', '.card-1 h6', '.card-1 span', '.slider-arrow-2', '.slider-arrow', '.slick-arrow', 'a'],
};
const dump = (el, list) => el.evaluate((root, { list, PROPS, SKIP }) => {
  const out = {};
  for (const s of list) {
    const e = [...root.querySelectorAll(s)].find(x => x.getBoundingClientRect().width > 0);
    if (!e) continue;
    const r = e.getBoundingClientRect(), c = getComputedStyle(e);
    const v = { rect: [r.left, r.top + scrollY, r.width, r.height].map(Math.round).join(',') };
    for (const k of PROPS) { let x = c[k]; if (!x || SKIP.includes(x)) continue; if (k === 'fontFamily') x = x.split(',')[0]; if (k === 'border' && x.startsWith('0px')) continue; if (k === 'display' && x === 'block') continue; if (k === 'position' && x === 'static') continue; v[k] = x; }
    out[s] = v;
  }
  return out;
}, { list, PROPS, SKIP });
(async () => {
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  p.setDefaultTimeout(45000);
  await p.goto(U, { waitUntil: 'networkidle' });
  await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } window.scrollTo(0, 0); });
  await p.waitForTimeout(800);
  const secs = await p.$$('section');
  const map = {};
  for (const [i, s] of secs.entries()) {
    const info = await s.evaluate(e => ({ cls: e.className, h3: (e.querySelector('h3,h4')?.textContent || '').trim().slice(0, 30), h: Math.round(e.getBoundingClientRect().height), y: Math.round(e.getBoundingClientRect().top + scrollY) }));
    console.log('section', i, JSON.stringify(info));
    if (/Daily Best/.test(info.h3)) map.daily = s;
    if (/Deals/.test(info.h3)) map.deals = s;
    if (/Top Selling/.test(info.h3)) map.lists = s;
    if (info.cls.includes('popular-categories')) map.cats = s;
  }
  for (const [name, el] of Object.entries(map)) {
    console.log('=== ' + name + ' ===');
    const d = await dump(el, DUMP[name]);
    for (const [k, v] of Object.entries(d)) console.log(k + ' | ' + Object.entries(v).map(([a, b]) => a + '=' + b).join(' '));
    await el.scrollIntoViewIfNeeded(); await p.waitForTimeout(400);
    await p.evaluate(() => document.querySelector('.sticky-bar')?.style.setProperty('display', 'none'));
    await el.screenshot({ path: S + '/shots/ref2-' + name + '.png' });
  }
  const card = map.daily && await map.daily.$('.product-cart-wrap');
  if (card) { await card.hover(); await p.waitForTimeout(400); console.log('daily card hover shadow', await card.evaluate(e => getComputedStyle(e).boxShadow)); }
  await br.close();
})().catch(e => { console.error(e.message.split('\n').slice(0, 3).join(' | ').slice(0, 300)); process.exit(1); });
