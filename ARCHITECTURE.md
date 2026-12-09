# Architecture

Aurora Store is an event-driven PHP storefront. The rule that keeps the codebase
extensible:

> **Core owns behaviour and announces it. Modules listen and extend. Core never
> knows a module exists.**

There is no Composer autoloader and no namespaces. Target runtime is **PHP 7.4+**.

**Classes** are used only for Hooks, Filters, and Value Objects (plus filter
traits). **Core and Modules are free functions**, loaded with `include_once` via
`glob`, and discovered as event listeners by naming convention.

---

## Layers

```text
┌─────────────────────────────────────────────────────────┐
│  Entry: index.php · cron.php · install.php · upgrade.php│
├─────────────────────────────────────────────────────────┤
│  config.php · helpers.php · database.php                │
├─────────────────────────────────────────────────────────┤
│  kernel/plugin_loader.php   (do_action / apply_filter)  │
├──────────────────────┬──────────────────────────────────┤
│  Events/Hooks/       │  Events/Filters/                 │
│  (“this happened”)   │  (“contribute / mutate this”)    │
│  classes             │  classes (+ traits)              │
├──────────────────────┴──────────────────────────────────┤
│  ValueObjects/*   typed value classes                   │
├─────────────────────────────────────────────────────────┤
│  Core/*     capability functions; fire hooks & filters  │
├─────────────────────────────────────────────────────────┤
│  Modules/*  page controllers + listeners (removable)    │
├─────────────────────────────────────────────────────────┤
│  pages/*.page.php   file-based routes + page views      │
├─────────────────────────────────────────────────────────┤
│  templates/         layouts, partials, error pages      │
└─────────────────────────────────────────────────────────┘
```

If every file under `Modules/` were deleted, Core would still load and run;
pages that call into modules would fail, and listeners would be gone.

---

## Directory map

| Path | Role |
|------|------|
| `index.php` | HTTP front controller; defines `PAGES_DIR` |
| `cron.php` | CLI scheduler (`Cron_run`) |
| `install.php` | Drop/recreate schema, seed, sync permissions |
| `upgrade.php` | Additive schema + permission sync for live DBs |
| `config.php` | Default config (env overrides for DB, Paystack, etc.) |
| `helpers.php` | Loaders, layouts, session, URL, `route_listen()` |
| `database.php` | PDO helpers (prepared statements, pagination, TX) |
| `schema.sql` / `schema.sqlite.sql` | Authoritative column set |
| `seed.sql` | Demo data for install |
| `kernel/plugin_loader.php` | Event bus |
| `Core/` | Domain capability **functions** (`User_login`, …) |
| `Modules/` | Feature packages as **functions** (removable) |
| `Events/Hooks/` | Immutable “something happened” payload **classes** |
| `Events/Filters/` | Mutable contribution **classes** |
| `ValueObjects/` | Small typed **classes** (`Email`, `Password`, …) |
| `pages/` | One `{uri}.page.php` per URL path (`/` → `index.page.php`) |
| `templates/` | Layouts (`default`, `admin`), partials, HTTP error pages |
| `storage/uploads/` | Private uploads (served via media routes) |
| `ecommerce_site_theme/` | Static design reference only (not runtime) |

Include paths use capital `Core/` and `Modules/` (see `helpers.php`). Match that
case on Linux; macOS is usually case-insensitive.

---

## Bootstrap & entry points

### HTTP (`index.php`)

1. Configure session cookie (`httponly`, `SameSite=Lax`, `secure` when HTTPS)
2. Load `config.php` → `helpers.php` → `database.php` → `kernel/plugin_loader.php`
3. `define('PAGES_DIR', …/pages)`
4. `load_filters()` → `load_hooks()` → `load_value_objects()` → `load_core()` → `load_modules()`
5. `route_listen(get_request_uri(), get_request_method())`
6. Map thrown `"404"` / `"403"` / `"419"` to error templates; everything else → 500 + `error_log`

### Cron (`cron.php`)

Same plugin load order, then `Cron_run()` (or `--list` / `--job=key`).

### Install / upgrade

- **`install.php`** — applies schema, seeds, loads plugins, syncs `PermissionFilter` into `permissions` / `role_permissions`
- **`upgrade.php`** — adds missing tables/columns (and SQLite indexes); syncs permissions without wiping data

### Dev server

```bash
php -S 127.0.0.1:8000 -t . index.php
```

Document root is the project root; `index.php` is the router script.

---

## File-based routing

Routes are **files under `pages/`**, not a registry modules fill in.

| Request path | Page file |
|--------------|-----------|
| `/` | `pages/index.page.php` |
| `/products` | `pages/products.page.php` |
| `/admin/orders/view` | `pages/admin/orders/view.page.php` |
| `/cart/add` | `pages/cart/add.page.php` |

