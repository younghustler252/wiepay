---
name: build-feature
description: Builds a feature in this event-driven PHP framework following its Core/Modules/Events conventions, where Core functions own behaviour and fire hooks and filters while Modules extend them via naming-convention listeners. Use when adding a route, page, module, hook, filter, core capability, template, config key, or database access to this project.
disable-model-invocation: true
---

# Build Feature

Adds features to this procedural + event-driven PHP app without breaking its architecture.

**PHP target:** 7.4+. The codebase uses scalar type hints, nullable types (`?Phone`), and `??`. Do not downgrade to PHP 5.6 syntax in this repo.

## Mental model

**Core owns behaviour and announces it. Modules listen and extend. Core never knows a module exists.**

| Layer | Path | Role |
|-------|------|------|
| Core | `Core/` | Application capabilities as free functions (`User_login`, `Order_place`). Owns data access and business rules. Fires hooks, applies filters. |
| Hooks | `Events/Hooks/` | Payload **classes** for notifications: "this happened". Fired with `do_action()`. |
| Filters | `Events/Filters/` | Mutable **classes** modules reshape: "contribute to this". Applied with `apply_filter()`. |
| Value objects | `ValueObjects/` | Small typed **classes** (`Email`, `Password`, `Name`, …). |
| Modules | `Modules/` | Extensions as free functions. Pages call them; listeners auto-register by name. |
| Kernel | `kernel/plugin_loader.php` | Event bus: `do_action`, `apply_filter` (legacy `add_*` stubs are unused). |
| Helpers | `helpers.php` | Procedural utilities: config, loaders, layouts, request, routing. |
| Database | `database.php` | `db_*` functions over a single PDO connection. |
| Pages | `pages/` | File-based routes: one `{path}.page.php` per URL. |
| Templates | `templates/` | Layouts and partials (`*.tpl.php`). |
| Config | `config.php` | Returns one array, read with `load_config('key')`. |

**What stays as classes:** Hooks, Filters, Value Objects (and filter traits like `BuildsProductQuery`).

**What is functions:** Everything in `Core/` and `Modules/` — named `{Basename}_{suffix}`.

Direction of dependency is one-way:

- Core **may** use `helpers.php`, `database.php`, hooks and filters.
- Modules **may** use Core functions, helpers, database, hooks and filters.
- Core **must not** reference any module function, and must keep working if every file in `Modules/` is deleted.

## Naming and auto-registration

`load_core()` / `load_modules()` register each file basename in `$glob_listeners` (e.g. `User`, `AccountModule`).

`apply_filter($object)` and `do_action($object)` call every existing function named:

```text
{ListenerBasename}_{FilterOrHookClassName}($object)
```

Examples:

| Function | Role |
|----------|------|
| `AccountModule_SettingFilter(SettingFilter $f)` | Contributes settings |
| `AccountModule_NavigationFilter(NavigationFilter $f)` | Contributes nav links |
| `MailModule_UserRegisteredHook(UserRegisteredHook $h)` | Reacts to registration |
| `Product_ProductsViewFilter(ProductsViewFilter $f)` | Core contributes listing chrome |

Ordinary capability functions use the same basename prefix with the old method name:

| Function | Role |
|----------|------|
| `User_login(Email $email, Password $password)` | Sign in |
| `Order_place(...)` | Persist an order |
| `HomeModule_index()` | Home page data |
| `AccountModule_loginForm()` | Login view model |

PHP function names are **case-insensitive**. Do not add a helper like `csrf_token()` beside `Csrf_token()` — they collide. Prefer the Core name (`Csrf_token`, `Product_saving`) or a clearly different helper name (`csrf_field`, `can`, `order_payment_label`).

## Bootstrap order (constrains everything)

`index.php` loads in this order, and each new file must fit it:

```
session_start → config.php → helpers.php → database.php → kernel/plugin_loader.php
→ load_filters() → load_hooks() → load_value_objects() → load_core() → load_modules()
→ route_listen()
```

Consequences to respect:

