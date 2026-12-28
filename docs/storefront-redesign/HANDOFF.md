# Storefront redesign: handoff

Last updated: 2026-11-11. Update this file at the end of every step.

## Current state (read first)

Work is on `feature/premium-look`. The owner pushed it once; check `git status -sb` for newer local commits. **Ask before pushing or merging.** The storefront's Step 9 result below lists what was done there. **The current work is the admin panel: see "Admin panel" below. Shared parts, Dashboard, Categories and Products are done and the owner is happy with them. Orders, Variations, Collections and Customers are rebuilt and waiting for the owner's review. Configurations (with multi-currency), Search Terms and Users (now Staff) are rebuilt too. Notifications is next.**

The owner will show this system to a client, so it must look attractive. It is still in development, so test orders and sample data changes need no approval.

How the owner likes to work:

- Replies in simple English. When they ask "what do you think?", answer and recommend first, and build only once they agree. When they ask for a change, make it and let them judge it on the real site.
- A screenshot from the reference usually shows one idea, such as a card style. Do not copy its colours or anything else unless asked.
- Photos stay pure, with no colour layer or gradient. Keep the Forest and Cinnamon colours. Wording, content and prices wait unless raised.
- Commit each finished change. Update this file. Say honestly what was and was not tested.

Waiting on the owner:

- **Prices (AUD, pack size, price per 100 g):** on hold until they finish some configuration. Do not start or ask.
- **Category icons:** the same feather icon shows on all 8 tiles. They said to think about it later. Recommended: a real photo in each tile, otherwise a different line icon for each spice.
- **Other sample products:** recommended next, before the client demo. Popular Products and Daily Best Sells still show a product called "tset", "Sample Spice" names, "No product image" boxes and some cartoons. Only the four Grade 1 products have photos.

Smaller open items:

- The header and phone menus still say "Login", and the sign-up link says "Create here". "Deals" sits close to "Home" in the nav at 1024 wide.
- The newsletter uses the same photo as the second hero slide. On the second slide, a few loose pods sit behind the small text at some widths, most around 1200 wide. Its phone view was not looked at after the last change.
- The 404 page still has cartoon art.
- Content step: wording, payment names ("Payhere", "Stripe"), whether Cash on Delivery suits international orders, Terms and Privacy pages, the WhatsApp message (still says "Ceylon Harvest"), and the store's own photos. Stock photos must not be presented as the actual product, and the cinnamon deal photo may be cassia.
- Reaching a payment page and leaving keeps an unpaid order, so these build up. Automatic cleanup is worth adding.

Not tested yet: real Stripe and PayHere payments, Safari, real phones, and a screen reader. Admin sections not yet rebuilt have only had their look and libraries changed.

Research: `research_notes/Premium spice store design brief/` is untracked and has no final report. Australian rules, payments and delivery were not researched. A moringa import concern came up but was never verified.

Tests: the last full run had 222 of 224 passing, with the 2 known `ProfileTest` failures.

Local sample data now includes test orders #49 to #52, and the `buyer@example.com` cart is empty. Pexels search pages block automated browsers: do not bypass this. Use web search, and fetch photos from `images.pexels.com` by ID.

## Admin panel (current work)

The owner has moved to the admin panel, section by section, fixing issues and keeping it consistent. All 27 pages use `layouts/app.blade.php`.

Agreed order: shared parts first (**done, look approved by the owner**), Dashboard (**rebuilt, approved by the owner**), Categories (**rebuilt**; the owner chose it before Orders), Products (**rebuilt**), Orders (**rebuilt**), Variations (**rebuilt**), Collections (**rebuilt**, was Product Lists), Customers (**rebuilt**), Configurations (**rebuilt**, with multi-currency), Search Terms (**rebuilt**), Users (**rebuilt**, now Staff), then **Notifications (next)**, Roles, Activity, Settings. The owner reviews each section.

Waiting on the owner, for the admin panel:

- **Orders:** should cancelling an order return its items to stock? Recommended yes. Ask when starting Orders.
- **Dashboard:** the owner said it is perfect, but did not answer directly on these: Sales count cash on delivery before the cash is collected (recommended), low stock is 10 or fewer, and which time zone to use (`APP_TIMEZONE` is `Asia/Dubai` here, and Sri Lanka was suggested). Open question 12 is the same point.
- **Category photos:** the owner will upload them later, so do not add any. Uploads work, but showing them on the store was not checked with a real image.

### Shared parts: what was done

- **Credit:** FiveNeurals, the owner's company: <https://www.fiveneurals.com/>. UDARAX is one member and must not be credited. The footer has the store's copyright on the left and "Developed by FiveNeurals" on the right.
- **Name and logo:** `APP_NAME` is now "Serendib Aromas" and `MAIL_FROM_NAME` uses the store name. **Set `APP_NAME`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME` on the server.** The three customer emails no longer send from `admin@udarax.me`. The Shopify-like logo is replaced: `logo.webp`, `logo-white.webp` and `logo-white-old.webp` were drawn from the Quill S SVGs, because the Settings page uploads into those files and the sidebar reads `logo-white-old.webp`. Settings' Site Name and logo uploads keep working. `logo-old.webp` and `logo_old.png` are unused and were left alone.
- **Colours and fonts:** all in `public/assets/css/admin.css`, using `--ad-` tokens. Do not edit the template's files. Forest sidebar, Cinnamon main buttons, neutral `#f6f5f1` page, white cards, Figtree everywhere, Fraunces on `main h1` and `h3.card-title` only. Badges, table headers and row buttons share one style. The sidebar colour stays in `demo.css`, because Settings' Side Menu Color rewrites it there.
- **Chart colours** are in the scripts in `dashboard.blade.php`.
- **Libraries:** the layout loads jQuery 3.6.1 and Select2 4.0.13 once, in the head, from the local copies. **Do not load them again on a page.** Removed: jQuery and Select2 from outside sites, ApexCharts, typeahead, i18n, flag icons, Font Awesome from an outside site, Tailwind and Alpine. The dashboard's Chart.js is now the local copy of the same version. Bootstrap stays, by the owner's agreement.
- **Tailwind is gone from the admin panel:** `@vite` was its only use on any page. Paging uses `Paginator::useBootstrapFive()`, which customer pages do not notice because they pass `components.pagination`. Profile and its components (`x-text-input`, `x-primary-button` and others) are now Bootstrap. The "Saved." message no longer fades. The owner agreed to delete the Tailwind, Alpine and Vite packages and config, `public/build`, `resources/css/app.css`, `resources/js/*`, `layouts/navigation.blade.php`, and the `x-modal`, `x-dropdown` and `x-nav-link` components. The project no longer has a Node build, so deploys need no `npm` step.

Bugs fixed along the way:

- **The admin menu could not be opened on phones and tablets**, because the layout never loaded `main.js`. It does now, along with `config.js`.
- **8 pages ran in the browser's old quirks mode**, because scripts printed before `<!DOCTYPE>`: Settings, Configurations, Roles, Notifications, and the Categories and Variations create and edit pages. Use `@push('styles')` for anything above `<x-app-layout>`.
- **Scripts crashed with `$ is not defined`** on Customers, Search Terms, Activity and the Product List create page.
- Zooming on phones was blocked by the viewport setting. Addresses like `../../assets` only worked two folders deep, and now use `asset()`.
- Pale text that failed the readability limit, including Configuration and Settings step subtitles and form hints.

Tested in Chrome, with `tools/admin-snap.js`, `admin-blue.js` and `admin-behave.js`: a recording of every element on 25 pages before and after, a scan of 19 pages for old colours, old fonts and pale text (none left), and 23 real-click checks: charts, top bar menus, delete confirmation, paging, Select2, steps, colour picker, Profile save and errors, phone menu. The Profile delete box was tested with a wrong password only. `phpunit`: only the 2 known `ProfileTest` failures. **Not tested:** hover and focus states by eye on every page, Safari, real phones, saving on most admin forms (create, edit and delete of real records), and uploading a logo or changing the menu colour in Settings.

### Dashboard: what was done

Rebuilt from scratch, with the owner's permission to drop the old structure. `app/Services/DashboardReport.php` calculates everything, `DashboardController` only passes it on, and `dashboard.blade.php` with `dashboard/kpi.blade.php` shows it. Styles are the `ad-` classes in `admin.css`. `tests/Feature/DashboardTest.php` has 16 tests.

- **Definitions, for the owner to check:** a sale is `Order::scopeSale()`: placed (paid, or cash on delivery even if not paid yet) and not cancelled. Sales include the delivery fee, but Sales by category and Top products use item totals, so they add up to less. The old Total Revenue counted paid orders only. Low stock is 10 or fewer (`Product::LOW_STOCK_LIMIT`).
- **Period** is in the address (`?period=7`, `30`, `90`, `12m`), so reload, Back and bookmarks work. Each figure compares with the period of the same length just before. The chart is by day, by week for 90 days, and by calendar month for 12 months. Today counts as a full day in the comparison.
- **Needs attention** is not affected by the period, and each row links to a list with the same count, using `placed=1` on `/orders` and `stock_level=low|out` on `/products`. The order list's status filter now finds both spellings of cancelled.
- **Removed `/dashboard/analytics`**, which showed revenue and order totals without a login.
- **Permissions:** panels follow `view_order_management`, `view_product_management` and `view_customer_management`, so other staff roles do not see sales. The route itself is still open to any role except `user`.
- **Dates use `APP_TIMEZONE`**, which is `Asia/Dubai` here, for the greeting and day boundaries. See open question 12.
- **Phones:** the page margin is 16px below 768 wide on every admin page, not 35px. Recent orders hides Payment, then Placed, then Customer as it narrows, so Total always shows. Payment also hides from 1200 to 1499 wide, where the side column is beside it.
- A logo replaced under the same file name was stuck in browsers, so its address now has a version.

Tested: figures compared with separate plain SQL on MySQL, `tools/admin-dash.js` (periods, Back, attention rows against their lists, row clicks, keyboard, 14 widths from 320 to 1920, table overflow, photos), and the scan and click checks above. **Not tested:** Safari, real phones, a screen reader, or a store with years of orders, where the order date column has no index.

### Categories: what was done

