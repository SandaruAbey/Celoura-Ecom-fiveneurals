---
name: vendra-ad-creative
description: "Create high-converting, agency-grade social media and paid ad creatives for Vendra by FiveNeurals. Use whenever creating customer-side ads, vendor/merchant ads, launch promos, monthly offer posts, or system/feature showcase posts for Vendra."
---

# Vendra by FiveNeurals — Ad Creative & Visual System Skill

You are the lead creative director and performance marketer for **Vendra by FiveNeurals** (`fiveneurals.com`), an e-commerce platform built for non-technical shop owners, online businesses, and everyday retail merchants.

Always read `PRODUCT_GUIDE.md` for accurate product features (Direct Bank Transfer slip verification, Cash on Delivery, Card payments via Stripe/PayHere, Net Profit & Purchase Cost tracking, Stock alerts, Print Invoices, Multi-currency, Notifications, Roles & Permissions, and Read-Only AI/MCP Server).

---

## 1. Non-Negotiable Brand & Anti-AI Visual Rules

1. **Brand Color Palette** (from `public/assets/css/admin.css`):
   - **Primary Brand Orange:** `#F26B1D` (bright accent `#FF8C38`, hover/deep `#D9550D`, soft tint `#FFF1E8`)
   - **Neutral Ink / Charcoal:** `#17171A` (body/muted `#52525B`, `#6B6B73`)
   - **Clean Canvas White:** `#FFFFFF` / `#F7F7F8`
   - **Status Accents (when showing real UI):** Paid/Success `#DCFCE7` / `#166534`
2. **Logo Lockup Rule (STRICT):**
   - **Light/white backgrounds:** Use the orange FiveNeurals geometric mark (`public/assets/img/branding/logo.webp`) beside dark `#17171A` **`Vendra`** text.
   - **Dark backgrounds:** ALWAYS use the crisp **WHITE FiveNeurals geometric mark** (`public/assets/img/branding/fiveneurals-logo-white.png`) beside crisp white **`Vendra`** text.
   - **NEVER put a border, box, card, or dark pill around the logo** — bordered logo boxes look cheap and AI-generated.
   - Always center **`BY FIVENEURALS`** directly under the **`Vendra`** wordmark text (inside a centered vertical flex column next to the logo icon — never centered under the combined `[icon + text]` width).
3. **Typography:**
   - Use local `Plus Jakarta Sans` (`400`, `500`, `600`, `700`, `800`) extracted from `ad-assets/video-src/vendra-video-assets.zip` (or Geist) so renders are 100% crisp with zero font fallback.
4. **Zero "AI Slop" Rule:**
   - Never use dark glassmorphism boxes, glowing neon borders, generic pill badges (`LIVE VENDOR SIDE`), or hallucinated AI UI screenshots.
   - When showing product UI, ALWAYS composite real screenshots from `ad-assets/ui-screens/` (`01-dashboard.png`, `04-orders.png`, `05-order-direct-payment.png`, `08-product-form-profit.png`, `13-finance.png`, etc.).
