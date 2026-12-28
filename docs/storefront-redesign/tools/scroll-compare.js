// Scrolls the reference and the local shop pages with a real mouse wheel, down to the end and back up, and reports
// what the side column does at each step. Usage: node scroll-compare.js <output folder>
const { chromium } = require('playwright-core');
const CHROME = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const S = process.argv[2], L = 'http://spices-ecom.test', R = 'https://nest-frontend-v6.vercel.app';
const TARGETS = [
  ['reference', R + '/shop-grid-right', '.theiaStickySidebar', '.col-lg-4-5'],
  ['ours /search, side column', L + '/search', '#sfShopSticky', '.sf-shop-sticky.is-main'],
  ['ours /category/cinnamon, side column', L + '/category/cinnamon', '#sfShopSticky', '.sf-shop-sticky.is-main'],
  ['ours /category/cinnamon, product side', L + '/category/cinnamon', '.sf-shop-sticky.is-main', '#sfShopSticky'],
  ['reference product page', R + '/shop-product-right', '.theiaStickySidebar', '.product-detail'],
  ['ours product page, side column', L + '/product/1', '#sfShopSticky', '.sf-shop-sticky.is-main'],
  ['ours short product page, product side', L + '/product/9', '.sf-shop-sticky.is-main', '#sfShopSticky'],
];
const SIZES = [[1440, 900], [1440, 700], [1920, 1080], [1280, 720]];
const STEP = 120;

const read = (p, side, main) => p.evaluate(([side, main]) => {
  const a = document.querySelector(side).getBoundingClientRect(), b = document.querySelector(main).getBoundingClientRect();
  return { y: Math.round(scrollY), sTop: Math.round(a.top), sBot: Math.round(a.bottom), sH: Math.round(a.height), mBot: Math.round(b.bottom), mH: Math.round(b.height), max: document.documentElement.scrollHeight - innerHeight };
}, [side, main]);

// Runs of steps: "scroll" = the column moved with the page, "held" = it stayed put while the page moved.
const summarise = samples => {
  const runs = [];
  for (let i = 1; i < samples.length; i++) {
    const dy = samples[i].y - samples[i - 1].y;
    if (!dy) continue;
    const moved = samples[i].sTop - samples[i - 1].sTop;
    const kind = Math.abs(moved) <= 2 ? 'held' : Math.abs(moved) >= Math.abs(dy) - 3 ? 'scroll' : 'partial';
    const last = runs[runs.length - 1];
    if (last && last.kind === kind) { last.to = samples[i].y; last.sTop = samples[i].sTop; last.sBot = samples[i].sBot; } else runs.push({ kind, from: samples[i - 1].y, to: samples[i].y, sTop: samples[i].sTop, sBot: samples[i].sBot });
  }
  return runs.map(r => `${r.kind} ${r.from}->${r.to} (column top ${r.sTop}, bottom ${r.sBot})`);
};

(async () => {
  const br = await chromium.launch({ executablePath: CHROME, headless: true });
  for (const [w, h] of SIZES) {
    console.log(`\n===== window ${w}x${h} =====`);
    for (const [name, url, side, main] of TARGETS) {
      const p = await (await br.newContext({ viewport: { width: w, height: h } })).newPage();
      p.setDefaultTimeout(30000);
      await p.goto(url, { waitUntil: 'networkidle' });
      await p.waitForTimeout(800);
      await p.mouse.move(w / 3, h / 2);
      const first = await read(p, side, main);
      const down = [first];
      for (let i = 0; i < 80; i++) {
        await p.mouse.wheel(0, STEP);
        await p.waitForTimeout(90);
        const s = await read(p, side, main);
        down.push(s);
        if (s.y >= s.max - 1) break;
      }
      const up = [down[down.length - 1]];
      for (let i = 0; i < 80; i++) {
        await p.mouse.wheel(0, -STEP);
        await p.waitForTimeout(90);
        const s = await read(p, side, main);
        up.push(s);
        if (s.y <= 0) break;
      }
      console.log(`\n${name}: column ${first.sH}px tall, products side ${first.mH}px tall, page scrolls ${first.max}px`);
      console.log(' down: ' + summarise(down).join('\n       '));
      console.log(' up:   ' + summarise(up).join('\n       '));
      await p.close();
    }
  }
  await br.close();
})().catch(e => { console.error(e); process.exit(1); });