`route_listen()`:

1. Strips the query string and trailing slash
2. Maps `/` → `index`, otherwise uses the path as a relative file under `PAGES_DIR`
3. Throws `"404"` when the `.page.php` file is missing
4. Runs `Csrf_guard` for mutating methods (unless `CsrfExemptFilter` covers the URI)
5. `include`s the page file

HTTP method is **not** part of the filename. The page itself branches on
`get_request_method()` (GET shows the form, POST runs the action, anything else
throws `"404"`).

### Page shape

A page owns both the controller wiring and the HTML. PHP at the top prepares
data (usually by calling a module function that **returns** an array); markup
follows; layout helpers wrap the body.

```php
<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_login();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_loginForm();
if (!is_array($data)) {
    return; // redirected
}
extract($data);
fe_start($data);
?>
<!-- page HTML -->
<?php
fe_stop();
```

| Helper | Layout |
|--------|--------|
| `fe_start($data)` / `fe_stop()` | `templates/default.tpl.php` (storefront) |
| `admin_start($data)` / `admin_stop()` | `templates/admin.tpl.php` (back office) |

Pass the same `$data` into `*_start()` that you `extract()` for the body so the
layout can see shared vars (especially `$flash`). The start/stop pair buffers
the HTML into `$content` for the layout.

Action-only paths (POST handlers, media streams, cron URL) are thin pages that
call a module function and return — no layout.

Standalone HTML (e.g. the walk-in receipt) may capture with `ob_start()` and
`echo ob_get_clean()` instead of a site layout.

### What stays in `templates/`

| Kind | Examples |
|------|----------|
| Layouts | `default.tpl.php`, `admin.tpl.php` |
| Error pages | `404`, `forbidden`, `expired`, `error` (via `render_safely`) |
| Partials | `stars`, `price_tag`, `order_tracking`, `bnpl_plan`, `styles` |

Partials are still pulled in with `load_template('stars', …, '')`. Full page
views live in `pages/`, not here.

---

## Request lifecycle

```text
Browser → index.php
  ├─ session_start
  ├─ load config, helpers, DB, plugin_loader
  ├─ PAGES_DIR
  ├─ glob-include Filters, Hooks, ValueObjects, Core, Modules
  │     └─ Core/Modules basenames → $glob_listeners
  │     └─ listener functions named Basename_EventClass
  └─ route_listen(URI, METHOD)
        ├─ resolve pages/{path}.page.php
        ├─ Csrf_guard (mutating methods; unless CsrfExemptFilter)
        └─ include page
              ├─ method branch (GET / POST / …)
              ├─ Module_function → data array | redirect | binary
              ├─ extract + fe_start / admin_start
              ├─ page HTML (may load_template partials)
              └─ fe_stop / admin_stop → layout
```

Module controller functions take **no arguments**. Input comes from
`get_request_param()` / `get_request_file()`. View functions **return** data
(including `flash` via `take_flash()`); they do not render templates themselves.

---

## Event bus (`kernel/plugin_loader.php`)

| API | Meaning |
|-----|---------|
| `do_action($hookObject)` | Fire listeners (side effects; return ignored) |
| `apply_filter($filterObject)` | Pass the same object through all contributors; **return it** |

`add_action` / `add_filter` still exist as unused legacy stubs. **Do not use them.**

### Auto-registration by function name

`load_core()` and `load_modules()` record each file basename in `$glob_listeners`
(e.g. `User`, `AccountModule`).

When `apply_filter` or `do_action` runs, for each listener basename it looks for:

```text
{Basename}_{FilterOrHookClass}($object)
```

and calls it when `function_exists`. Examples:

| Function | Discovered for |
|----------|----------------|
| `AccountModule_SettingFilter` | `apply_filter(new SettingFilter([]))` |
| `AccountModule_NavigationFilter` | `apply_filter(new NavigationFilter([]))` |
| `MailModule_OrderPaidHook` | `do_action(new OrderPaidHook(...))` |
| `Product_ProductsViewFilter` | `apply_filter(new ProductsViewFilter(...))` |

Ordinary Core/Module functions use the same basename prefix with an action name
(`User_login`, `HomeModule_index`, `Csrf_token`). PHP function names are
case-insensitive — avoid helpers that collide with those names
(`csrf_token` vs `Csrf_token`).

### Hooks vs filters

| | Hooks | Filters |
|--|-------|---------|
| Intent | Notify after a fact | Contribute / mutate before a decision |
| Naming | `<Subject><PastTense>Hook` | `<Subject>Filter` |
| Shape | Public props + constructor | Public props + `add*` mutators |
| Call site | Core after a successful write | Core (or a page/module) before a decision |
| Listener name | `{Basename}_{HookClass}` | `{Basename}_{FilterClass}` |

