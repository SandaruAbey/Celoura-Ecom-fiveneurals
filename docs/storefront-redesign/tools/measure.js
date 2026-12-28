const { chromium } = require('playwright-core');
const fs = require('fs');
const S = process.argv[2], U = 'https://nest-frontend-v6.vercel.app/index-2';
const SEL = ['.header-area','.header-top','.header-middle','.header-wrap','.logo.logo-width-1','.logo img','.header-right','.search-style-2','.search-style-2 form','.search-style-2 select','.select2-container','.select2-selection','.search-style-2 input','.header-action-right','.header-action-2','.header-action-icon-2','.header-action-icon-2 > a:not(.mini-cart-icon)','.header-action-icon-2 img','.header-action-icon-2 span.lable','.pro-count','.header-bottom','.header-bottom .container','.header-nav','.main-categori-wrap','.categories-button-active','.main-menu','.main-menu > nav > ul > li','.main-menu > nav > ul > li > a','.main-menu > nav > ul > li > a.active','.hotline','.hotline img','.hotline p','.hotline p span',
'.home-slider','.home-slide-cover','.hero-slider-1','.single-hero-slider','.slider-content','.slider-content h1','.slider-content p','.form-subcriber','.form-subcriber input','.form-subcriber button','.slider-arrow','.slider-arrow-2','.slick-arrow','.slick-dots','.slick-dots li','.slick-dots li button','.banner-img','.banner-img.style-3','.banner-img.style-3 h2','.banner-img.style-3 .banner-text','.btn.btn-xs','.home-slider .col-lg-4','.home-slider .col-lg-7','.home-slider .col-lg-8','.home-slider .col-lg-9',
'.banners','.banners .banner-img','.banners .banner-img h4','.banners .banner-text','.banners .btn','.section-title','.section-title h3','.nav-tabs.links','.nav-tabs.links .nav-link','.nav-tabs.links .nav-link.active','.product-cart-wrap','.product-img-action-wrap','.product-img','.product-img img','.product-action-1','.product-action-1 a','.product-badges span','.product-badges .hot','.product-badges .sale','.product-badges .new','.product-content-wrap','.product-category a','.product-content-wrap h2','.product-content-wrap h2 a','.product-rate-cover','.product-rate','.product-rating','.product-card-bottom','.product-price','.product-price span','.product-price span.old-price','.add-cart a','.add-cart .add',
'.newsletter','.newsletter .position-relative','.newsletter-inner','.newsletter-content','.newsletter-content h2','.newsletter-content p','.newsletter-content .form-subcriber','.featured','.banner-left-icon','.banner-icon','.banner-text h3','.banner-text p','.footer-mid','.widget-about','.widget-about .logo','.footer-link-widget','.widget-title','.footer-list','.footer-list li','.footer-list li a','.contact-infor','.contact-infor li','.footer-bottom','.hotline.d-lg-inline-flex','.mobile-social-icon','.mobile-social-icon a','.copyright','.burger-icon'];
const PROPS = ['fontFamily','fontSize','fontWeight','lineHeight','letterSpacing','color','backgroundColor','backgroundImage','padding','margin','border','borderRadius','boxShadow','display','position','gap'];
const SKIP = ['none','normal','0px','rgba(0, 0, 0, 0)'];
const dump = (p, list) => p.evaluate(({ list, PROPS, SKIP }) => {
  const o = {};
  for (const s of list) {
    const e = document.querySelector(s);
    if (!e) continue;
    const r = e.getBoundingClientRect();
    if (!r.width && !r.height) { o[s] = 'hidden'; continue; }
    const c = getComputedStyle(e);
    const v = { rect: [r.left, r.top + scrollY, r.width, r.height].map(Math.round).join(',') };
    for (const k of PROPS) {
      let x = c[k];
      if (!x || SKIP.includes(x)) continue;
      if (k === 'fontFamily') x = x.split(',')[0];
      if (k === 'backgroundImage') x = x.slice(0, 40);
      if (k === 'border' && x.startsWith('0px')) continue;
      if (k === 'display' && x === 'block') continue;
      if (k === 'position' && x === 'static') continue;
      v[k] = x;
    }
    o[s] = v;
  }
  return o;
}, { list, PROPS, SKIP });
const panel = (p, sel) => p.evaluate(s => {
  const e = document.querySelector(s);
  if (!e) return null;
  const c = getComputedStyle(e), r = e.getBoundingClientRect();
  return { rect: [r.left, r.top, r.width, r.height].map(Math.round).join(','), vis: c.visibility, op: c.opacity, disp: c.display, pad: c.padding, rad: c.borderRadius, bor: c.border, sh: c.boxShadow, tr: c.transition.slice(0, 70), top: c.top };
}, sel);
(async () => {
  const br = await chromium.launch({ executablePath: '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: true });
  const p = await (await br.newContext({ viewport: { width: 1440, height: 900 } })).newPage();
  p.setDefaultTimeout(8000);
  await p.goto(U, { waitUntil: 'networkidle' });
  await p.waitForTimeout(1500);
  fs.writeFileSync(S + '/nest-measure.json', JSON.stringify(await dump(p, SEL)));
  const shot = (n, clip) => p.screenshot({ path: S + '/shots/ref-' + n + '.png', clip: clip || { x: 0, y: 0, width: 1440, height: 760 } });
  const beh = {};
  await p.click('.categories-button-active');
  await p.waitForTimeout(500);
  beh.browseClick = await panel(p, '.categories-dropdown-wrap');
  await shot('browse');
  beh.browseInner = await dump(p, ['.categories-dropdown-wrap ul li', '.categories-dropdown-wrap ul li a', '.categories-dropdown-wrap ul li img', '.categories-dropdown-wrap .more_categories', '.categori-dropdown-inner ul']);
  await p.click('.categories-button-active');
  await p.waitForTimeout(300);
  const icons = await p.$$('.header-action-2 .header-action-icon-2');
  for (let i = 0; i < icons.length; i++) {
    if (!(await icons[i].isVisible())) continue;
    await icons[i].hover();
    await p.waitForTimeout(500);
    beh['headerIcon' + i] = { label: (await icons[i].innerText()).split('\n')[0].slice(0, 20), panel: await panel(p, '.header-action-2 .header-action-icon-2:nth-child(' + (i + 1) + ') .cart-dropdown-wrap') };
    if (i >= 2) { beh['headerIcon' + i + 'inner'] = await dump(p, ['.header-action-2 .header-action-icon-2:nth-child(' + (i + 1) + ') .cart-dropdown-wrap li', '.header-action-2 .header-action-icon-2:nth-child(' + (i + 1) + ') .cart-dropdown-wrap li a']); }
    await shot('hdr' + i, { x: 760, y: 0, width: 680, height: 520 });
    await p.mouse.move(5, 600);
    await p.waitForTimeout(250);
  }
  const mi = await p.$('.main-menu > nav > ul > li:nth-child(3)');
  if (mi) {
    await mi.hover();
    await p.waitForTimeout(500);
    beh.submenu = await panel(p, '.main-menu > nav > ul > li:nth-child(3) .sub-menu');
    await shot('submenu');
    await p.mouse.move(5, 600);
    await p.waitForTimeout(250);
  }
  await p.evaluate(() => window.scrollTo(0, 700));
  await p.waitForTimeout(700);
  beh.sticky = await p.evaluate(() => {
    const e = document.querySelector('.sticky-bar');
    if (!e) return null;
    const c = getComputedStyle(e), r = e.getBoundingClientRect();
    return { cls: e.className, pos: c.position, top: r.top, h: r.height, sh: c.boxShadow, bg: c.backgroundColor };
  });
  await shot('sticky', { x: 0, y: 0, width: 1440, height: 240 });
  await p.evaluate(() => window.scrollTo(0, 0));
  await p.waitForTimeout(400);
  await p.hover('.home-slide-cover').catch(() => {});
  await p.waitForTimeout(500);
  beh.arrowsHover = await dump(p, ['.slider-arrow', '.slick-arrow']);
  await shot('hero-hover', { x: 0, y: 190, width: 1440, height: 660 });
  await p.screenshot({ path: S + '/shots/ref-full.png', fullPage: true });
  for (const [n, sel] of [['banners', '.banners'], ['tabs', '.product-tabs'], ['footer', 'footer']]) {
    const e = await p.$(sel);
    if (e) await e.screenshot({ path: S + '/shots/ref-' + n + '.png' }).catch(() => {});
  }
  const m = await (await br.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 })).newPage();
  await m.goto(U, { waitUntil: 'networkidle' });
  await m.waitForTimeout(1000);
  beh.mobile = await dump(m, ['.header-area', '.header-middle', '.header-bottom', '.header-wrap', '.logo img', '.burger-icon', '.header-action-2', '.home-slider', '.single-hero-slider', '.slider-content h1', '.slider-content p', '.form-subcriber', '.banner-img', '.product-cart-wrap', '.footer-mid']);
  await m.screenshot({ path: S + '/shots/ref-mobile.png' });
  fs.writeFileSync(S + '/nest-behaviour.json', JSON.stringify(beh));
  await br.close();
  const lines = [];
  const d = JSON.parse(fs.readFileSync(S + '/nest-measure.json'));
  for (const [k, v] of Object.entries(d)) lines.push(k + ' | ' + (v === 'hidden' ? 'hidden' : Object.entries(v).map(([a, b]) => a + '=' + b).join(' ')));
  console.log(lines.join('\n'));
  console.log('=== BEHAVIOUR ===');
  for (const [k, v] of Object.entries(beh)) console.log(k + ': ' + JSON.stringify(v).slice(0, 1400));
})().catch(e => { console.error(e.message.slice(0, 400)); process.exit(1); });