- Filters, hooks, and value objects load **before** Core and Modules, so `SettingFilter` and `Email` resolve when Core/Module files are included.
- Loaders glob whole directories. Dropping a correctly named file into the right folder is the entire wiring step — there is **no** `add_filter` / `add_action` registration to write.
- Listener discovery is by function name only. Misspell `AccountModule_SettingFilter` and the settings group silently never appears.

## Checklist

Copy and track:

```
Task Progress:
- [ ] Decide Core capability vs Module extension (or both)
- [ ] Hook/Filter classes in Events/Hooks/ or Events/Filters/ (if needed)
- [ ] Core functions in Core/ firing them
- [ ] Module functions in Modules/ (listeners named Basename_EventClass)
- [ ] Page(s) in pages/ calling module functions
- [ ] Partial/layout in templates/ if needed
- [ ] Config keys in config.php if needed
- [ ] php -l every changed file
- [ ] Boot with php -S and curl the route
```

## Step 1: Pick the layer

Ask what the change actually is:

- New capability the app owns (accounts, orders, payments) → **Core functions**, plus the hooks/filters they announce.
- New URL, page, or reaction to something Core already announces → **Module** (+ page) only.
- Capability that must be extensible → Core functions **and** the hook/filter they fire; the module consumes it via a named listener function.

If a feature needs Core to call into module-specific behaviour, that is the signal to fire a hook or apply a filter instead.

## Step 2: Define the event contract

**Hook** = notification. Named `<Subject><PastTenseVerb>Hook`. Public typed properties assigned in the constructor, no logic:

```php
<?php 

class UserLoggedInHook{

    public string $email = '';
    public string $password = '';
    public int $userId = 0;

    function __construct(string $email, string $password, int $userId){
        $this->email = $email;
        $this->password = $password;
        $this->userId = $userId;
    }
}
```

**Filter** = contribution point. Named `<Subject>Filter`. Public typed properties plus mutator methods listeners call:

```php
<?php 

class SettingFilter{

    public array $groups = [];

    public function __construct(array $groups){
        $this->groups = $groups;
    }

    public function addGroup(string $key, string $label, string $description = '', int $position = 50){
        // ...
    }
}
```

Filter constructors take the starting value, because the caller creates them inline: `apply_filter(new SettingFilter([]))`.

## Step 3: Core fires, never calls modules

Core does the work, then announces it:

```php
do_action(new UserLoggedInHook($email, $password, $userId));   // notify; return value ignored
$filter = apply_filter(new OrderTotalFilter($total));          // collect changes; read $filter->total
```

`apply_filter()` returns the same object after every listener has mutated it. `do_action()` returns nothing — never rely on a hook to produce a value.

Listeners are discovered by name; a missing function is skipped (no throw). Typos fail silently until you notice the contribution is absent.

## Step 4: Module listens and serves pages

A module file is free functions only — no class, no bottom-of-file registration:

```php
<?php

function FooModule_SettingFilter(SettingFilter $settingFilter)
{
    $settingFilter->addGroup('foo', 'Foo', 'Demo feature.', 40);
    $settingFilter->add('foo', 'foo.message', 'Message', 'text', 'Hello');
}

function FooModule_UserLoggedInHook(UserLoggedInHook $userLoggedInHook)
{
    error_log("Foo noticed login for {$userLoggedInHook->email}");
}

function FooModule_index()
{
    $config = load_config('foo');

    return [
        'message' => (string) ($config['message'] ?? 'Hello'),
        'flash' => take_flash(),
    ];
}
```

Then add `pages/foo.page.php` that calls `FooModule_index()`.

## Routing and pages

- Routes are **files under `pages/`**, not a filter or registry.
- `/products` → `pages/products.page.php`; `/` → `pages/index.page.php`.
- HTTP method is not in the filename. The page branches on `get_request_method()`.
- Pages call module (or Core) functions. View helpers **return** a data array; they do not render.
- Read input with `get_request_param('name')`, `get_request_file()`, `get_request_method()`.
- HTML pages: `extract($data); fe_start($data);` … markup … `fe_stop();` (or `admin_start` / `admin_stop`).
- Unmatched paths throw `Exception("404")`. Throw `"403"` / `"419"` for forbidden / CSRF.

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