Examples of hooks: `UserRegisteredHook`, `OrderPaidHook`, `MerchantApprovedHook`,
`BnplInstallmentPaidHook`, `CronJobRanHook`.

Examples of filters (extension surfaces):

| Filter | Purpose |
|--------|---------|
| `PermissionFilter` | Declare permission slugs (+ default roles) |
| `SettingFilter` | Admin settings groups/fields |
| `NavigationFilter` | Storefront header links |
| `AdminMenuFilter` | Back-office sidebar |
| `PaymentMethodFilter` | Checkout payment options |
| `OrderTotalFilter` | Tax / fees / shipping |
| `CronFilter` | Scheduled jobs (handler is a **function** name) |
| `ProductCatalogueFilter` / `ProductLookupFilter` / `ProductAdminFilter` | Compose product SQL |
| `ProductsViewFilter` | Shop listing chrome (categories, sorts, …) |
| `CheckoutViewFilter` / `OrderViewFilter` | Checkout and order page view models |
| `OrderPanelFilter` | Extra panels on the order page |
| `CsrfExemptFilter` | Opt URIs out of CSRF (e.g. webhooks) |

---

## Module system

There is **no `ModuleInterface` and no module class**. A module file exports
functions whose names start with the file basename:

```php
// Modules/HomeModule.php
function HomeModule_SettingFilter(SettingFilter $settingFilter)
{
    $settingFilter->addGroup('home', 'Home page', 'What sits under the slides.', 16);
    $settingFilter->add('home', 'home.featured_count', 'Products to feature', 'number', '6');
}

function HomeModule_index()
{
    return [
        'slides' => BannerSlide_visible(),
        'result' => Product_paginate(['sort' => 'latest', 'page' => 1], HomeModule_featuredCount()),
        'categories' => Product_categories(),
        'flash' => take_flash(),
    ];
}
```

Conventions:

1. File basename prefixes every function (`HomeModule_…`)
2. Drop the file in `Modules/`; loaders pick it up automatically
3. Filter/hook listeners must be named `{Basename}_{EventClass}`
4. **URLs are pages**, not module registrations — add `pages/…page.php` and call into the module
5. Core must keep working if the module file is removed

### Modules (22)

| Module | Responsibility |
|--------|----------------|
| `HomeModule` | Storefront home data (banners + featured products) |
| `ShopModule` | Catalogue browse data |
| `CartModule` | Session cart |
| `CheckoutModule` | Place order; Paystack card option |
| `AccountModule` | Register / login / verify / password / account |
| `WalletModule` | Balance, QR, top-up; payment method `wallet` |
| `BnplModule` | Instalments UI + admin; payment method `bnpl`; cron job |
| `MerchantModule` | KYC apply + merchant catalogue |
| `StoreModule` | Walk-in counter (QR pay → `orders` with `channel=store`) |
| `SettlementModule` | Hold / release merchant share; listens `OrderPaidHook` |
| `OrderModule` | Back-office fulfilment |
| `CatalogueModule` | Platform-owned products |
| `CategoryModule` | Category CRUD + images |
| `BannerModule` | Home slides |
| `ReviewModule` | Reviews + moderation |
| `ModerationModule` | Product / image status |
| `BackOfficeModule` | Admin shell: merchants, users, roles |
| `SettingsModule` | Assembled settings UI |
| `MailModule` | Email on lifecycle hooks |
| `NotificationModule` | `error_log` listeners only (safe to delete) |
| `MediaModule` | Serve private uploads |
| `CronModule` | HTTP cron trigger + admin UI |

---

## Core domain (`Core/`)

Core files hold rules and data access as **functions** (`User_register`,
`Access_can`, `Order_place`, …). They announce hooks/filters; they do **not**
`require` or name modules.

| Basename | Role |
|----------|------|
| `User` | Accounts, session auth, verification |
| `Access` | RBAC (`Access_can` / `Access_guard` / `Access_gate`) |
| `Cart` | Session cart |
| `Checkout` | Summary, payment resolution, `Checkout_process` |
| `Order` | Place / pay / assign / fulfil |
| `Product` | Catalogue CRUD & public queries via purpose filters |
| `ProductImage` | Upload / order / flag |
| `Category` | Categories; joins into product filters |
| `Merchant` | KYC lifecycle & catalogue visibility |
| `Wallet` | Balance, codes, top-ups, spend |
| `Paystack` | Gateway HTTP + local `simulate` mode |
| `PaymentAuthorization` | Saved tokens for BNPL collection |
| `Bnpl` | Plans, schedule, collect due instalments |
| `Settlement` | Schedule / release merchant payouts |
| `Store` | Merchant counter basket + QR charge |
| `Review` | One review per user/product |
| `BannerSlide` | Home carousel |
| `Setting` | DB overlay for config sections (`Setting_overlay`) |
| `Cron` | Due-job runner over `CronFilter` (`Cron_run`) |
| `Csrf` | Token + route guard (`Csrf_token`, `Csrf_guard`) |
| `Verification` | Hashed one-time codes |
| `Mailer` | `mail()` or Mailtrap HTTP |
| `Upload` | MIME/size checks under `storage/uploads` |
| `Moderation` | Audit log writes |
| `QrCode` | Dependency-free QR encoder |