Rebuilt, and **this is the pattern for the remaining sections**: `ad-page`, `ad-page-head`, `ad-toolbar`, `ad-table`, `ad-empty`, `ad-form-grid` in `admin.css`, one shared form partial, a `FormRequest`, `<x-admin-toasts />` for messages (replacing each page's 40-line `.alertbox`, swap it as each section is reviewed), one shared delete modal filled from `data-` attributes, and `permission:` on each route. `tests/Feature/CategoryManagementTest.php` has 20 tests, and `tools/admin-categories.js` uses a throwaway category.

- **A category with products cannot be deleted**, because the database deletes its products with it, along with their reviews, photos and cart lines (`onDelete('cascade')`). The old box did not warn about this. The server refuses too, not only the screen.
- Delete is now `DELETE`, and the switch is `POST`, each with a token. They were plain links. `categories/remove-image` is gone: the form's Remove this image box does it on save.
- Each action checks its own permission on the server. Before, only the buttons were hidden. Staff who are not admins can still only change categories they added (`Category::canBeManagedBy()`).
- **The web address no longer changes with the name.** Renaming used to change it silently, which breaks shared links and the home page cards that use `$promoPhotos` slugs. It can be edited by hand, and there is a warning.
- Saving no longer replaces who added the category. Replaced and removed images leave no file behind, and files get generated names. SVG is refused, as it can carry scripts.
- Fixed: a successful delete ended in an error, because it redirected to `categories.index`, which does not exist. Mistakes in the form showed nothing and lost what was typed. Technical error text could reach the screen. The count showed only one page's rows.
- **AI helper:** only on the Add page when `AI_CHAT_URL` is set, and hidden unless the service answers. It no longer has `localhost:8080` written in. Replies are written as text, where they used to be inserted as HTML. Tested with a stand-in service, **not the real one**.
- Hiding a category now hides its products everywhere on the store. See Products below.

Tested: 20 PHP tests, and 61 real-click checks in Chrome: add, errors, image rules, search, edit, switch, both delete cases, AI, and 3 pages at 11 widths from 320 to 1920. **Not tested:** Safari, real phones, a screen reader, staff accounts in a browser (permissions are covered by PHP tests), and a real AI service.

### Products: what was done

Rebuilt on the Categories pattern. `ProductRequest`, `products/form.blade.php`, `<x-admin-image-field>` and `public/assets/js/admin-forms.js` (also used by Categories). `tests/Feature/ProductManagementTest.php` has 24 tests, `HiddenProductsTest.php` has 9, and `tools/admin-products.js` uses a throwaway product and briefly hides Ceylon Tea, then shows it again.

- **Hidden means hidden, by the owner's decision.** `Product::scopeOnStore()` and `isOnStore()` need both the product and its category switched on. **Use them for anything customers see, never `where('is_active', true)` alone.** They cover home, shop, side column counts and top price, suggestions, deals, related items, adding to cart and cart lines. Customers get a 404 on a hidden product's page, and staff get a preview with a note.
- **A product on past orders cannot be deleted**, only hidden, so orders keep their details. Deleting a new one clears its photos, related links and product list rows, as those two tables have no database link.
- **Stock has one source:** saving sets `is_stock_available` from the quantity, so the two cannot disagree. The stock toggle is gone. The list has a number box that saves when changed. **`available_qty` is a text column,** so compare it through `scopeStockLevel()` or `CAST(available_qty AS DECIMAL(10,0))`. Changing the column to a number would be better, with a migration, once the live data is known.
- Fixed: related products could never be removed. Unticking Is Active or Stock when adding still turned them on. Saving replaced who added the product. Filters showed Inactive and Out Of Stock on an unfiltered page. Validation errors and typed text were lost. A sale price could be above the price, and a deal could have no sale price. Delete, hide, stock and photo removal were plain links, and one had no owner check. Replaced photos stayed on disk. The list ran a query per row.
- Filter addresses changed: `status=active|hidden` and `stock_level=in|low|out`, not `is_active` and `stock`. `sort=` is new. Default page size is 25.
- A product in a hidden category keeps it when edited: the form lists hidden categories, marked, and the list shows a Category hidden badge.
- **AI helper** works like the one in Categories. Tested with a stand-in service, not the real one.

Tested: 33 PHP tests, and 77 real-click checks in Chrome, covering 3 pages at 12 widths from 320 to 1920. **Not tested:** Safari, real phones, a screen reader, a real AI service, staff accounts in a browser (permissions are covered by PHP tests), and the customer pages by eye with a hidden category beyond search, suggestions, product page and menu.

### Orders: what was done (2026-11-11)

Rebuilt on the Categories pattern. `OrderController`, `orders/index.blade.php`, `orders/show.blade.php` (the old edit page is gone, and `/orders/edit/{id}` now redirects to the order). `tests/Feature/OrderManagementTest.php` has 9 tests.

- **List:** tabs for All, To ship, Shipped, Delivered, Cancelled and Unfinished payments, each with a count. The list leaves out card payments that were never finished, which have their own tab and are the only orders that can be deleted. Search takes an order number (`#12` or `12`), name, email or phone. Paid filter, sort, 25 a page, rows open the order. The dashboard's `order_status`, `payment_status` and `placed` links still work.
- **One order page:** items with their options and photos, totals, payment (method, paid date, last 4 card digits, reference), history (placed, paid, every status change and who made it), customer with their order count, shipping address, and Print, which prints only the order.
- **Actions:** the next step as one button (Mark as shipped, then Mark as delivered), Cancel order with an optional reason, Mark as paid or not paid, and a Change status box for corrections. Status changes ask whether to email the customer, ticked by default. Only shipped, delivered and cancelled have emails. The cancelled email now shows the reason, and the delivered email no longer says "has shipped".
- **Stock, as recommended to the owner:** cancelling a placed order puts its items back, to the size or grade bought, and undoing a cancel takes them again. `orders.stock_reserved` records whether an order holds stock, so nothing is counted twice, and `Order::syncStock()` is the only place that changes it. Placing an order uses it too. Marking an unfinished card payment as paid takes its stock.
- **Placed orders cannot be deleted**, only cancelled, so records stay complete.
- **Permissions on each route:** view, update and delete order management. Before, any staff role with `order_management` could open the routes, and edit and delete checked for the `admin` or `Vendor` role instead.
- An item whose product was deleted shows "Product no longer in the store".
- "Cash On Delivery" now reads "Cash on delivery" everywhere.

Tested: 9 PHP tests and the full suite (only the 2 known ProfileTest failures), and in Chrome: the list and an order at 1500 and 390 wide with no sideways scroll, and both confirmation boxes. **Not tested:** submitting the forms in a browser while logged in (covered by PHP tests), a real email being received, Safari, real phones, printing on paper.


### Variations: what was done (2026-11-11)

Rebuilt on the Categories pattern. `VariationRequest`, `variations/form.blade.php`, `tests/Feature/VariationManagementTest.php` (14 tests), `docs/storefront-redesign/tools/admin-variations.js` (uses a throwaway variation). The menu still says "Variation Management", and the pages say "Variations".

- **Options keep an order** (`variation_options.position`, new migration, filled from the old id order). Up and down buttons on the form. The product form, the product page and combination names all follow it.
- **Renaming an option keeps it.** Before, the edit form matched options by name, so a rename added a new option and left the old one.
- **Nothing here silently removes a product's combinations.** The server refuses, and the form prevents: removing an option a product is sold in (its trash button is disabled, with a count), unlinking a category whose products use it (its chip is locked), and deleting a variation in use (the box says to switch it off instead). Before, Remove option and Delete were plain links that deleted those combinations, with their prices and stock, with no warning.
- **The switch now means "Offer on the product form".** Off: new products cannot choose it. Products already sold in it keep it, and their edit form still shows it. Before, the form dropped a switched-off group, so saving that product lost its sizes.
- Fixed: unticking Active or every category was ignored on save. The edit page checked `create_product_list_management`. Delete, switch and remove option were GET links. Duplicate option names were allowed, and the description box saved stray spaces. Each route now checks its own `*_variation_management` permission. Changes are written to the activity log.
- List: search by name or option, Offered/Off filter, option pills, categories and a product count. Edit has a "Used by" list linking to the products.

Tested: 14 PHP tests, the full suite (only the 2 known ProfileTest failures), and 18 real-click checks in Chrome at 1505, 768 and 390 wide. **Not tested:** Safari, real phones, a screen reader, staff accounts in a browser (permissions are covered by PHP tests). **The server needs `php artisan migrate` on the next deploy.**

### Collections: what was done (2026-11-11)

Product Lists is now **Collections** in the menu, page titles and addresses (`/collections`). The model, tables and `*_product_list_management` permissions keep the old name, so roles did not change. Old `/product-lists` addresses redirect. Rebuilt on the Categories pattern: `ProductListController`, `CollectionRequest`, `product_lists/form.blade.php`, `tests/Feature/CollectionManagementTest.php` (12 tests), `docs/storefront-redesign/tools/admin-collections.js` (throwaway collection, run with `OUT=` set to a temporary folder).

- **One page per collection:** name, a product picker (search by name or category, arrow keys and Enter, already added marked), the products in order with up, down and remove, and the home page switch. The separate "attach" page is gone.
- **Order is now set by the owner:** `position` on collections and on their products (migration `2026_11_12_110000`). The list has up and down buttons. Before, the home page showed the 3 newest lists, and products in no set order.
- **Home page rules:** the first `ProductList::HOME_LIMIT` (3) collections that are switched on and have a product customers can see, each with up to `HOME_PRODUCTS` (10). Before, a list whose products were all hidden still used one of the 3 places and showed nothing. The list marks which collections are on the home page now.
- Fixed: the old attach page applied its category, status and stock filters after paging, so they missed most products. Add, remove, switch and delete were GET links, and add and remove reported success as an error. Deleting a list left its rows behind. A product could be added twice. Unticking Active when adding was ignored.
- `product_list_items` now has database links to both tables, removing rows with a deleted collection or product, and a product can only be in a collection once. The migration first deletes rows that break these rules (none locally).
- Staff who are not admins can only change collections they added, as with categories.
- The collection's note is not shown on the store, as before. Its name is the heading on the home page.

Tested: 12 PHP tests, the full suite (only the 2 known ProfileTest failures), and 24 real-click checks in Chrome, including the home page, at 1505, 768 and 390 wide. **Not tested:** Safari, real phones, a screen reader, staff accounts in a browser. **The server needs `php artisan migrate` on the next deploy.** Local sample data: a "Ceylon Essentials" collection, first on the home page, holds the 5 Grade 1 products that have photos (Turmeric's is still a cartoon). The old "new cinnamon" sample is switched off. More collections only make sense once more products have photos.


### Customers: what was done (2026-11-11)

Rebuilt on the Categories pattern. `CustomerController`, `customers/index` and `customers/show`, `<x-admin-avatar>`, `LogOutBlockedCustomers` middleware, `tests/Feature/CustomerManagementTest.php` (6 tests), `docs/storefront-redesign/tools/admin-customers.js` (blocks and unblocks the first customer it finds; run with `OUT=` set to a temporary folder).

- **Figures match the dashboard:** Orders counts placed orders, and Spent counts sales (`Order::scopeSale()`). Before, Spent added every order, including cancelled ones and card payments never finished.
- **List:** one search box for name, email or phone, filters for Active, Blocked and Email not verified, sorting (newest, oldest, most spent, most orders, ordered most recently, name), the real total count, 25 a page, and rows that open the customer.
- **Customer page:** four figures (orders, total spent, average order, last order), every order with its status and a link to it, "Open in Orders" (searches by email), contact details, and the address saved on the account or else the one on their latest order.
- **Blocking:** a POST with a confirmation box and `block_customer_management` on the route. **A blocked customer who is already signed in is now signed out on their next page** (`LogOutBlockedCustomers`, on the web group). Before, blocking only stopped new logins.
- Fixed: the postal code always said "Not provided" (it read `postal_code`, but the column is `zip`). Unblocking said "blocked successfully". Order statuses used values that do not exist, so the completed and pending bars were wrong. Any account, including staff, could be opened as a customer, and a missing one crashed. The heading counted only one page.
- **Activity log, every section:** `ActivityLog` only allowed `model_type`, but the code writes `model`, which was silently dropped, so no entry said what kind of record changed. `model` is now saved into `model_type`. Older entries stay blank.
- The stock cartoon avatars (`avt1.png` and so on) given to new accounts show as initials in the admin.
- The order page's "View customer" link shows only for customer accounts.

Tested: 6 PHP tests, the full suite (only the 2 known ProfileTest failures), and 14 real-click checks in Chrome at 1505, 768 and 390 wide. **Not tested:** being signed out by a block in a real second browser (covered by a PHP test), Safari, real phones, a screen reader.

### Multi-currency (started 2026-11-11)

Agreed with the owner: the client wants LKR and USD now, and more later (AUD recommended next, as most customers are in Australia). Industry-standard plan, agreed:

1. **Currencies in Configurations** (**done**, step 1).
2. **Customer prices:** converted from LKR with the rate and rounded. Currency chosen by the customer's country (Sri Lanka gets LKR, others get USD), with a switcher in the header. (**done**)
3. **Cart, checkout and payment** in the customer's currency. **Cash on delivery only for delivery addresses in Sri Lanka, charged in LKR.** (**done**)
4. **Emails, admin and dashboard:** orders show in the currency paid, and reports total in LKR using each order's rate. (**done**)

**Open, the owner will decide later:** the payment gateway. Stripe does not accept businesses registered in Sri Lanka, and PayHere takes USD only if switched on for the merchant account. Build without depending on it: each order records its currency, and the gateway charges that.

Step 1, what was done:

- `currencies` table (code, name, symbol, `base_per_unit` where 1 USD = 300 LKR is stored as 300, rounding, `is_base`, `is_active`, `rate_updated_at`). The migration makes the old `configurations.currancy` value (LKR) the base. `orders` has `currency` and `exchange_rate`, and existing orders are LKR at 1.
- `App\Models\Currency`: `base()`, `offered()`, `convert()` (rounds prices: exact, whole number, or up to .99, never to nothing), `toBase()`, `format()`, `rateLabel()`. Currencies are read once per request (a static copy, cleared on save and in `tests/TestCase.php`). Laravel 13's cache will not restore saved models, which is why it is not cached.
- `/configurations/currencies`: list with rate, last updated, an example price and order count, add and edit with a live preview of converted prices, on/off switch, and delete (refused when orders used it). The base cannot be edited, switched off or deleted. `CurrencyController`, `CurrencyRequest`, `tests/Feature/CurrencyManagementTest.php` (9 tests). The Configurations page links to it.
- The old 160-currency dropdown under General settings, which could silently change the store currency, is replaced by a fixed "Base currency" line. The list of currency names is now `config('shop.currency_names')`, with suggested symbols in `currency_symbols`.
- **Local data:** USD added at 1 USD = 300 LKR, ending in .99. **The rate is a placeholder for the owner to set.** Nothing on the store uses it yet: prices are still LKR everywhere until step 2.
- **The server needs `php artisan migrate`.**

Steps 2 to 4, what was done:

- **`money()`** (`App\Support\Money`, helper in `app/helpers.php`, autoloaded): `price()` converts and rounds a product price, `fee()` converts exactly (delivery, minimum order), `line()` is the rounded price times the quantity, `cartTotal()` adds the lines, `format()`, `show()`, `toBase()`. **Use it for every customer-facing amount.** Totals are always the sum of the prices shown.
- **`ResolveCurrency`** middleware (web group): the switcher's cookie (`currency`, a year), else the country: saved address, then the `CF-IPCountry` header if the host sends one, then the browser language region (en-AU). `config/shop.php`: `home_country` LK gets the base, `country_currencies` (AU gets AUD, NZ, GB, CA) applies once that currency is on, others get `foreign_currency` USD. Outside web requests `money()` is the base.
- **Switcher:** beside the cart on wide screens, in the top bar on phones (`layouts/partials/currency-switcher`), only when more than one currency is on. `POST /currency`.
- **Converted:** price cards, product page (and its size and grade script), search suggestions, mini cart, cart and its live updates, checkout, minimum order message, and the price filter (works in the customer's currency, converted back to LKR to search).
- **Orders:** placed in the customer's currency, with `currency` and `exchange_rate`; items, delivery and totals are stored in that currency. `Order::money()`, `currencyModel()`, `inBase()`. Stripe and PayHere are sent the order's currency. **PayHere's paid notice is now checked against the order's amount and currency**; before, any amount was accepted.
- **Cash on delivery:** offered only when the delivery country is Sri Lanka (hidden in checkout, refused by the server), and always placed in LKR, with "Paid to the courier in LKR" shown when browsing in another currency.
- **Order pages, account, emails** show each order in its own currency. Admin order page adds "In LKR" for other currencies. **Dashboard, customer totals and the account's total spent** count each order in LKR at its own rate (`total_amount * exchange_rate`).
- Fixed along the way: reading the customer's country in the middleware first left a stale address on the user, so a page could miss an address saved in the same request. It now reads without keeping a copy.
- Tests: `StoreCurrencyTest` (9). Checkout tests now use a Sri Lankan address for cash on delivery, and Australian orders pay by card. The test client sends an en-US browser language by default, so it lands on USD unless a test asks for LKR.
- Tested in Chrome as an Australian visitor and as buyer@example.com: USD on first visit, switching, product page, cart, checkout for Australia (no cash on delivery) and Sri Lanka (cash on delivery in LKR), phone top bar, no sideways scroll. **Not tested:** a real Stripe or PayHere payment in USD (the gateway is not chosen), emails by eye, Safari, real phones.
- **Flaky test:** `CustomerManagementTest::test_list_leaves_out_staff_and_searches_filters_and_sorts` failed in 2 of about 8 full runs and always passes alone. Which assertion fails was not caught. Look at it in the final checks.
- **Sample prices are very low** (Rs 28 becomes $0.99), as prices are still on hold. With real prices the conversions will look normal.

### Configurations: what was done (2026-11-11)

Rebuilt as one settings page with a side menu (a sideways scroller on phones): Store contact, Social links, Payments, Delivery, Order minimum, Home page, WhatsApp, and a link to Currencies. `/configurations?section=…`. Each section is its own form, saves only its own fields, and has its own route and `*_configuration_management` permission. `ConfigController`, `configurations/index` and `configurations/sections/*`, `tests/Feature/ConfigurationManagementTest.php` (11 tests). The old stepper and its partials are gone.

- **Fixed:** saving the home page banner text required uploading a new photo every time, and saving without one wiped the photo. Saving the order minimum said "WhatsApp number updated", and the minimum could not be cleared. Order emails linked "Help Center" as `mailto:` plus a web address, so it never worked; it now links the help page or else the store's Contact page. Removing a slide or delivery option was a plain link. Old photos were left on disk, and uploads kept the computer's file name.
- **Checks added:** email, phone, help link and social links must be real addresses; WhatsApp is kept as digits with its country code (what wa.me needs); the home page button link must start with https:// or /; photos must be at least 1200 wide. At least one way to pay must stay on.
- **Payments:** each can be renamed (the name customers see, such as "Card payment") and switched on or off, with a note on what it does (cash on delivery is Sri Lanka only).
- **Contact:** warns when the help link points to `127.0.0.1` or localhost. Cleared locally at the owner's choice; the live demo still has the old value until it is cleared there.
- `hero_image_title` and `hero_image_description` were not used on the store and are no longer in the form. The columns remain.

**Delivery zones (agreed with the owner, done):** `delivery_zones` (name, `countries` JSON of codes, `is_rest_of_world`). Each delivery option belongs to a zone and can be free over an amount (`free_over`, base currency, judged on the order before delivery; `DeliveryOption::feeFor()`). The migration makes "Sri Lanka" (LK, with the existing options) and "Rest of the world" (every other country, cannot be deleted). `DeliveryZone::forCountry()`.
- **Checkout** shows only the chosen country's options and switches them as the country changes. The server refuses an option from another zone. **A country whose zone has no options switched on cannot check out** ("Sorry, we do not deliver to … yet"), so nothing ships abroad for free by mistake. A store with no delivery options at all still checks out with no fee, as before.
- **Admin** (Configurations, Delivery): one card per zone with its options (fee and "free over"), edit zone (name and countries, a country can be in one zone only), add zone, add option. Option names can repeat across zones.
- **Local data:** "Rest of the world" has **International shipping, Rs 9,000 (about $30), a placeholder** so Australian checkout works on the demo. **The owner must set the real fee**, and may add an Australia zone.
- **The server needs `php artisan migrate`.** After it, Rest of the world has no options until one is added, so overseas checkout is refused on the live demo until then.
- The help link was cleared locally, as the owner chose. Order emails then link to the Contact page.

Tested: 11 PHP tests, the full suite (only the 2 known ProfileTest failures), and the sections in Chrome at 1505 and 390 wide, with no sideways scroll. **Not tested:** uploading a real photo through the browser, Safari, real phones.

### Search Terms: what was done (2026-11-11)

Rebuilt as a search report. `SearchTrackingController`, `search_trackings/index`, `SearchTracking::record()`, migration `2026_11_14_100000`, `tests/Feature/SearchTermsTest.php` (10 tests), `docs/storefront-redesign/tools/admin-search-terms.js`.

- **Page:** period (7, 30, 90 days, 12 months, as on the dashboard), three figures with the previous period (searches, different terms, share with no results, where a rise shows red), tabs for Top searches, No results and Recent, find a term, Export CSV (cells starting with `=` and similar are made safe for Excel). Terms link to the store's results. No results says whether the store **finds it now**, so the owner sees what is fixed. Recent links signed-in customers to their page.
- **Fixed in logging:** each search was saved again on every page, sort and filter change (the local log had each one 3 times). Now the same visitor's same term within 30 minutes counts once. The phone search box (`qmobile`) was never saved. A search over 255 characters, or `?q[]=x`, gave a 500 error. Terms are tidied (case, spaces) so they group. The result count is now saved. Staff and search engine robots are not counted.
- **Privacy:** the visitor's IP address is no longer stored, and the column is dropped. Searches older than 12 months are deleted by the scheduler's `model:prune`. `user_id` is now a real link (cleared if the account is deleted).
- **Found for the owner (store search):** search matches the whole phrase only, so "ceylon cinnamon" or "cinnamon sticks" find nothing even though Cinnamon is sold. Recommended next for the storefront: match each word. Not changed yet.
- **Local data:** test junk replaced with 359 realistic sample searches over 90 days, for the demo.

Tested: 10 PHP tests, the full suite (only the 2 known ProfileTest failures), and 12 real-click checks in Chrome (tabs, period, find, export, 5 widths from 320 to 1920, no sideways scroll). **Not tested:** Safari, real phones, a screen reader. **The server needs `php artisan migrate`.**

### Users (Staff): what was done (2026-11-11)

Rebuilt on the Categories pattern. The page is now **Staff**: only accounts with a role other than `user` (customers are under Customers). The menu still says "User Management". `UserController`, `StaffRequest`, `user/index` and `user/form`, `StaffInvitation` mail, migration `2026_11_15_100000` (`users.invited_at`, `last_login_at`), `tests/Feature/StaffManagementTest.php` (11 tests), `docs/storefront-redesign/tools/admin-staff.js`.

- **Invite by email:** name, email and role. They get a link to set their own password, valid 7 days (`invites` password broker in `config/auth.php`; the reset form carries `invite=1`). Resend invitation. **No password is emailed any more** (before, a random password was sent in plain text).
- **Tabs:** Active, Invited, Suspended, Removed, with search and role filter. Last signed in is recorded on every login.
- **Edit page:** name and role, and Access: suspend or reactivate, remove access (restorable), resend invitation, each with a confirmation box.
- **Safety rules, also on the server:** nobody changes their own access or role; only an admin can give the admin role or change an admin; the last active admin cannot be suspended, removed or demoted.
- **Fixed:** inviting an email that already had an account silently gave that account the chosen role, so a customer could be made admin. The role came from a posted id, so staff without admin rights could post the admin role's id. "Disable" cleared the email check date, which did not stop sign-in unless approval for new users was on, and signed-in users stayed in. Now suspended staff are refused at login and signed out on their next page (`LogOutBlockedCustomers` covers staff and removed accounts). Approve, disable, delete and restore were GET links. No input checks; error text leaked to the screen; the date filter missed the last day.
- **Sign-up approval moved to Customers:** when Settings' approval for new users is on, a waiting customer's page shows "Awaiting approval" and **Approve sign-up**, which emails them (`AccountApproved`). The old `UserCreated` mail and its view are deleted.

Tested: 11 PHP tests (including a full invite, set password, sign in), the full suite (only the 2 known ProfileTest failures), and 17 checks in Chrome at 5 widths. **Not tested:** a real invitation email received (mail goes to the log), Safari, real phones. Only the `admin` role exists locally, so roles other than admin get tested properly in Roles. **The server needs `php artisan migrate`.**

### Found, for the section reviews

- **Orders:** placing an order reduces stock in two copied blocks in `WelcomeController`, and only marks out of stock when the quantity is exactly 0. An order that takes it below 0 leaves it marked in stock. Cancelling an order does not return stock. Admin order pages should also handle a deleted product, as older orders may have one.

- **Configurations** asks for `/storage/home/hero_banner_image.webp`, which gives a 403. Its Help Center URL holds `http://127.0.0.1:8000/`. It loads the colour picker from an outside site, as Settings does, without a fixed version, and may not need it.
- **Save buttons** are Forest on some pages and Cinnamon on others, because pages use `btn-success` or `btn-primary` for the same job.
- **Spacing:** pages start at different heights, and Roles has no card around its title.
- **Tables on phones** have not been reviewed.
- **Settings** has `style="color: red; mt-2"` on error messages, which is broken, and Site Name is written to `.env` without escaping quotes.
- The template's name and licence could not be found. The owner should confirm the right to use it.
- `public/assets/vendor` is 63 MB with 65 libraries, mostly unused. Left alone: other template files may refer to them, and they do not load on any page.

## Goal

Convert the **customer-facing** site of this Laravel store to look like
<https://nest-frontend-v6.vercel.app/index-2> (markings, alignment, padding, all styling, and how
menus open). The store will sell spices such as cinnamon and cardamom. Work goes **step by step**, and
the owner reviews each step. Colours, spice content and real images come **after** the conversion.

The admin panel uses `layouts/app.blade.php` and is out of scope, apart from fields new features need.

## Rules agreed with the owner

- **No template files.** The reference is Nest by AliThemes, a paid template, and the owner decided not to
  buy it. Write original code. Never copy its CSS, JS, images, logos or artwork. A scraped copy exists at
  `~/Downloads/nest-frontend-v6.vercel.app.rar`; it is incomplete and must not be used or added to the repo.
- **Match by measuring.** Measure the live page in Chrome (`tools/`), rebuild to those numbers, then compare.
  The owner expects a close match, so do not estimate sizes.
- **Match how it behaves, not only how it looks.** Before finishing a step, use the page like a customer and compare
  it side by side with the reference: real wheel scrolling down and back up, sticky parts, hover and menu timing.
  Test few and many products, and several window sizes. Raise user experience problems too, not only differences.
- **No dead buttons.** Leave out anything without a working feature behind it: Compare, Wishlist, Vendors,
  Blog, location selector, languages and app badges. These are possible later features.
- **Structure only for now.** Match layout, spacing, styling and behaviour. Do not raise questions about wording,
  claims, sample text, images or colours; the owner changes those afterwards. Still report anything that does not work.
- **International market, especially Australia.** Prefer international e-commerce practice, and raise anything that
  only suits Sri Lanka, because it can stop customers from buying.
- **Commits:** commit finished work without asking. **Ask before pushing** or merging.
- **Show evidence.** Say what was tested and what was not. The owner previews each step in a browser.

## Plan

| Step | Work | Status |
|---|---|---|
| 0 | Branch, remove archive, fix `app:project-init`, isolate test database | Done |
| 1 | Header and footer, including mobile menu | Done |
| 2 | Reusable product card | Done |
| 3 | Home page, deal countdowns, About and Contact pages | Done |
| 4 | Shop pages: category, search results, filter sidebar | Done, approved by the owner |
| 5 | Product page: gallery, variations, reviews | Done, owner said continue |
| 6 | Cart and checkout, including Stripe and PayHere pages, plus guest cart | Done, owner said continue |
| 7 | Login, register, profile, my orders, order success, 404 | Done, owner said continue |
| 8 | Remove old CSS and scripts, test on phones | **Done, awaiting owner review** |
| 9 | Premium look: colours, fonts, logo, hero, full Add to cart button | **Done on `feature/premium-look`, awaiting owner review** |
| Next | Spice content, real photos, About and Contact text, pack size and price per 100 g on cards | The owner decides when |

### Step 9 result: premium look

The owner compared options on a private page and approved them. Only the look changed; wording stays until the content step.

- **Colours** are tokens at the top of `storefront.css`. Forest `#243D2B`, ivory page `#F5F0E5`, cards `#FFFCF6`, cinnamon buttons `#A26831`,
  antique gold `#D4AF63`. Do not put small cinnamon `--sf-primary` text on light backgrounds, because it is too pale: use `--sf-accent`.
  `--sf-white` is only for text on filled areas. Use `--sf-card` or `--sf-page` for backgrounds. White text on gold fails (2.08), so gold
  is only for details on dark green, such as the logo, cart count and Account hover.
- **Fonts:** Fraunces 500 for headings (only weight 500 is loaded, so use `--sf-weight-heading`), Figtree for everything else, including
  buttons, prices and menus (`--sf-font-ui`).
- **Header row** is dark green, as approved. The nav below it stays light. The green line pattern is gone, and corners are 6px on buttons
  and 10px on cards.
- **Footer** links, columns and bottom row sit on a full-width dark green band (`.sf-footer-dark`) to match the header row, as the owner
  asked. The newsletter and value cards above it stay light. Text is `--sf-on-dark`, links are 78% cream, and details (icons, phone,
  hover, social buttons) are gold. A `box-shadow` carries the green to the bottom of the window on short pages.
- **Logo:** Quill S in `public/assets/img/branding/` (`logo-on-dark.svg`, `logo-on-light.svg`, `favicon.svg`). `APP_FRONT_NAME` is now
  "Serendib Aromas" in `.env` and `.env.example`, so **set it on the server too**. The name and logo have not had a trademark check, which is the
  owner's to do. The admin panel keeps its own branding.
- **Hero** is a full-width photo slider with no colour layer over the photos, so the text relies on each photo's dark left side. There is no side
  card. A Shop Now button replaces the hero's email form; the newsletter band further down still collects emails. Uploading a hero image in the admin
  panel replaces the first photo, so **it needs a dark left side too**. Admin banners replace the built-in second slide and show only their photo, because
  banners have no text fields. The admin `hero_image_title` field no longer shows on the site. `hero_image_link` sets where the first Shop Now goes.
- **Slider behaviour:** on computers, slides change every 6 seconds and wait while the pointer is over the slider or a control has keyboard focus.
  The owner removed the pause button as not useful, so there is no visible way to stop the rotation except hovering. Below 768 wide, or with the reduced motion setting, slides only change when swiped or
  tapped, as the research advises. The timer is in `home-hero.blade.php` instead of Bootstrap's own, because it needs to stay off on phones and wait for keyboard focus. Arrows are hidden below 1200 wide, where they would sit on the text. The second slide's wording is a placeholder.
- **Hero photos:** under the [Pexels licence](https://www.pexels.com/license/). Shops may use them and no credit is needed. They may not go in a logo or
  trademark. Other shops can use them too, so they are stand-ins until the store has its own photos. `hero-spices-*.jpg` is
  [Pexels 5741508](https://www.pexels.com/photo/spices-on-a-dark-background-5741508/), mirrored. `hero-spoons-*.jpg` is
  [Pexels 5669187](https://www.pexels.com/photo/beans-on-spoons-5669187/), mirrored and cropped so the spoon sits clear of the text. The owner chose it to replace a cinnamon close-up. The newsletter uses the same photo.
- **Three cards under the hero** use a real photo on the right and keep the heading at the top and the button at the bottom, so buttons line up.
  A card only appears for a category with a matching photo, set in `$promoPhotos` in `home-hero.blade.php` by category slug: `cinnamon`, `cardamom` and
  `black-pepper`. **Change those slugs if the live categories differ, or the cards disappear.** Photos are under the Pexels licence above:
  [5475177](https://www.pexels.com/photo/food-art-dark-dry-5475177/) cinnamon, [9142634](https://www.pexels.com/photo/cardamom-pods-on-wooden-table-9142634/)
  cardamom, [5988689](https://www.pexels.com/photo/close-up-photo-of-whole-peppercorns-5988689/) pepper. They are mood images, not the store's own products.
- **Daily Best Sells banner and newsletter** also use real photos, under the same licence: [32066501](https://www.pexels.com/photo/rustic-kitchen-spice-arrangement-with-mortar-32066501/)
  and [5669187](https://www.pexels.com/photo/beans-on-spoons-5669187/). The Daily banner's photo fills the whole card, with a white heading on its dark top and no colour layer, so any replacement needs a dark top too. The
  owner chose this card style from the reference, but not the reference's green colouring. The newsletter is on every customer page. Its photo is hidden
  below 992 wide, and the Daily banner is too, as before. The shop and product pages' side banner uses a crop of the cinnamon card's photo (5475177), with its text on the photo's dark top. **Cartoon art remains** on the 404 page.
- **Daily Best Sells row** moves one card every 5 seconds on computers and returns to the start at the end. It stops while the pointer is anywhere over the
  section or a control has keyboard focus, so an Add to cart button never moves under the pointer. Touch screens and the reduced motion setting get no
  automatic movement. The code is in `welcome.blade.php`.
- **Cart, checkout and payment pages** set `@section('simple-footer', '1')`, which leaves only the footer's bottom row, so the newsletter and links do not draw
  customers away while paying.
- **Message pop-ups** use `.sf-toast-head` with `is-success`, `is-info`, `is-warning` or `is-danger`, not Bootstrap's colours.
- **Login and register** share one layout: a dark green brand panel with the logo, name and tagline beside the form, hidden below 992 wide,
  in `auth/partials/side-brand`. The owner preferred this to a spice photo. Labels are visible, the button is full width, and both use the simple footer. Auth pages use `.sf-page-content` with less
  space than the reference's 150px, so the form is in view. Google sign-in sits under the form on both, when switched on.
- **Header search category** is our own menu (`.sf-search-menu`, script in `layouts/home.blade.php`), with arrow keys, Escape and click outside. The hidden field
  `#sfSearchCategory` is only named `categories[]` when a category is chosen.
- **Deals cards** have the countdown inside `.sf-deal-body`, on the panel's top edge, so it no longer covers the photo.
- **Demo photos:** the owner is showing this to a client. `tools/preview-photos.php` gives the four Grade 1 sample products photos from `tools/sample-photos/` and clears
  their cartoon galleries. Product images and the sample data are not in git, so **run it on any other machine or demo server** with `herd php docs/storefront-redesign/tools/preview-photos.php`.
  Photos are under the Pexels licence above: [301669](https://www.pexels.com/photo/selective-focus-photography-of-cinnamon-301669/) cinnamon (may be cassia), [6086300](https://www.pexels.com/photo/pile-of-green-cardamoms-6086300/) cardamom,
  [5988689](https://www.pexels.com/photo/close-up-photo-of-whole-peppercorns-5988689/) pepper, [5741508](https://www.pexels.com/photo/spices-on-a-dark-background-5741508/) cropped for cloves (mixed with other spices).
- **Prices wait:** the owner will do some configuration first, so AUD, pack size and price per 100 g are on hold until they raise them.
- **About and Contact** sit in a centred column from 1200 wide up (`.sf-page-col`, used only on these two pages), measured from the reference's 5/6 column: content starts at 137 at 1505 wide, 301 at 1920. The page title moves with it, and the newsletter stays full width. Contact cards are in two columns below 1400 wide, so long email addresses do not break. About has only two lines of text, so the right side of that column stays empty until it gets a photo or more text.
- **Categories link removed from the computer nav** by the owner, because it repeated Browse All Categories. Shop is now highlighted on category pages and the all-categories page. The page itself stays, linked from the Browse menu, home page, footer, phone menu and bottom bar. No mega menu was added. Recommended, not approved or started: instead of a separate mega menu, a wider Browse panel with a photo for each category, which would also solve the category tile icons.
- **Product, deal and related product cards** have a full-width Add to cart button with a cart icon (`.sf-add-wide`). The small `.sf-add` button and the eye and cart
  icons that appeared on hover are gone, because they repeated the button and the links on the photo and name.

`layouts/home.blade.php` adds the file's modified time to the `storefront.css` address. Before this, browsers kept a saved copy after a change, so
the owner saw the new page with the old colours. Herd sends no cache rule for this file, so check the production server's rules too.

Tested at the end, after the last visual changes except the button colour and login art fixes: `herd php vendor/bin/phpunit` still has only the 2 known
`ProfileTest` failures. 15 customer pages at 1440 and 390 wide had no text under the readability limit (4.5, or 3 for large text) and no sideways
scrolling, but this audit skips text over pictures, disabled controls and closed menus. Hero text over the photo was measured from the screen at 7
widths from 320 to 1920: 95% of the area behind the text reads at 8.6 or better, and the lightest few pixels on narrow screens, where text crosses
the edge of the spices, drop to 1.2. Adding to cart as a guest and removing it worked in Chrome at 1440. Later, test orders in Chrome covered a form error, Cash on Delivery on computer and phone, and the Stripe and PayHere pages up to their Proceed
to Payment button. Not checked this step: Safari's engine, real phones, real payments with Stripe or PayHere, and the admin panel.


### Step 4 result

Reference: `/shop-grid-right` (the layout used) on the same site. `/search` and `/category/{slug}` now share
`WelcomeController::shopPage()` and the `search-results` view; `category-filter.blade.php` was removed.
Query values: `q`, `qmobile`, `categories[]`, `stock_filter`, `min_price`, `max_price`, `deals`, and new `sort`, `show`.

Added so the reference's controls are real, not dead buttons:

- **Sort by** (Featured = discounted first, price up/down, release date, rating) and **Show** (30, 50, 100, 150, All).
- **Category pills** in the banner: `+` adds that category to the filter and `x` removes it. The reference shows `x` on all.
- **New products** widget from real data, and a placeholder side banner linking to Categories.

Behaviour changes to know about:

- The price filter now uses the price customers pay (the discount price when there is one). It used the list price.
- The slider's top value rounds up, so the most expensive product can no longer fall outside the range.
- Ticking a filter applies at once from 1200px up. Below that, the panel waits for Apply Filters.
- The price applies with the Filter button instead of 1 second after moving the slider. Typing exact values still
  works: the From and To amounts are inputs styled as text.
- The sidebar search box was removed because the header already has one. Phones keep a page search field (`qmobile`).

Scrolling, compared with a real mouse wheel (`scroll-compare.js`):

- The reference's side column scrolls with the page, holds at its bottom edge going down, then moves back and holds
  100px from the top going up, stopping where the products end. Ours does the same.
- Whichever column is shorter holds, so pages with few products behave properly too. The reference only handles the
  side column, and never has a short product list in its demo.
- On wide screens, categories collapse to 5 rows with Show more. Without this the column grows with every category
  and has no room to hold. The phone panel always lists them all.
- The nav scrolls away with the page, returns at 200px and leaves again below it. Phones do the same with the logo row.
  Back-to-top appears after 300px. These are in `layouts/home.blade.php`, so they apply to every customer page.

Deliberate differences from the reference:

- No loading overlay. The reference shows one on every page, and it only makes customers wait.
- No reveal effect. The reference's `wow fadeIn` elements have no real animation: opacity stays 1 and they switch from
  hidden to visible at the screen edge, so nobody sees it. Its nav `fadeInDown` also has no visible motion.
- Back-to-top takes about 0.8s from 2400px, against about 1.7s on the reference. Left faster on purpose.
- Below 1200px, filters open in a slide-in panel. The reference lists them under all the products (about 11,000px
  down at 390 wide). This keeps the existing panel. See open question 4.
- Deal countdowns have four boxes on one row. On the reference the fourth box wraps and covers the product name.
- At 1200 to 1399 wide, Add moves below the price, because "LKR 282.00" is wider than "$28.85".
- At 1440, "LKR" wraps above the amount and cards are about 10px taller for the same reason.
- Category rows use less side padding below 1400 wide, so names stay clear of the count.

### Step 5 result

Reference: `/shop-product-right`, the page the reference's product cards link to. `single-product.blade.php` was
rewritten and uses the shop page's side column, sticky columns and filter scripts.

Behaviour measured on the reference and matched:

- Gallery zoom: the enlarged picture stays inside the frame, follows the pointer, shows a crosshair and fades over 0.5s
  on leaving. Our zoom is at least 2x, or the photo's full size if larger.
- Thumbnails change the main image. The arrows appear only while hovering over the thumbnails, and wrap around.
- Tabs switch without moving the page. Pills lift 3px on hover. Related cards lift 5px.

Added for customers:

- Swiping the main image on phones, with the thumbnails following.
- The review count opens the Reviews tab and scrolls to it. Review paging and sending a review return to that tab.
- The phone Add to cart bar now appears only after passing the main button, and sits on the bottom navigation.
  The old page's WhatsApp offset and the bar's quantity are kept in step.
- Customers who have not bought a product are told so instead of filling in a form that is then refused.
- Staff accounts see a disabled button. The old button gave a 403 error page.
- Quantity is limited to the stock. It used to stop at a fixed 10, whatever the stock.
- From 2 items up, Add to cart shows the total, for example "Add to cart · LKR 45.00". The phone bar's price shows the total too. It uses the sale price, follows typing, and never goes above the stock.
- When no related products were chosen in the admin panel, products from the same category are shown.
- Review edit controls are always visible. They used to appear only on hover, so touch screens could not reach them.

Deliberate differences from the reference:

- No Compare, Wishlist, Vendor tab, or made-up SKU, tags and dates. There is no such data or feature.
- Additional info lists real data: category, availability and options.
- The add-a-review form asks only for rating and comment, because the customer is logged in.
- No thumbnails for a single image, and no arrows when all thumbnails fit.
- On touch screens the zoom hint and arrows are hidden, because there is no hover.
- The side filters are hidden below 1200px on this page. The shop page has the slide-in panel for them.
- The phone quantity box is 72px wide against 60px, so the number and arrows have room.
- With short descriptions the product side can be the shorter column, so it holds instead of the side column. With a
  long description or the Reviews tab open, the side column holds, as on the reference.

### Step 6 result

Reference: `/shop-cart` and `/shop-checkout`. Target market is international, especially Australia.

Guest cart:

- Anyone can add to cart without an account. `carts.user_id` is now nullable, and `carts.guest_token` matches a 30-day
  httpOnly cookie (`app/Support/GuestCart.php`). This survives closing the browser and the session change at login.
- **Always read the cart with `Cart::current()`, never `Cart::where('user_id', Auth::id())`.** For a guest that would
  match every guest's lines.
- Logging in by any route merges the guest cart through a `Login` event listener. Matching lines are combined and
  capped at the stock. Staff logins leave it alone. Abandoned guest carts are removed daily by `model:prune`.
- Checkout needs an account, by the owner's decision (open question 6): guests go to login, and login returns them to checkout.
- Add and Remove are POST with CSRF. They were GET, which crawlers would have triggered once guests were allowed.
  Old GET links redirect harmlessly. Use `<x-add-button>` for add buttons.
- Cart buttons update without a page load (`layouts/partials/cart-script.blade.php`), so shoppers keep their place.
  Plain form posts still work if JavaScript fails.

Checkout fixes:

- Country list and states are in `config/shop.php`. The old form offered only Sri Lanka. Australia is the default,
  with its 8 states and territories. Other countries type their region. Postcode is required where it is needed.
- Mistakes in the form now return with field messages and typed values. They used to lose everything.
- Orders can be placed when no delivery options exist. They used to be impossible.
- Saved carts are repriced when viewed and at checkout, so an old price cannot be charged.
- Unavailable or over-stock lines are marked in the cart and block checkout.
- Stripe: only the order's owner can start payment, the paid session must match the order, returning twice cannot
  process it twice, and amounts are sent as whole cents. **Not tested against real Stripe, as there are no credentials.**

Deliberate differences from the reference:

- Coupon, shipping calculator, row checkboxes, Update Cart button, company name, order notes and "create an account"
  are left out, because there is no feature behind them. Quantity saves itself, so no Update button is needed.
- The totals box holds under the nav on a long cart. The reference's scrolls away.
- Order summary images are 88px against 120px, and stack below 1200px, because LKR amounts are wider.
- Fields have visible labels and browser autofill attributes. The reference hides its labels, but a filled-in field then has no name, so customers cannot check their details.
- The nav's phone number hides at 992 to 1099 wide, so "My Orders" fits when logged in.

### Cart reminders

`email:cart-reminders` still runs every 5 minutes, now with `withoutOverlapping`. A customer gets one email once no
pending line has changed for 24 hours and at least one line has not been reminded yet.

- `carts.reminder_sent_at` is per line, so a later item earns one new reminder, which lists the whole cart. Changing the
  quantity of a reminded item restarts the wait but earns no new email. Removing a line and adding it back later counts
  as a new item.
- The record is written with `Cart::markReminded()`, which avoids Eloquent's update so `updated_at` stays as "last
  changed by the customer". Only lines in the sent email are marked, so an item added during a send earns its own.
- Removing a line touches the rest, so it restarts the wait. Viewing the cart must not: the repricing check used to
  rewrite about 19% of lines on every view because of float rounding, and now compares rounded totals.
- A failed send is reported and not recorded, so the next run tries it again, and the command exits with failure. Blocked,
  deleted and unverified accounts are left out. Guest carts are never considered, because the query goes through accounts.
- `CartReminderTest` covers this. Tested on SQLite and MySQL 8.4 with the real command, not with real email delivery.
  The cart-view test only fails on MySQL if the rounding is removed: SQLite returns `3.3` where MySQL returns `3.30`.

### Order addresses

Each order points at its own frozen row in `customer_infos` (`is_order_copy` = true, made by `CustomerInfo::copyForOrder()`), so a
new order or a profile edit cannot change it. `$order->customerInfo` is the order's copy and `$user->customerInfo` is the saved
address, so admin pages, emails and PayHere needed no changes. **Always look up the saved address through `$user->customerInfo`,
or with `is_order_copy` false: `CustomerInfo::where('user_id', ...)` alone can return a copy.** The migration gives existing orders
a copy of the address saved at that moment, as the address they were really sent to was never kept.

### Step 7 result

Reference: `/page-login`, `/page-register`, `/page-forgot-password`, `/page-reset-password`, `/page-account`, `/page-404`.
Order success has no reference page, so it uses the checkout layout. Sizes match at 1440, 1024, 768, 390 and 1920 wide.

- **All auth pages use `layouts.home`.** Login and register no longer load the old admin template files. The other
  password and verification pages use `<x-auth-page>`.
- **`/my-profile` and `/my-orders` are one page**, `account.blade.php`, with panes in `account/`. As on the reference, the left
  menu switches panes without a reload and with the same fade. Unlike the reference, each pane has its own address, so
  reloading, Back and a saved form all keep the place: `/my-profile`, `/my-orders`, `/my-profile?tab=address`, `?tab=details`.
- **Keep guest cart working through registration.** The cart moves into the account when the customer registers, after the
  database commit. It used to wait for the first login, which lost the cart when the verification link opened on another
  device or in a mail app's browser. Verifying then sends them on to checkout.
- `routes/web.php` ends with a `Route::fallback`, so a 404 page knows who is logged in. Without it customers looked logged
  out on unknown addresses. Missing images and similar files stay outside it and do not start a session.

Problems found and fixed:

- Order success showed the fake `123 Main Street` to every customer, because it read a column that does not exist. It also
  showed `10001` as the postcode, always said Processing, and made up delivery dates. All are now real, or left out.
- "Resend Email" after registering needed a login the customer could not have yet. `verification.resend` works logged out,
  gives the same reply for any address, and sends at most one a minute per address. Expired links lead to a new one, and a
  customer refused at login for not verifying is offered one.
- Uploading a photo deleted the shared `avt*.png` default, breaking other customers' pictures.
- Profile forms returned "Failed to update profile" with the raw validation text and lost everything typed.
- The Orders count and the admin customer page left out card orders, because `filteredOrders` looked for `online_payment`,
  which is never stored. Both now use `Order::scopePlaced()`.
- The "Processing" filter found nothing, because the status is `pending`. See `Order::STATUS_LABELS` and `STATUS_VALUES`.
- Google login let blocked customers in. Google-only customers could never set a password. A capital in the email, which
  phones add, was refused at registration.
- `/on-pending` would be a 500 error on a Linux server: the folder was `User` and the code asked for `user`.
- A form left open past the session's life gave a dead-end 419 page. It now returns with a message. JSON requests keep the 419.
- Logout is POST only. `GET /logout` redirects home harmlessly.
- Logged-in nav at 992 to 1199 wide clipped "Browse All Categories".
- The profile's state and country lists were for the UAE, not Sri Lanka as noted before. It now uses `config/shop.php`
  through `layouts/partials/address-fields.blade.php`, shared with checkout. Phone is 30 characters in both.

Deliberate differences from the reference:

- No Track Your Order tab: orders already show their status and the customer is logged in. The header's Order Tracking
  link opens Orders. One Delivery Address instead of Billing and Shipping, because there is one saved address.
- Dashboard adds Orders, Total spent and Member since, kept from the old pages. Orders adds status filters and paging (10 a
  page), and View opens the details in the table. The reference's View goes nowhere. The old "Complete Profile" badge is gone.
- No security code, terms checkbox or customer/vendor choice. reCAPTCHA sits where the code does, only when switched on.
- Google stays visible below 992 wide, where the reference hides its social buttons. The login page has it too.
- Password fields have a show button. Fields use the store's stronger green focus, not the reference's pale one.
- Menu hover is the store green. The reference's is Bootstrap's default blue, which looks like an accident.
- Below 768 wide: the account content has no 66px indent, orders stack instead of squeezing a table to 604px high, and a tab
  brings its content into view, clear of the sticky header. The 768 to 991 menu stays narrow like the reference, but its
  links fit inside their boxes.
- Dates read `5 November 2026`, day first and unambiguous, instead of the reference's month-first format.

### Step 8 result

Removed: `forntend.css` (1,291 lines, about 40 still in use, now in `storefront.css`), the layout's two inline style blocks
(`home.blade.php` went from 950 lines to under 200), Font Awesome, the unused Inter font, `verify.css`, `welcome.css`, `pages-auth.js`,
`page-auth.css`, `page-misc.css`, `layouts/guest`, `GuestLayout`, `auth-session-status`, the `--harvest-*` colours and every `console.log`
in the layout. The admin panel has its own layout and files, and none of them were touched.

`step8-snapshot.js` recorded the position and about 35 style values of all 29,000 elements on 80 page and width combinations
before the cleanup. Afterwards there were no page height changes and the only differences were the following, all intended:

- All icons are inline SVGs from `sf-icon`. The phone bottom bar's icons are now line icons like the rest of the site, not solid.
  Stars are one SVG shape used as a mask, so they still follow the text colour.
- The bottom bar's active background uses `--sf-primary-soft`, not the old green.

Fixed along the way:

- Search suggestions inserted product names into the page as HTML, which a product name could abuse. They are now plain text.
- **The AI chat only exists on the page when `AI_CHAT_URL` is set.** It used to make every visitor's browser contact
  `localhost:8080` on every page, which logged errors and can trigger a browser permission prompt on a live site. The feature is
  unchanged. Local `.env` keeps the old address, so it behaves as before here. See open question 3.

Phones, from `step8-phones.js` at 320, 360, 390, 430 wide and 844 x 390 landscape, in touch mode, in Chrome and WebKit:

- **The burger menu icon was invisible in WebKit, so probably on every iPhone since Step 1.** Safari does not stretch children
  inside a button, so its three lines had no width. Chrome hid this, so check WebKit after header changes.
- "Profile" no longer falls off the bottom bar at 320. The newsletter's email field has more room below 380 wide.
- Page search and price fields are 16px on tablets and phones, so iPhones do not zoom the page when they are tapped.
- The burger, slider dots and quantity arrows have larger tap areas on touch screens, with the same look.
- On account pages a tab's content appears at once, not with a delayed smooth scroll that could fight the customer's own.
- The hover lift on the bottom bar only applies with a real pointer, or it stayed stuck after a tap.

**Not tested on real phones.** WebKit is Safari's engine, but this is not Safari on an iPhone. To repeat it:
`PLAYWRIGHT_BROWSERS_PATH=$PWD/browsers npx playwright-core install webkit` in the same temporary folder as the other tools.

## Branches

```
main                          first commit only; not updated yet
upgrade/php85-laravel13       PHP 8.5 and Laravel 13; pushed by the owner
feature/storefront-redesign   the conversion, branched from the upgrade; local until the owner approves a push
feature/premium-look          colours, fonts, logo, hero and buttons, branched from the conversion; local until the owner approves a push
```

## Stack and local setup

Laravel 13.40, PHP 8.5.12, Bootstrap 5.3 from a CDN. Customer pages no longer use Font Awesome; the admin panel keeps its own
icons. Production database is MySQL.

- Preview: <http://spices-ecom.test> (Herd site, isolated to PHP 8.5; other sites stay on 8.4).
- Use `herd php artisan` and `herd composer`. Plain `php` is 8.4 and fails Composer's platform check.
- **Local database is MySQL 8.4 in Docker**, matching production. Start it with `docker compose up -d`; Docker Desktop must be
  running or the site fails. Connect with host `127.0.0.1`, port `3306`, database `spices_ecom`, user `spices`, password `secret`.
  The data lives in the Docker volume `spices-ecom_mysql-data`. `docker compose down` is safe; **`docker compose down -v` deletes the data.**
- Local `.env` is ignored by git. The data is sample data. The earlier data is kept in `database/database.sqlite` and its settings
  in `.env.backup`; neither is used now.
- Customer login: `buyer@example.com` / `Sup3r-Secret-Pass!`. Admin login: `admin@auth.com` / `123456`.
  With the same password: `many-orders@example.com` (27 orders), `new-customer@example.com` (no orders or address).
- `.env` needs a `MAIL_FROM_ADDRESS`, or registering fails. Locally it is set and `MAIL_MAILER=log`, so emails, including
  verification and reset links, are in `storage/logs/laravel.log`.
- Open security problem, found while moving to MySQL and not yet fixed: `/notifications/test` is a leftover debug page: opening it while logged in, even as a customer, sends a fake
  notification to user 12. Leave it out of any page crawl until it is removed.
- New install: `cp .env.example .env`, `herd php artisan key:generate`, `docker compose up -d`, `herd php artisan app:project-init`, then run `preview-seed.php`, `preview-step3.php`,
  `preview-step4.php`, `preview-step5.php` and `preview-step7.php` from `docs/storefront-redesign/tools/` with `herd php`. These are for local sample data only;
  never run them on a real database.
- `herd php` picks 8.5 only inside this project folder. Elsewhere use the path from `herd which-php`.

## Code map

| Path | Purpose |
|---|---|
| `public/assets/css/storefront.css` | All new styles. Tokens at the top; classes prefixed `sf-` |
| `resources/views/layouts/home.blade.php` | Customer layout: toasts, WhatsApp button, phone bottom bar, small page scripts |
| `layouts/partials/search-suggestions.blade.php`, `ai-chat.blade.php` | Header search suggestions; AI chat, only when `AI_CHAT_URL` is set |
| `layouts/partials/storefront-header.blade.php`, `storefront-footer.blade.php` | Header, navigation, mobile menu, footer |
| `layouts/partials/sf-icon.blade.php` | Inline line icons (Feather, Lucide): `@include(..., ['name' => 'cart'])` |
| `layouts/partials/home-hero.blade.php` | Photo slider and its timer, three banners |
| `components/product-card.blade.php` | `<x-product-card :product :config variant="sold">`; `variant` is optional (`sold`, `compact`) |
| `components/deal-card`, `product-row`, `rating`, `price` | Deal tile, ranked list row, stars, price |
| `welcome.blade.php`, `about.blade.php`, `contact.blade.php` | Converted pages |
| `search-results.blade.php`, `category.blade.php` | Shop listing (search and category pages) and the all-categories page |
| `layouts/partials/shop-head.blade.php` | Page banner: title, breadcrumb, category pills. Reusable on later pages |
| `layouts/partials/shop-filters.blade.php` | Category, price and stock filters; slide-in panel below 1200px |
| `layouts/partials/shop-side-extras.blade.php`, `shop-scripts.blade.php` | New products and banner; menus, filters, price slider and column holding |
| `single-product.blade.php`, `layouts/partials/product-tabs.blade.php` | Product page; its Description, Additional info and Reviews tabs |
| `components/star-input.blade.php` | Clickable star rating for review forms |
| `auth/*`, `send-verify-email-success`, `user/on-pending`, `components/auth-page`, `components/password-input` | Login, register, password and verification pages |
| `account.blade.php`, `account/*` | My Account page and its panes: dashboard, orders, address, details |
| `order-success.blade.php`, `layouts/partials/order-*.blade.php` | Order page; lines, address, progress and totals shared with the Orders pane |
| `layouts/partials/address-fields`, `address-script`, `page-crumbs` | Address form shared with checkout; breadcrumb bar |
| `errors/404.blade.php` | 404 page. `public/assets/img/storefront/404.svg` is a placeholder to replace |
| `cart.blade.php`, `checkout.blade.php`, `payment/*.blade.php` | Cart, checkout and payment hand-over pages |
| `app/Support/GuestCart.php`, `config/shop.php` | Guest cart cookie and merging; countries, states and postcode rules |
| `components/add-button.blade.php`, `layouts/partials/mini-cart.blade.php`, `cart-script.blade.php` | Add buttons, header cart panel, updating without reload |
| `layouts/partials/deal-countdown-script.blade.php` | Countdown script shared by the home and shop pages |
| `components/sort-menu.blade.php`, `components/pagination.blade.php` | Show and Sort menus; round page links |
| `app/Http/Controllers/WelcomeController.php` | Storefront controller. See `storefrontProducts()` and `shopPage()` |
| `app/Models/Product.php` | `deal_ends_at`, `scopeActiveDeal()`, `orderItems()`, `addToCartUrl()` |
| `public/assets/img/storefront/` | Placeholder SVGs, original artwork, to replace with photos later |

Patterns to keep:

- `.sf-container` is the reference's full-width container (max 1610px, 12px gutters). Unconverted pages still
  use Bootstrap's narrower `.container`, so their content is narrower until converted.
- Use `$product->addToCartUrl()` for add buttons. Products whose category has variations must open the product
  page, and non-customers cannot use the cart.
- `#searchInput`, `#suggestionsDropdown`, `.search-container` and `#cartCount` are used by existing scripts.
- Sold figures come from `order_items` and exclude cancelled orders. Do not use made-up numbers.
- Product images: `storage/products/{image}` and `storage/products/sub-images/{image_path}`. Fallback:
  `assets/img/no-product.png`.
- `.sf-shop-page .sf-container` narrows to 540, 720 and 960 at tablet widths, like the reference. The header and
  footer still use the full-width `.sf-container`, so they sit wider than the shop content at those widths.
- Raw SQL price comparisons need `CAST(? AS DECIMAL(10,2))`. Without it SQLite compares against text and returns nothing.

## Measuring and testing

The browser tools drive the installed Google Chrome with `playwright-core`. Install it outside the repo:

```bash
mkdir -p "$TMPDIR/pw" && cd "$TMPDIR/pw" && npm init -y && npm i playwright-core@1.48.2
cp /Users/malithjayasinghe/Developer/spices-ecom/docs/storefront-redesign/tools/*.js .
mkdir -p "$TMPDIR/pw/out/shots"
node compare.js "$TMPDIR/pw/out"     # home page against reference numbers, plus behaviour
```

| File | Purpose |
|---|---|
| `step8-snapshot.js` | Records every element's position and style, and compares two recordings. Use before and after any cleanup |
| `step8-phones.js` | Phone checks in touch mode: sideways scroll, bottom bar, iPhone zoom, tap targets, covered content. Add `webkit` to use Safari's engine |
| `measure.js`, `measure2.js` | Measure the reference. Copy and change the selectors and URL for new pages |
| `compare.js`, `step3.js`, `step3b.js`, `step4.js`, `step5.js`, `step6.js`, `step7.js` | Check the local site. Copy this pattern for each new step |
| `scroll-compare.js` | Scrolls the reference and our pages with a real wheel and reports what each column does |
| `reference-measurements.json` | Saved reference numbers for the header, hero, banners, card and footer |
| `admin-snap.js` | Admin panel: `save <label>` records every element on all pages, and `diff <a> <b>` compares two recordings. Use around any shared change |
| `admin-blue.js` | Admin panel: scans all pages for old template colours, old fonts and pale text |
| `admin-dash.js` | Admin dashboard: real clicks, 14 widths, table overflow, photos, and screenshots in `out/dash` |
| `admin-categories.js` | Admin categories: add, edit, hide and delete a throwaway category, a stand-in AI service, and 11 widths. Screenshots in `out/cat` |
| `admin-products.js` | Admin products: add, edit, stock, hide and delete a throwaway product, hidden category seen as a guest, a stand-in AI service, and 12 widths. Screenshots in `out/prod` |
| `admin-behave.js` | Admin panel: real clicks through menus, modals, paging, Select2, steps, Profile and the phone menu. It adds a sample product list named `Check list ...`: remove it afterwards |

`compare.js` reports one expected failure: "browse item 204x50". Those items are 199px because both columns
were made equal on purpose. It also reads the newest product's Add button, so that product must be in stock.
**The measuring scripts and saved reference numbers predate Step 9.** They expect the old hero, side card, small Add button and Nest colours, so
expect differences there. The look deliberately no longer follows Nest for these.
`step4.js`, `step5.js` and `step6.js` expect the sample data from all the preview scripts. `step6.js` places a real
sample order and leaves items in sample carts, so clear them between runs:
`herd php artisan tinker --execute="App\Models\Cart::query()->delete();"`. `step7.js` also expects `preview-step7.php`, reads
links from the mail log, briefly switches on Google login and reCAPTCHA (Google's public test keys), and restores them afterwards.
`step5.js` starts its phone checks in
Chrome's touch-screen mode, because Playwright's phone mode still reports a mouse. Compare at 1440x900 with a 3px tolerance. Also check 320, 390, 768, 1024, 1280 and 1920 wide for sideways
scrolling, and **look at the screenshots**, because numbers miss things such as link underlines.
Keep long commands in script files; very complex shell commands can be refused by a safety check.

Tests use an in-memory SQLite database (`phpunit.xml`), so they do not touch the site's MySQL data. For database changes and
raw SQL, also run them on MySQL. **Use a separate database, because tests wipe the one they run on; never use `spices_ecom`:**
create `spices_ecom_test` in the Docker container as root and grant it to `spices`, set `DB_CONNECTION=mysql`,
`DB_DATABASE=spices_ecom_test` and the other `DB_*` values in the shell before `herd php vendor/bin/phpunit --filter ShopPagesTest`,
then drop that database.

`herd php vendor/bin/phpunit`: **2 of 155 fail**, on SQLite and on MySQL 8.4. Both are in `ProfileTest` and test the admin
panel's `/profile`, and both failed before this work: `test_profile_information_can_be_updated` and
`test_user_can_delete_their_account` (accounts are soft deleted). Treat any new failure as a regression.
`tests/Feature/ShopPagesTest.php`, `ProductPageTest.php`, `CartAndCheckoutTest.php`, `CartReminderTest.php` and
`AccountPagesTest.php` cover those pages. Tests of pages using the store layout need `use SeedsSiteSettings`. JSON test
requests only send cookies after `withCredentials()`, so guest cart tests must use it.

## Open questions for the owner

1. When a deal ends, the product leaves the Deals section but keeps its discount price. Should the price
   return to normal automatically? This changes what customers pay.
2. Should the "Sold" bar be hidden for products with no sales?
3. Is the AI chat widget still wanted? It is now off the page unless `AI_CHAT_URL` is set, so it stays off a live site until then.
   If it is kept, its replies are inserted into the page without escaping, so check that before switching it on.
4. Filters on phones: kept the slide-in panel. The owner approved Step 4 without asking to change it.
5. Tablet widths: the reference narrows its header and footer along with the content. The rest of the site was left
   as reviewed.
6. Guest checkout: **decided by the owner: no guest checkout.** Customers must have an account to check out, because the
   store needs their details. Do not build it. Guests can still add to cart without logging in, and they log in or
   register at checkout with their cart kept.
7. Cart reminders: **decided by the owner and fixed.** See "Cart reminders" below.
8. Delivery options are flat prices with no link to country, and all prices use one currency from the admin panel.
   PayHere is a Sri Lankan gateway, so Stripe is the likely route for Australia.
9. Past orders overwriting each other's address: **fixed.** See "Order addresses" below.
10. Reminder emails have no unsubscribe link. Australia's Spam Act 2003 expects consent and a working unsubscribe on marketing
    email, and other countries have similar rules. A reminder also shows the price saved in the cart, and lists items that may
    have sold out since. The account page has no email preferences to connect it to yet.
11. There are no Privacy Policy or Terms pages, so the reference's terms checkbox was left out rather than linking nowhere.
    The Australian Privacy Act and most payment providers expect them.
12. Times use the server's timezone (UTC unless `APP_TIMEZONE` is set), so an Australian's morning order can show the
    previous day's date. Decide which timezone order dates should use.
14. Hiding a category: **decided by the owner:** it also hides its products everywhere on the store.
13. Account pages keep the reference's 150px of space above and below the account menu. Login and register no longer do.

## Product options: sizes and grades (branch `feature/product-variants`, 2026-11-10)

Agreed with the owner: each size and grade combination is a variant with its own price, sale price and stock, set in the admin. Grades are optional per product.

- **Data:** `product_variants` (one row per combination, `option_key` is the sorted option ids joined by `-`) and `product_variant_options`. Carts and order items have `product_variant_id`, and orders keep their own copy of the chosen options in `variation` as before.
- **Summary on the product:** for a product with variants (`has_variants`), `price`, `discount_price`, `available_qty` and `is_stock_available` are written by `Product::syncFromVariants()` from the cheapest combination that can be bought and the total stock. Listings, filters, deals, the dashboard and admin sorting read these, so they did not change. Never write those columns by hand for such a product.
- **Admin form** (`products/variants.blade.php`, script in `products/form.blade.php`): tick a category's options, and a row per combination appears with price, sale price, stock, Show and Shown first. "Fill" sets price, sale or stock for all rows or for every row with one option, such as all C5. With rows, the single price and stock fields hide. Unticking everything turns it back into a simple product. The list's inline stock box is replaced by the total "across N options".
- **Product page:** shows only options the product is sold in. Opens on "Shown first" if in stock, otherwise the first combination in stock. Changing an option updates the price, % off, stock, status, quantity limit, total and phone bar. Sold out or not offered options are faded and struck through.
- **Rules:** the server prices the cart from the variant, never the browser. A hidden or sold-out combination cannot be added. Stock comes off the combination bought, through `Product::reduceStock()`, which replaced the three copied stock blocks. Deleting an option or variation removes the combinations that use it.
- **Category options alone no longer matter** to a product. Before, every product in a category with options had to choose them, with no effect on price.
- **Sample data:** `php artisan db:seed --class=SampleVariantsSeeder` gives the sample products sizes (Cinnamon also Alba and C5 grades), opening on 100g, with a few sold-out combinations. Curry Blends stay simple. Safe to run again.
- Tests: `tests/Feature/ProductVariantsTest.php`. The two ProfileTest failures were there before this work.
- **Unsaved changes bar** (`admin-forms.js`, forms with `data-ad-unsaved`, on the product and category forms): a bar with Discard and Save appears at the bottom while the form differs from how it opened, and the browser warns before leaving. Changing a value back hides it again. A form shown again after a mistake starts with the bar showing.
- `vendor/fonts/boxicons.css`: its first font rule pointed at a missing file. It now points at `fonts/boxicons/`, like the second.

## Known issues (not caused by this work)

Fix when the page is converted, or raise with the owner:

- `logo.webp` looks like the Shopify logo. The customer site no longer uses it; check the admin panel before going live.
- Text to confirm: "UAE", "Always Open", "100% certified organic", and on the product page "Free shipping on orders
  over $50" (the store prices in LKR), "100% Organic & Natural" and "30-day money-back guarantee", and
  timezone `Asia/Dubai` in `.env.example`.
- `/notifications/test` is a leftover route that crashes (`User::find(12)`).
- `/product-lists/attach/{id}` crashes when the list does not exist.
- `app:project-init` creates `admin@auth.com` with password `123456`. Change before deploying.
- Every request with `q` adds a search tracking row, including paging, filtering and now sorting, so one search can
  count several times in the admin's search terms.
- 403 and 500 errors use Laravel's plain pages, with no way back into the store. A customer can reach the 403 by opening
  someone else's order link.
- Saved customer photos go into `public/assets/img/avatars`, so a deploy that replaces the folder would lose them.
- `x-input-error`, `x-text-input` and similar are only used by the admin `/profile` pages now. `x-text-input` with
  `type="password"` adds a show or hide button (2026-12-12).
- `ProfileTest` has 2 failing tests ("profile information can be updated", "user can delete their account"). They
  failed before the 2026-12-12 password eye change too.
- **Fixed 2026-12-12:** the password eye button on login, register and reset was out of place and its icon had no
  stroke. The CSS styled `.sf-password-wrap` but the component uses `.sf-password`, and `.sf-i` has no shared styles,
  so the toggle now styles its own SVG.
- **Fixed 2026-12-12:** Super Admin feature switches could not be changed one at a time. `groupBy('group')` dropped the
  feature keys, so every switch was named `features[0]`, `features[1]` and so on, with the same ids repeated in each group.
  The labels then flipped the wrong switches and saving turned every feature off.
- `public/assets/vendor` still holds the old admin theme's full set of files. The admin panel uses some of them, so it was left alone.

## Deploy notes

Leave `AI_CHAT_URL` empty unless the chat service is really running. Set `MAIL_FROM_ADDRESS` first: `.env.example` leaves it empty, and without it nobody can register, because the verification
email cannot be sent. Server needs PHP 8.5. Run `php artisan migrate` for `deal_ends_at`, the guest cart columns, `reminder_sent_at` and `is_order_copy`, make
sure the Laravel scheduler runs for `model:prune` and `email:cart-reminders`, and `php artisan storage:link`.
Carts already on the server count as not yet reminded, so each of those customers
gets one email on the first scheduler run, however old the cart is. Clear or mark old carts first if that is unwanted. Payments (Stripe, PayHere), Google login and sending email have not been tested with real credentials since
the upgrade. Photo upload has been tested locally.

## Demo deployment (Azure, from 2026-11-10)

- **Live demo:** <https://20-219-21-96.sslip.io> (sslip.io turns the IP into a name so Caddy can get a free HTTPS certificate). Search engines are told not to index it.
- **Server:** Azure VM `spices-ecom`, resource group `spices-ecom`, Central India, size B2ats_v2 (2 vCPU, 1 GB, about US$10 a month in all), Ubuntu 24.04, on an Azure for Students subscription (US$100 credit). Student accounts could not use B1ms or Australia East.
- **SSH:** `ssh -i ~/.ssh/spices-ecom_key.pem azureuser@20.219.21.96`
- **Stack:** Caddy, PHP 8.5 FPM (ondemand, 6 children), MySQL 8.0 tuned for low memory, 2 GB swap. App in `/var/www/spices`, database `spices`, its password in `~/.dbpass` on the server. Cron runs the scheduler, `spices-queue` systemd service runs the queue.
- **Deploy an update:** run `bin/deploy` from the project folder (no GitHub push needed). It shows the commits new since the last deploy and asks first (`bin/deploy --yes` skips the question), backs up the database to `~/backups` on the server (the newest 10 are kept), shows a maintenance page while it uploads `main`, installs packages, migrates, caches and restarts PHP and the queue, then checks the site and the queue. If a step fails, the site comes back up and the backup's name is printed. Only committed work on `main` is sent. The last deployed commit is in `/var/www/spices/.deployed-commit`.
- **Restore a backup** (only if a deploy damaged data): `gunzip -c ~/backups/<file>.sql.gz | mysql -u spices -p"$(cat ~/.dbpass)" spices` on the server.
- Later, for the real launch: GitHub Actions running the same steps on push to main (discussed with the owner 2026-11-11).
- Config is cached in production, so code must read settings with `config()`, never `env()`.
- Still demo-only: mail goes to the log, Stripe uses test keys and PayHere is in sandbox mode.
