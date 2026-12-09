# WiePay UI redesign: handoff

Plain-PHP storefront (marketplace, wallet, BNPL, merchant counter, back office). Goal: mobile-first, premium UI matching the React reference (navy / emerald / orange oklch tokens, Inter, shadcn-like). Delivery format: unified-diff patches (`diff -ruN old new`, applied with `patch -p1`).

## Run it
```
php install.php   # with DB_DRIVER=sqlite DB_NAME=storage/database.sqlite (seeds data)
APP_URL=http://127.0.0.1:PORT DB_DRIVER=sqlite DB_NAME=storage/database.sqlite PAYSTACK_SIMULATE=1 php -S 127.0.0.1:PORT -t . index.php
```
APP_URL must match the port. Logins: admin@example.com/admin12345, merchant@example.com/merchant12345, ada@example.com/ada12345, tunde@example.com/tunde12345 (all verified).
Mail: under `php -S` the mailer auto-switches to the log driver; codes appear in `storage/logs/app.log`. Real hosts use the configured driver.

## Templating
`load_template(name, data, layout)`; `fe_start()/fe_stop()` (storefront), `admin_start()/admin_stop()` (admin). `resolve_template` tries `templates/components/<name>` then `templates/<name>`. Helpers: `url()`, `csrf_field()`, `format_money()`, `take_flash()/set_flash()`, `can()`, `load_config()`, `User_current()`.
Architecture: `Modules/*` register filters, `Core/*` domain functions, `ValueObjects/*` validated types. Nav: `NavigationFilter::addLink(label, uri, position, method, options)`; admin: `AdminMenuFilter` (label, uri, permission).

## Design system (`templates/styles.tpl.php`, Tailwind v4 browser build)
Tokens: navy `--primary`, emerald `--secondary`, orange `--brand-orange` (ONE primary action per screen), `.brand-band` is the only dark block. Classes: `.card .card-flush .btn(-accent|-ghost|-danger|-sm|-block) .input .label .field .chip .pill.<status> .flash .noimage .action-link .nav-menu .bottom-nav .filter-sheet .product-media .glass-chip .split .admin-sidebar .admin-link`.
Components (`templates/components/`): page_header, empty_state, filter_chips, pagination, section_header, card_title, steps, price_tag, product_card, split_plan, stat_card, metric, summary_rows, stars, balance_card, otp_input.

## Soft navigation (no page refresh)
`templates/partials/soft-nav.tpl.php`, included by both layouts (`<body data-shell="store|admin">`). Fetches GET links/forms, swaps `<body>`, pushState/popstate, progress bar, View Transition when available. Falls back to a full load for: modified clicks, `target`, `download`, `data-no-soft`, other origins, POST forms, non-HTML, `/logout`, `/media/`, `/assets/`, and shell changes. Scripts marked `data-soft-persist` are never re-run. Page scripts are re-evaluated in a block, so top-level `const`/`let` are safe; avoid `window.addEventListener` without cleanup (listeners accumulate, e.g. `pageshow`).

## Done
Nav and role-aware menus, cart images, auth (login, 2-step register: account then verify with OTP boxes, forgot, reset), wallet / bank / redeem, account, orders, premium storefront pass (home, products, product, sticky buy bar), admin shell + overview, About (reference style), dev mail logging, soft navigation.

## Open list (in order)
1. Admin pages restyle: Orders + order view, KYC / merchants + merchant view, Products + image moderation, Settings (legacy `gray-*` classes), Users + Roles, then Instalments, Settlements, Catalogue (+ import), Categories, Reviews, Banners, Cron, Logs.
2. Sell page as a public landing page with sign-up CTA (`pages/sell.page.php`, `pages/sell/apply.page.php`, `MerchantModule_apply`).
3. Back-office pages and merchant dashboard polish.
4. Real product photos (seeds are gradient placeholders).
5. At the very end, only when the owner says so: delete root-level duplicate templates (`product_card`, `option_card`, `order_summary`, `cart_qty`, `qty_input`, `review_card`, `stars`, `auth-panel`, ...).

## Screenshot harness
Tailwind CDN and npm are blocked in the sandbox. Compile with local `/opt/npm-tools/node_modules/tailwindcss/dist/lib.mjs` (`compile`) from the LAST `<style type="text/tailwindcss">` block of `styles.tpl.php`; inject Font Awesome from `/opt/npm-tools/node_modules/@fortawesome/fontawesome-free`; Playwright at 390 wide (dsf 2) and 1280, CDN requests aborted. Start the server and run the test in the same command.

## Files to request in a new chat
Full source zip. Most relevant: `templates/styles.tpl.php`, `templates/admin.tpl.php`, `templates/components/*`, `pages/admin/*`, `Modules/Admin*.php`.