Shared mutable state that used to be `static` properties is file-level
(e.g. `$Access_cache`, `$Setting_cache`) with `global` inside the functions that
touch it.

---

## Config, schema, storage

### Config

`config.php` sections include `app`, `database`, `session`, `email`, `paystack`,
`shop`, `home`, `checkout`, `wallet`, `bnpl`, `settlement`, `cron`, `uploads`,
`kyc`, and others. Env examples: `APP_URL`, `DB_*`, `PAYSTACK_*`, `CRON_TOKEN`.

`load_config($section)` merges file defaults with DB `settings` via
`Setting_overlay()` — except `database`, which never comes from the DB.

### Schema authority

Every column Core/Modules use must appear in `schema.sql` (MySQL) or
`schema.sqlite.sql`. Permissions are **not** SQL-seeded; modules declare them
through `PermissionFilter`, and install/upgrade sync them.

### Storage

Uploads live outside the public tree under `storage/uploads/` and are served
only through media routes that re-check auth/moderation. SQLite commonly uses
`storage/database.sqlite` when `DB_DRIVER=sqlite`.

---

## How to extend

### Add a page (URL)

1. Create `pages/path/to/resource.page.php` matching the URL path
2. Branch on `get_request_method()`; call into a Module (or Core) function
3. For HTML responses: `extract($data); fe_start($data);` … markup … `fe_stop();`
   (or `admin_start` / `admin_stop` for the back office)
4. Guard access in the module function (`Access_gate`, redirects, `"403"` / `"404"`)

### Add a module

1. Create `Modules/MyFeatureModule.php` with `MyFeatureModule_*` functions
2. Name filter/hook listeners `MyFeatureModule_{EventClass}` — no manual registration
3. Add `pages/*.page.php` for any URLs the feature exposes
4. Put defaults in `config.php`; expose admin fields via `MyFeatureModule_SettingFilter`
5. New columns only after they exist in `schema.sql` (+ `upgrade.php` for live DBs)
6. Run install/upgrade so new permissions exist

### Add a hook

1. `Events/Hooks/SomethingHappenedHook.php` (payload class only)
2. In Core, after the write: `do_action(new SomethingHappenedHook(...))`
3. In a Module: `function MyModule_SomethingHappenedHook(SomethingHappenedHook $h) { … }`

### Add a payment method

Contribute via `PaymentMethodFilter` from a module function
(`WalletModule_PaymentMethodFilter`, …). `Checkout` only consumes the filter; it
does not hardcode methods.

### Add a cron job

From a module listener:

```php
$cronFilter->addJob($key, $label, 'MyModule_runJob', $everyMinutes, $description);
```

The third argument is a **function name**. Run via `php cron.php`,
`/cron/run?token=…`, or admin “run now”.

### Extend product queries

Prefer contributing to `ProductCatalogueFilter`, `ProductLookupFilter`, or
`ProductAdminFilter` instead of querying `products` ad hoc from modules.

---

## Conventions

- **Dependency rule:** Core → helpers / DB / events only. Modules → Core + events. Core must not reference Modules. Pages may call Modules and Core.
- **Shape:** Hooks, Filters, Value Objects are classes. Core and Modules are functions.
- **Naming:** `*Module`, `*Hook`, `*Filter`; Core basenames are nouns (`User`, `Order`). Functions are `{Basename}_{suffix}`. Pages are `{path}.page.php`.
- **Errors:** `throw new Exception("message")`; use `"404"` / `"403"` / `"419"` for HTTP mapping.
- **Pages:** escape with `htmlspecialchars()`; money via `format_money()`; flash via `set_flash` / `take_flash` in `$data`.
- **DB:** only schema columns; always bind parameters.
- **Listeners:** naming convention only — no file-bottom `add_filter` / `add_action`.
- **Design reference:** `ecommerce_site_theme/`; live UI is `pages/` (+ layouts/partials in `templates/`).

For product behaviour, setup, and feature docs, see [README.md](README.md).