## Templates

```php
load_template('stars', ['rating' => $rating], '');   // partial, no layout
```

Layouts for full pages are `fe_start` / `fe_stop` and `admin_start` / `admin_stop`, not `load_template` of a whole page.

- Partials live in `templates/` as `<name>.tpl.php`.
- The data array is `extract()`ed.
- Escape output with `htmlspecialchars()`. Use `format_money()` for money.

## Database

Use the `db_*` functions; never construct `PDO` or write `mysqli` in a feature.

```php
$rows  = db_fetch_all("SELECT * FROM orders WHERE email = ?", [$email]);
$row   = db_fetch("SELECT * FROM orders WHERE id = ?", [$id]);   // null when no match
$count = db_count("SELECT * FROM orders WHERE status = ?", ['paid']);
$total = db_sum("SELECT * FROM orders WHERE status = ?", 'total', ['paid']);
db_query("INSERT INTO orders (email, total) VALUES (?, ?)", [$email, $total]);
$id    = db_insert_id();
```

- Always bind values as parameters. Never interpolate request data into SQL.
- Multi-statement writes wrap in `db_begin_transaction()` / `db_commit()`, with `db_rollback()` on failure.
- Only use columns that exist in `schema.sql` / `schema.sqlite.sql`. Do not invent fields.

## Config

Add keys to the array in `config.php` and read them with `load_config('section')`, which returns `[]` when absent and overlays DB settings via `Setting_overlay` (except `database`). Never read the `$config` global directly outside `helpers.php`.

## Cron jobs

Register through `CronFilter` with a **function name**, not a class/method:

```php
function BnplModule_CronFilter(CronFilter $cronFilter)
{
    $cronFilter->addJob(
        'bnpl.installments',
        'Collect due instalments',
        'BnplModule_collectDue',
        60,
        'Charges due instalments.'
    );
}

function BnplModule_collectDue()
{
    return Bnpl_collectDue();
}
```

## Coding conventions

- Hooks, Filters, Value Objects: one class per file; file name matches the class name.
- Core / Modules: free functions prefixed with the file basename (`User_`, `AccountModule_`).
- Naming: `<Name>Module`, `<Subject><Verb>Hook`, `<Subject>Filter`; Core basenames are plain nouns (`User`, `Order`).
- Files open with `<?php`. Four-space indent; match the file you are editing.
- Type-hint parameters (`string $email`, `SettingFilter $settingFilter`).
- Signal errors with `throw new Exception("message")`.
- Includes must match on-disk directory case (`Core/`, `Modules/`), since case-insensitive macOS hides breakage that fails on Linux.

## Verify before finishing

```bash
php -l Core/Order.php && php -l Modules/OrderModule.php && php -l pages/orders.page.php
php -S 127.0.0.1:8000 -t . index.php &
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/orders
```

A route that returns 404 usually means the page file path is wrong. A missing settings tab or nav link usually means the listener function name does not match `{Basename}_{FilterClass}`.

## Anti-patterns

- Core instantiating, referencing, or checking for a module.
- Adding behaviour to Core that a module could contribute through a hook or filter.
- A module changing Core files instead of listening to an event; if the event does not exist, add it to Core and let the module consume it.
- Editing `index.php` or `helpers.php` loaders to register a new capability — drop the file in the right folder instead.
- Using `add_filter` / `add_action` (legacy; discovery is by function name).
- Introducing a `class` in `Core/` or `Modules/` — those layers are functions.
- Helper functions whose names collide with Core functions under PHP’s case-insensitive rules (`csrf_token` vs `Csrf_token`).
- SQL, `PDO`, or raw `$_SERVER` / `$_REQUEST` access in a template.

## Additional resources

- Full worked feature spanning Core, hook, filter, module and page: [examples.md](examples.md)
- Project architecture: [ARCHITECTURE.md](../../../ARCHITECTURE.md)