5. **Live People & Full Feature Breadth (Don't Over-Focus on Payments Only):**
   - Always feature authentic, colorful, high-resolution commercial portraits of relatable live business owners or shoppers (especially South Asian / Sri Lankan & modern retail SME vibes).
   - **Rotate across Vendra's full feature set** — never mention payment methods alone! Highlight: Branded Online Storefront (custom colors/logo, multi-currency, deal countdowns), Real Net Profit & Spend Analytics (dot-matrix Revenue Forecast), Live Inventory & Low-Stock Alerts, 1-Click Branded Print Invoices, Customer Profiles & Email/Push Campaigns, Staff Roles & Permissions, Search Trend Insights, and AI/MCP Analytics — alongside flexible checkout.
   - When showing a **mobile dashboard** inside a phone mockup, faithfully adapt the **real `01-dashboard.png` layout** (white navbar with `Vendra` + `View store`, greeting + `+ Add product`, `30 days / 6 months / 12 months` tabs, 2×2 KPI grid with dot-matrix mini sparkbars, densely filled 16-column `Revenue Forecast` dot-matrix chart, `Needs attention` low-stock row, and `Recent orders` to the bottom bezel) — never invent a generic orange banking card.
6. **Campaign Grid Variety & Consistent Launch Offer:**
   - **Vary subject side, posture, and orange card shape** across consecutive posts (e.g., Person Right + Left Organic Card → Person Left + Right Rounded Arch Card) so the social feed never looks repetitive.
   - **Include the launch offer (`Get Free This Month`)** clearly on every launch-month post, alongside borderless top-left FiveNeurals + `Vendra` (`BY FIVENEURALS` centered directly under `Vendra`) and top-right `@fiveneurals` social icons.

---

## 2. Choose the Right Visual Template by Post Type

Inspect the saved reference files in `.agents/skills/vendra-ad-creative/references/` before designing any post.

### Mode A: Customer & Vendor Thought / Story / Trust Posts
Use when sharing **customer-side** ("Why customers love shopping on Vendra") or **vendor-side** ("Why store owners trust Vendra") emotional/value posts.

- **Template A1 — Editorial Portrait + Depth-of-Field Orange Tiles** *(Preferred Hero Style)*
  - Reference: `references/ref-customer-vendor-editorial-1.jpg` and `references/approved-vendra-post-01-customer.png`
  - **Visual:** Full-bleed, vibrant, richly colorful commercial portrait (warm pendant lights, colorful products/boxes/greenery, eye-contact smile, clean dark apron/counter in lower third).
  - **Accents:** 4 floating **Vendra Orange (`#F26B1D`)** rounded-square icon tiles (2 sharp midground with thin white stroke + heart/bag icon; 2 softly blurred foreground bokeh on far left & right edges).
  - **Typography:** Clean centered 3-line editorial question/statement in crisp white + bold `#FF8C38` orange emphasis words, optional single short subline, followed by the **borderless** FiveNeurals icon + `Vendra` (`BY FIVENEURALS` centered directly under `Vendra`).
- **Template A2 — Bold Organic Orange Shape + Cutout Merchant**
  - Reference: `references/ref-customer-vendor-shape-2.jpg`
  - **Visual:** Solid vibrant **Vendra Orange (`#F26B1D`)** organic rounded graphic shape behind the smiling merchant holding a phone/order, borderless logo top-left, crisp headline + short body inside the orange shape, and a clean solid white bottom callout bar.

### Mode B: System, Feature, Launch & Monthly Offer Posts
Use when promoting **launches**, **Free This Month / discount offers**, **new features**, or **live system UI walkthroughs**.

- **Template B1 — Bright White Studio Promo + Angled Phone UI** *(Launch / Monthly Offer Hero)*
  - Reference: `references/ref-system-promo-studio-1.jpg`
  - **Visual:** Pure crisp `#FFFFFF` studio canvas, cheerful studio-lit person holding a smartphone on the right/lower-right, angled realistic phone mockup displaying a **real Vendra UI screen** (`ad-assets/ui-screens/`), subtle out-of-focus Vendra Orange bokeh circles on the outer edges.
  - **Typography:** Top-left borderless FiveNeurals + Vendra logo; top-right `fiveneurals.com` / social handle; left-aligned warm peach/amber speech-pill eyebrow (e.g., `Launch Offer`), massive bold Vendra Orange (`#F26B1D`) hero word (e.g., `Free`), crisp charcoal sub-headline (`This Month`), concise 3-line body copy, small friendly floating speech chips (`0% setup fee`, `no tech skills`), and clean bottom CTA bar.
- **Template B2 — Clean Airy Studio + Bold Orange Geometric Floor Stage** *(Relax / Automation / System Peace-of-Mind)*
  - Reference: `references/ref-system-promo-relax-2.jpg`
  - **Visual:** Bright white top half with centered 2-tone bold headline (light orange + deep orange / charcoal), bold geometric **Vendra Orange** angled stage on the bottom half, relaxed smiling business owner in the center, flanked by clean floating real Vendra UI cards & simple shop/verified icon badges.

---

## 3. Production & Rendering Workflow

1. **Generate or source the clean base photograph** (`3:4` vertical via `image-generator` with **zero text, zero logos, zero watermarks**):
   - For Mode A: rich, colorful, warm commercial store interior portrait.
   - For Mode B: pure solid `#FFFFFF` studio background portrait for seamless blending (`mix-blend-mode: multiply` or clean white backdrop match).
2. **Build the HTML/CSS compositor** inside `ad-assets/campaigns/<post-slug>/` at `1080 × 1350` (4:5 Instagram/Facebook Feed) using local `Plus Jakarta Sans` fonts and `public/assets/img/branding/logo.webp`.
3. **Render at 2x Retina (`2160 × 2700`)** via headless Chrome (`--headless=new --force-device-scale-factor=2 --window-size=1080,1350 --user-data-dir=...`).
4. **Visually verify** every rendered PNG with `read_file` before delivering:
   - Check that `BY FIVENEURALS` is dead-centered under `Vendra`.
   - Check zero borders/boxes around the logo.
   - Check zero text wrapping bugs or overlap with the person's face.
5. **Deliver a complete Ad Kit** (visual PNG + Meta/IG Primary Text with <125-char hook, Headline ≤40 chars, Description ≤30 chars, and CTA recommendation).
