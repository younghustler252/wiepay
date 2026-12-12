# Aurora Store

An event-driven PHP storefront: accounts and wallets, Paystack top-ups and checkout,
buy now pay later, guest checkout, merchant onboarding with admin-approved KYC, and a
back office that configures every module from one settings page.

How the pieces fit together — Core/Module **functions**, Hook/Filter/ValueObject
**classes**, file-based pages under `pages/`, naming-convention listeners, and extension
points — is documented in [ARCHITECTURE.md](ARCHITECTURE.md).

## Running it

```bash
DB_DRIVER=sqlite DB_NAME=storage/database.sqlite PAYSTACK_SIMULATE=1 php install.php
DB_DRIVER=sqlite DB_NAME=storage/database.sqlite php -S 127.0.0.1:8000 -t . index.php
```

Instalments are collected on a clock rather than on a request, so a deployment also
wants `cron.php` running once a minute:

```bash
* * * * * cd /path/to/app && php cron.php >> storage/cron.log 2>&1
```

Drop the `DB_DRIVER` and `DB_NAME` variables to use MySQL, which is the default and
whose authoritative schema is [`schema.sql`](schema.sql). `install.php` drops and
recreates every table, so only run it when you mean to start over.

### Updating a database you cannot empty

When the schema grows — a column added to `products`, a table a new module needs — a
database built before that change starts failing on the missing table or column, and
`install.php` is no help because it would take the orders with it. `upgrade.php` is the
other half of that:

```bash
php upgrade.php
```

It reads the same schema file and adds only what is absent: tables declared since the
database was built, columns added to tables that already exist, and — for SQLite —
any standalone `CREATE INDEX` the schema names. MySQL indexes live inside
`CREATE TABLE`, so they arrive with a new table but are not added to an existing one
by this script. Then it syncs what the modules declare, so a permission or a setting that
arrived with a new module exists too. Nothing is dropped, retyped or reset, no row is
touched, and running it twice does nothing the second time. What it will not do is
notice a column whose type or default changed, or one that was removed — those need a
decision about the data in them.

`PAYSTACK_SIMULATE=1` is worth setting on the first install: it records "simulate
payments" as on, so wallet top-ups and card checkout complete without ever reaching
Paystack. Without it the switch is recorded as off, which is the right default for a
real deployment. Either way you can change it afterwards at `/admin/settings`.

## Signing in

Accounts sign up and sign in with a phone number (Nigerian mobile, in any of `0803…`,
`803…`, `+234803…` form) and a password. Email is optional. Verification and password
reset codes go by SMS. The SMS provider is a temporary stand in: nothing is sent, and
each message is written to `storage/logs/sms.log`. See `Core/Sms.php` to plug in a real
one. `install.php` prints the number it gave each test account.

### Customers and sellers are separate accounts

| | Customer | Seller |
|---|---|---|
| Sign up and sign in | `/register`, `/login` | `/seller/register`, `/seller/login` |
| Sees | Shop, cart, orders, wallet | Seller pages only: products, counter, earnings, wallet |
| Approval | SMS code only | SMS code, then an admin approves the application |
| Wallet | Top up, pay, instalments | Receives earnings and withdraws |

The same phone number (and email) may be used once for each. A seller account cannot buy.
Individuals and registered businesses can both sell: everyone gives an ID and a bank
account, and businesses add their CAC number and certificate. Which side of the site a
path belongs to is decided in one place, `Access_detour()` in `Core/Access.php`.

## Product photos

Shop pictures are turned upright, shrunk if oversized, saved as WebP and stripped of
camera details (`Core/Image.php`, needs GD with WebP). Product photos under 600 pixels
are refused, because a small photo cannot be made sharp. Phone photos are often several
megabytes, so raise PHP's limits to match the 8MB the app accepts:
`upload_max_filesize=8M` and `post_max_size=40M` in `php.ini`.

## Test accounts

`install.php` prints these at the end of every run, and creates them all in the same
signed-out state you get on a fresh clone.

| Account | Password | Role | Use it to |
|---|---|---|---|
| `admin@example.com` | `admin12345` | Administrator | Everything in the back office at `/admin` |
| `merchant@example.com` | `merchant12345` | Seller account, approved | List products and upload images at `/merchant` |
| `pending@example.com` | `pending12345` | Seller account, awaiting approval | See what a seller blocked on review gets |
| `ada@example.com` | `ada12345` | Customer | A shopper who has reviewed and has bought, so her reviews carry the verified marker |
| `tunde@example.com` | `tunde12345` | Customer | A shopper who has reviewed without buying |

Override the first two with `ADMIN_EMAIL`, `ADMIN_PASSWORD`, `MERCHANT_EMAIL` and
`MERCHANT_PASSWORD` if you would rather not ship well-known credentials:

```bash
ADMIN_EMAIL=me@example.com ADMIN_PASSWORD='something better' php install.php
```

Any account you register yourself through `/register` starts as a **Customer**, which
carries no back-office access at all. That is the account to use when checking that a
route is actually protected. Every account `install.php` creates arrives with its email
address already verified, since nobody is watching those inboxes and every walkthrough
starts at a wallet that has to be spendable; an account you register yourself has to
read its code off `/verify` like anyone else.

### The test admin

`admin@example.com` holds the Administrator role, which is granted every permission
that exists, including any a newly installed module declares. Signed in, it can:

- review the seeded KYC application at `/admin/merchants?status=pending`
- approve, reject, blacklist and reinstate merchants
- hide or publish any product at `/admin/products`
- flag images as inappropriate, or clear a flag, at `/admin/images`
- change what each role may do at `/admin/roles`, and reassign roles at `/admin/users`
- configure every module at `/admin/settings`, one tab per group
- list and edit the platform's own products at `/admin/catalogue`
- manage the home page slides at `/admin/banners`
- create accounts, set roles and change passwords at `/admin/users`

Every decision it makes is written to `moderation_logs` and shown on the merchant's
history and the back-office overview.

### The test merchants

Two merchants are seeded so both sides of the KYC gate can be tried immediately.

**`merchant@example.com` — Bola Electronics, already approved.** Its dashboard shows
"Approved seller" and one live product, *Solar Lantern*, which appears on the public
storefront credited to the business. Its name in the dashboard table opens the edit
form. This is the account for testing uploads, the six-image cap, editing a listing, and
what a blacklist does to a real listing.

**`pending@example.com` — Rita Fabrics, still pending.** Its dashboard says the
application is with a reviewer, and `/merchant/products/new` refuses with "Your KYC
application is still being reviewed". Approve it as the admin and the same account can
list products straight away, which is the whole point of the gate.

Neither merchant can open `/admin`; both get a 403. The approved merchant's seeded
application has no KYC files attached, since documents only exist for applications
submitted through the application form. To see the document review screen with real files,
create an account at `/seller/register` and apply with an image or PDF.

## What each role may do

Permissions live in the database and are granted through roles. Modules declare the
permissions they own via `PermissionFilter`, and `install.php` syncs those declarations,
so this list grows with the modules installed rather than with a hardcoded table.

| Role | Permissions |
|---|---|
| Administrator | all permissions |
| Compliance officer | `backoffice.access`, `merchants.view`, `merchants.approve`, `merchants.reject`, `merchants.blacklist`, `bnpl.view`, `bnpl.collect`, `settlement.view`, `settlement.release`, `orders.view`, `orders.assign`, `orders.manage`, `cron.view`, `cron.run` |
| Content moderator | `backoffice.access`, `merchants.view`, `products.moderate`, `images.moderate`, `reviews.moderate`, `bnpl.view`, `settlement.view`, `orders.view`, `cron.view` |
| Agent | `backoffice.access`, `orders.view`, `orders.manage` |
| Dispatcher | `backoffice.access`, `orders.view`, `orders.manage` |
| Merchant | `products.create`, `products.manage_own`, `images.manage_own`, `store.sell` |
| Customer | none |

Demo order staff after install: `agent@example.com` / `agent12345` and
`dispatcher@example.com` / `dispatcher12345`. Assign either from `/admin/orders`.
On an existing database, run `php upgrade.php` (creates roles + permissions) then
create users at `/admin/users` with the Agent or Dispatcher role.

The back-office sidebar hides what the signed-in role cannot reach: an administrator
sees every section, a compliance officer sees two. Enforcement is server side on every
route regardless, so hiding a link is presentation only.

To try a narrower role, sign in as the admin, open `/admin/users`, and give a
registered account the Compliance officer or Content moderator role.

## Settings

`/admin/settings` is assembled from what the installed modules declare, not from a
fixed form. A module contributes a group and its fields through `SettingFilter`, so a
module that ships with new options gets a tab on the page without the settings page
being edited:

| Group | Declared by | Settings |
|---|---|---|
| Platform | `SettingsModule` | `app.name` |
| Email | `MailModule` | `email.driver` (native or Mailtrap), `email.from_name`, `email.from_address` |
| Mailtrap | `MailModule` | `mailtrap.api_token`, `mailtrap.inbox_id`, `mailtrap.api_url` |
| Email verification | `AccountModule` | `verification.code_length`, `verification.expires_minutes`, `verification.resend_seconds`, `verification.max_attempts` |
| Paystack | `WalletModule` | `paystack.public_key`, `paystack.secret_key`, `paystack.simulate` |
| Wallet | `WalletModule` | `wallet.minimum_topup`, `wallet.maximum_topup`, `wallet.minimum_redeem`, `wallet.maximum_redeem` |
| Charges | `CheckoutModule` | `checkout.tax_percent`, `checkout.service_percent`, `checkout.shipping_flat` |
| Buy now pay later | `BnplModule` | `bnpl.enabled`, `bnpl.intervals`, `bnpl.interval_choices`, `bnpl.interval_days`, `bnpl.minimum_total`, `bnpl.max_attempts` |
| Walk-in counter | `StoreModule` | `store.max_sale` |
| Merchant settlements | `SettlementModule` | `settlement.hold_days` |
| Shop | `ShopModule` | `shop.per_page`, `shop.header_categories`, `shop.related_count` |
| Home page | `HomeModule` | `home.featured_count` |
| Uploads | `MediaModule` | `uploads.max_size`, `uploads.max_product_images` |
| Scheduled jobs | `CronModule` | `cron.token` |

Saved values live in the `settings` table and are laid over `config.php` by
`load_config()`, which is why they take effect everywhere at once rather than only on
the pages that happen to read them. `config.php` remains the fallback, so deleting a
module leaves the app running on its file defaults, and blanking a secret in the form
falls back to the file or the environment instead of wiping it.

Two things stay in the file on purpose: database credentials, which cannot be read from
the database they configure, and anything needed before Core loads.

### One tab per group

Thirteen groups stacked on one page meant scrolling past twelve of them to reach the one
being changed, and it gets worse with every module added. Each group is now a tab, and
which tab is open is part of the address: `/admin/settings?tab=uploads` opens Uploads,
so a tab can be linked to, bookmarked, and returned to. Saving comes back to the tab it
was saved from, which is where the message about what was saved belongs.

The server decides which panel is shown, so the page works with JavaScript off — every
tab is an ordinary link back to the page. With JavaScript on, the panels are all already
in the page and a click only changes which one is visible, so switching is instant and
the address is corrected behind it. An unknown tab name falls back to the first rather
than showing nothing.

Each tab keeps its own form and its own *Save* button. That is not cosmetic: saving is
scoped to one group by the hidden `group` field, and an unticked checkbox is simply
absent from a post, so one form covering every tab would read every other tab's
switches as switched off.

### Email

Renaming the platform, changing the sender, or switching driver takes effect on the next
message. **Native** hands off to PHP's `mail()`; **Mailtrap** posts each message to
Mailtrap's send API as JSON, authenticated by an `Api-Token` header. *Send test email* on
the settings page reports the actual failure, so a wrong token reads as Mailtrap's own
`Incorrect API token` rather than silence.

The default `api_url` is the sandbox endpoint, which holds mail in a test inbox instead of
delivering it — right for development, and replaced with the live send URL to mail real
people. `inbox_id` is what that URL is rebuilt from if it is ever blanked. The token is a
password field, so it is never rendered back into the form, and leaving it blank keeps
whatever is already stored; a blank stored token falls back to `MAILTRAP_API_TOKEN` in the
environment.

Mail is sent by `MailModule` listening to hooks Core already fires — registration, a one
time code being issued, paid order, KYC applied, approved, rejected, blacklisted, and
password changed. Nothing in Core knows mail exists, so deleting `Modules/MailModule.php` (and its `MailModule_*` listeners)
stops the mail and changes nothing else.

## Filtering the shop

`/products` narrows the catalogue on five things at once: the keyword search in the
header, a category, a price range, a merchant, and the order the results come back in.
They compose, so *phones under 200,000, cheapest first* is one request, and the page
links carry whatever is applied, so paging never quietly drops a filter.

| Field | Query string | What it does |
|---|---|---|
| Search | `q` | Matches the product name or its description |
| Category | `category` | An id from the filter form, or a slug from a header link |
| Price range | `min_price`, `max_price` | Either end may be left empty for "no limit". A range typed back to front is turned around rather than refused, and a blank or non-numeric box means no limit rather than zero |
| Merchant | `merchant` | Matches the business name, so it finds one seller's shelf. Products the platform sells itself have no merchant and are not part of that answer |
| Sort | `sort` | `latest`, `price_asc`, `price_desc`, `name_asc` (A to Z), `name_desc` (Z to A) |

The merchant box offers the sellers that actually have something published, so a name
picked from the list cannot come back empty, and the price boxes are labelled with the
cheapest and dearest thing on the shelf. Every sort ends on the product id, so two
products sharing a name or a price cannot swap places between one page and the next.

The criteria travel as a `ProductCatalogueFilter`, which is what a module reaches for to
change the shop listing: `setPriceRange()`, `setMerchant()`, `setCategory()` and `setSort()`
reshape what the shopper asked for, and `addWhere()` / `addLeftJoin()` add clauses of their
own. Lookups and the back office use `ProductLookupFilter` and `ProductAdminFilter` — the
same build pattern, separate listener lists, no purpose flag. `Product_*` functions seed the
products row and calls `build()`, so a module never writes a query against the catalogue.

The `/products` sidebar (categories, merchants, price bounds, sort labels) is a
`ProductsViewFilter`. `ShopModule` still runs `paginate()` for the result grid; providers
fill the form chrome via naming-convention listeners, the same way `OrderPanelFilter` extends an order page.

`/checkout` uses the same idea with `CheckoutViewFilter`: Core fills the summary,
payment methods and account; `CheckoutModule` only applies the filter, guards an empty
cart, then returns `$view` fields for `pages/checkout.page.php`.

`/order` follows the same pattern with `OrderViewFilter`: Core annotates the order for
display (payment and fulfilment labels, line-item subtotals), applies `OrderPanelFilter`
for side panels, and `CheckoutModule_show` only checks access then returns the view for
`pages/order.page.php`.

## Wallet codes and their QR

Every wallet answers to a code — `XAUN-ZNHA-B3N4` — held in `users.wallet_code` and shown
with its QR code on `/wallet`. It names the wallet without carrying a balance, an email,
or anything that could be signed in with, so it is safe on a screen or a printout.

Codes are issued when the account is registered, backfilled for every existing wallet by
`install.php`, and issued on first ask by `Wallet_code()` for anything that slips
past both — an account written straight into the database still ends up with one. The
alphabet leaves out the characters that get misread off a screen, and uniqueness is an
index on the column rather than a hope.

The QR itself is drawn by `Core/QrCode`, an encoder written for this project: byte mode,
versions 1 to 10, all four error correction levels. A QR code is the sort of thing you
would normally install a package for, but this project has no package manager and no
build step, and the alternative — posting the payload to somebody else's chart server —
is worse than the 500 lines. The wallet page inlines it as SVG so the card still draws
where there is no image support, and `/wallet/qr` serves the same code as a PNG for
anything that would rather be handed an image.

What a scan actually says is a `WalletQrFilter`, not a decision baked into the wallet. It
carries `wallet:<code>` by default, and a module can rewrite the payload, the error
correction level or the size — which is how this grows into a payment link or a till
scan later without the wallet or the page changing. `WalletCodeIssuedHook` fires the
first time a wallet is given its code.

## Wallet withdrawals

Customers and merchants redeem the same way: save a bank account at `/wallet/bank`, then
withdraw at `/wallet/redeem`. Core owns the rules — email must be verified, the amount
must fit `wallet.minimum_redeem` / `wallet.maximum_redeem` and the balance, the wallet is
debited before Paystack is asked to pay out, and a refused transfer puts the money back.
`WalletRedeemedHook` announces a successful payout; `MailModule` emails the owner and
`NotificationModule` logs it. With `paystack.simulate` on (or no secret key), the bank
list and the transfer are local stand-ins so the flow can be practised without a live
Paystack balance.

## The walk-in counter

A merchant with an approved application gets `/merchant/store`: their own till. Somebody
walks into the shop, the seller rings up what they are carrying from their own shelf, and
the customer pays by presenting the QR code from `/wallet`. The seller scans it into one
field — the bare code and the whole `wallet:` payload are both understood, upper case or
lower. The customer is then texted a code naming the shop and the amount, and the wallet is
charged only when the seller enters it. The code works for that basket at that till alone;
changing the basket means asking again.

What comes out the other end is an ordinary order. `Core/Store` hands the basket to
`Order_place()` with `channel` set to `store` and `merchant_id` set to whoever served it,
so the sale decrements the same stock, appears in the customer's history at `/account`,
and reaches the same `OrderPaidHook` that emails a receipt for anything bought online.
There is no second kind of sale to keep in step. Where a delivery address would go, the
order records where the goods actually changed hands: the merchant's own counter.

Everything that can be refused is refused before a row is written — an unknown code, a
customer who has not verified their phone number, a seller account, a wallet that is short, stock that has moved,
a product belonging to someone else's shelf, a total over the ceiling — and the writing
that follows happens in one transaction, so a failure part-way leaves the balance, the
stock and the order book exactly as they were. Paying empties the basket, which is also
what stops a leant-on button from charging a wallet twice.

The wallet code only says who is paying; the texted code is their agreement.
**Largest counter sale** also caps a single payment, the customer is
emailed the moment the order is paid, and the sale is in their own order history rather
than only in the merchant's. `StoreSaleCompletedHook` announces it for anything else that
wants to know.

The receipt at `/merchant/store/receipt?reference=` is rendered without the site layout —
shop name, items, total, the wallet that paid, the reference — with a print button and a
print stylesheet that drops everything that is not the receipt. It is reachable only by
the merchant who made that sale.

### Scanning with the phone in your hand

A till does not have to be a laptop with a barcode gun. **Scan the customer's QR with the
camera** on the counter page opens the device camera in the page, reads the wallet QR, and
asks for the customer's approval: the decoded value is typed into the same field a handheld scanner would
fill and the same form is submitted, so the server sees one kind of counter sale and every
refusal above still applies. Nothing about the charge is client-side.

Decoding is the browser's job. Where `BarcodeDetector` exists — Chrome and Android, most
usefully the phone actually standing at the counter — nothing is downloaded. Where it does
not, jsQR is fetched at the moment the button is pressed rather than on every page load.
Neither is required to take money: the code can always be typed, so a browser with no
decoder, a refused camera permission, a camera already in use, or a page served over plain
http from another machine each say so plainly and leave the typed field working. Closing
the viewfinder, or a successful scan, stops the camera track rather than leaving the phone
recording.

A QR that is not a wallet code is ignored and the camera keeps looking, so pointing the
till at a product barcode does not fire off a payment attempt.

## Merchant settlements

After goods change hands, the merchant's line-item share is held and then paid into their
wallet. **Counter sales** schedule a settlement as soon as the order is paid (the goods
were already handed over). **Online orders** wait until the merchant marks delivery on
`/merchant/settlements`.

The due time is **delivery + hold_days**. One day is twenty-four hours; the default hold
is `1`, and it is configurable under Settings → Merchant settlements (`settlement.hold_days`).
The platform's **commission** is set in the same place (`settlement.commission_percent`,
default `0`). Each settlement records the sale amount, the rate, the commission and what the
seller is paid; changing the rate does not alter settlements already scheduled.
The `settlement.release` cron job (or **Release what is due now** in `/admin/settlements`)
credits the merchant wallet when `due_at` has passed.

## Paying in instalments

Checkout offers three ways to pay, and every one of them is contributed by a module
through `PaymentMethodFilter` rather than listed in Core: **card or transfer** from
`CheckoutModule`, **wallet balance** from `WalletModule`, and **instalments** from
`BnplModule`. The filter carries the order total, so an option can decide for itself
whether it applies to this basket.

**The customer chooses how many payments**, from the list in **choices offered** —
`2,3,4,6` out of the box. Each one is priced before it is shown, so the choice at the
checkout reads *"3 payments · ₦6,131.68 today, then 2 of ₦6,131.66"* rather than a bare
number. **Number of intervals** is the ceiling over all of it: anything in the list above
that limit is dropped, so lowering it to 3 leaves only 2 and 3 on offer, and a list with
nothing left under the limit falls back to the limit itself rather than removing the
option. Whatever comes back from the form is checked against the same list before an
order is written, because a number off a form is not an offer.

**Days between payments** decides how far apart the expected dates fall. `Core/Bnpl`
works the split out in whole minor units so the parts always add back up to the total,
giving any odd remainder to the payment made today, and then offers the finished plan to
modules through `BnplScheduleFilter` before a row is written — which is where a module
would put a larger deposit or move a due date off a weekend.

The choice reaches the payment the same way any other would: `BnplModule` declares the
field on its method through `PaymentMethodFilter->addField()`, and `CheckoutModule`
collects exactly the fields the chosen method declared and hands them on. The checkout
never learns what an interval is, and another payment method could ask its own question
the same way.

The first payment is taken at the checkout, and it is what releases the order: until it
clears, the plan sits at `pending` and the order stays unpaid, so an abandoned payment
page never ships anything. After that the plan is `active` and the rest of it belongs to
the job.

**How a payment is taken.** Wallet first, because that money is already the customer's
to spend here. When the balance falls short, the card they approved earlier is charged
directly through Paystack's `charge_authorization`, with nobody at the browser. Only the
gateway's token is kept, in `payment_authorizations`, and it is picked up from any
payment the customer approves — a wallet top-up, a card checkout, or the first
instalment itself. A customer with neither is asked for a card the first time, and the
card they use is then on file for the rest of the plan.

**When a payment fails.** The attempt is recorded against the instalment with the reason
the gateway gave, and the job tries again on its next pass. After **attempts before
default** tries the instalment is marked failed and the plan `defaulted`, which takes it
out of the collection run entirely. Paying it off at `/bnpl` puts the plan back to
`active` and the job resumes. Each attempt goes to Paystack under its own reference,
because a gateway refuses one it has already seen and a retry would otherwise be
rejected before it ever reached the card.

Customers see their plans at `/bnpl` and can pay any instalment early; the plan also
appears beside the order that opened it, contributed through `OrderPanelFilter` so the
order page itself never learns instalments exist. The back office watches them at
`/admin/bnpl`.

## Scheduled jobs

`cron.php` is the entry point for work that happens on a clock. It runs nothing of its
own: modules register jobs through `CronFilter` (each job names a **function**), and `Cron_run` decides which are due,
runs them, and writes the outcome to `cron_runs`.

```bash
php cron.php                          # everything that is due
php cron.php --list                   # the jobs and when each last ran
php cron.php --job=bnpl.installments  # one job now, due or not
```

Because "due" is measured from the last run that finished cleanly, calling it every
minute costs nothing, and a job that has only ever failed stays due and is retried.
`/admin/cron` shows the schedule and the recent runs, with a *Run now* button for anyone
holding `cron.run`.

Hosts that cannot run a real cron can set **run by URL token** at `/admin/settings` and
have the host call `/cron/run?token=...` on a timer instead. With the token blank the URL
answers 404, which is also what a wrong token gets, so it cannot be found by guessing.

## The platform's own products

`/admin/catalogue` lists products the platform sells itself. They are ordinary rows in
`products` with `merchant_id` left null, and they carry the same six-image cap and the
same moderation as a merchant's. The storefront credits them to the platform's own name
rather than a business, the back office lists them under *Platform*, and no blacklist
can pull them, because there is no merchant to blacklist. They can still be hidden at
`/admin/products` and their images flagged at `/admin/images`, so the platform is not
exempt from its own moderation.

## Correcting a listing

A product used to be final once listed: a typo in a description or a price that moved
could only be fixed in the database. Both sides can now edit one — a merchant their own
at `/merchant/products/edit?id=`, the back office the platform's at
`/admin/catalogue/edit?id=` — and both go through the same `Product_update()`, so an
edit cannot save something a new listing would have refused. Name, description,
category, price, previous price and stock are what an edit covers.

Who may edit what is decided on the server, on the form and again on the save. A
merchant reaching another merchant's product, or the platform's, gets a 404 rather than
a refusal, because a refusal would confirm the product exists. The back office route
only ever loads a row with no merchant, so it cannot be turned on somebody's listing by
editing the id. Editing needs `products.manage_own`, which the merchant role has held
since the beginning but nothing checked until now; `products.create` is still what
listing something new needs, so a seller can be left able to correct what they have
without being able to add more.

Three things an edit deliberately leaves alone. **Moderation**: a product a moderator
hid stays hidden however many times its owner rewrites it, because status is not a
column the edit writes — putting it back on sale is still a moderator's decision at
`/admin/products`. **Ownership and the listing date**, for the same reason. **The web
address**, unless the name changes: editing a price should not break every link anybody
saved. When the name does change the slug follows it and stays unique, and renaming a
product back to what it was finds its old address free rather than collecting a `-2`.

Every edit is written to `moderation_logs` with the fields that actually moved, and
Core fires `ProductUpdatedHook` carrying the same list, so a module can react to a price
change without caring about a fixed typo.

## Putting something on sale

A product remembers what it used to cost. Fill in **Previous price** on any of the four
product forms — the merchant's new and edit forms, the platform catalogue's new and edit
forms — and the shop does the arithmetic: the old figure appears struck through beside
the price, with the percentage off in a badge. Leave the field empty and the product is
simply not on sale, and nothing on the page implies it ever was.

The one thing the field cannot do is claim a saving nobody is making. A previous price
at or below the current price is refused with the row left exactly as it was, as is a
negative one, on the way in and on every edit afterwards — the check lives in
`Product_clean()`, which both listing and editing pass through, so neither route can be
the loose one. Taking a product off sale is emptying the field, and clearing it is
written to `moderation_logs` alongside every other change.

The discount itself is worked out in one place, `Product_saving()`, which returns
whether the product is on sale, what it used to cost, the amount saved and the whole
percentage a shopper reads. Pages reach it through the `product_saving()` helper and
render it through the `price_tag` partial, which is why the product page, the shop grid
and the home page cannot disagree about what a discount is. Nothing about the saving
reaches an order: `order_items` copies the price actually paid, the way it always has.

## Customer reviews

Shoppers rate a product out of five and say why, on the product page itself. The average
and the number of reviews sit under the product name and on every card in the shop grid,
so a listing can be compared without opening it, and a product nobody has reviewed says
so plainly rather than showing an empty five stars.

**One review per customer per product**, enforced by the schema and not just the form.
Writing a second one changes the first: the form comes back filled in with what they
said last time, the button reads *Save changes*, and the page marks the review as edited.
They can delete their own from the same panel. A guest gets sent to sign in and back to
the product afterwards, and posting straight at `/product/reviews` without an account
writes nothing. A merchant cannot review a product they are the seller of.

**Verified purchase** is not a field anybody sets. It is answered from the reviewer's
paid orders every time the page is drawn, by asking whether an `order_items` row for
this product sits under a paid order of theirs. A copy stored on the review could only
go stale, and nothing typed into the form can forge it.

**Moderation** is at `/admin/reviews`, gated by `reviews.moderate`, which the Content
moderator role holds. Hiding a review takes it off the storefront and out of the average
in the same moment, while the back office keeps seeing it and can restore it. The one
person who still sees a hidden review on the storefront is its author, marked as hidden,
because otherwise they would write it again wondering where it went. Every hide and
restore is written to `moderation_logs` under the `review` subject, next to product and
image decisions.

Core fires `ReviewPostedHook`, `ReviewDeletedHook` and `ReviewModeratedHook`, so a module
can react to a one-star review or a moderator's decision without `Review_*` knowing it
exists. Review text is escaped wherever it is rendered, on the storefront and in the back
office both.

## Categories and their pictures

Categories used to arrive with the seed and stay that way — nothing in the app could add
one. `/admin/categories`, behind `categories.manage`, adds them, renames them, and gives
each one a picture. Renaming rewrites the slug and keeps it unique, so two categories can
never answer to the same address, and a category is only deleted when nothing is filed
under it: `products.category_id` has no null to fall back on, so deleting a busy category
would leave its products pointing at nothing. The page says how many products stand in
the way.

One picture per category is the whole rule, and it is a column on the row rather than a
table, so a second upload has nowhere to go but over the first — and the file it replaced
is deleted from disk in the same breath rather than left behind. Removing a picture leaves
the category itself alone. Uploads go through the same `Core/Upload` as product photos and
KYC files: sniffed type rather than the name the browser claimed, the same size ceiling,
a random filename, and storage under `storage/uploads/categories/` outside the document
root. They reach the page through `/media/category-image?id=`, like every other stored
file here.

Shoppers are the point of it. The home page's *Shop by category* cards lead with the
picture, and the shop sidebar opens with a grid of them that filters the listing, marking
the one being browsed. Categories without a picture are simply left out of that grid
rather than showing a hole. `install.php` generates one per seeded category so a fresh
install looks like the shop it is describing.

`Core/Category` owns all of this and fires `CategorySavedHook` and `CategoryDeletedHook`;
`Core/Product` still owns reading categories for the storefront, where the visibility
rules that decide what counts as a product live.

## Verifying an email address

Registering sends a six digit code to the address given and lands the new customer on
`/verify`. Until they enter it, the account exists and can browse and fill a cart, but
`users.email_verified_at` is null and that is read wherever money or selling begins: a
wallet cannot be topped up, and `/sell` will not take a KYC application. Verification
that nothing depends on is decoration, so it depends on something.

The rules that make a six digit number safe enough to email live in `Core/Verification`
and are all settings under **Email verification**: how long a code lasts, how many
guesses it survives, how long before another can be asked for, and how many digits it
carries. Only the hash is stored, so reading `verification_codes` hands over nothing.
Issuing a code retires whatever was outstanding, a code is spent the moment it is
accepted, and running out of guesses throws it away rather than leaving it to be worked
through one request at a time.

Core never sends the email. `Core/Verification` fires `VerificationCodeIssuedHook` with
the code on it, `MailModule` writes the message, and `NotificationModule` logs that a
code went out without logging the code. Delete `MailModule` and the codes are still
issued; nobody is told them, which is the correct failure.

## Forgotten passwords

`/forgot` takes an email address and answers *"if that address has an account, a reset
code is on its way to it"* whether or not it does, so it cannot be used to find out who
banks here. `/reset` takes the code and the new password together, under the same expiry,
single use and guess limit as any other code, and the password goes through
`User_setPassword()` — the same six character floor as everywhere else, and the same
`PasswordChangedHook`, so the account still gets told its password changed.

Reading a code off an inbox proves the inbox, so a reset also verifies an address that
had not been verified yet.

## Accounts, passwords and the one-admin rule

`/admin/users` creates accounts with a role already attached, and can set any account's
password without knowing the old one.

Only one Administrator may exist. A second attempt is refused unless the form's
emergency override is ticked and a reason given, which is written to `moderation_logs`
alongside the admin who did it. The rule lives in `Core/Access`, so it holds whichever
route reaches for it.

## Home page slides

`/` shows the slides from `/admin/banners`. Each has a title, a subtitle, an image, and
an optional link; slides can be reordered, hidden, or deleted, and hiding one leaves it
in place and off the home page. Slide images go through the same validated upload path
as everything else and are served from `/media/banner-slide`, which returns 404 for a
hidden slide unless you hold `banners.manage`.

## Walkthroughs

**Onboarding a merchant.** Register an account, apply at `/sell` with business details
and an ID document, then review it as the admin at `/admin/merchants`. Approving grants
the Merchant role, and the applicant can list products from that moment.

**The six-image cap.** As `merchant@example.com`, open *Solar Lantern* from `/merchant`
and add images. The upload form disappears at six, and a seventh sent directly is still
refused: the cap is enforced in `Core/ProductImage`, not in the form.

**Flagging an image.** As the admin, flag any image at `/admin/images`. It stops
appearing on the product page and its direct `/media/product-image?id=` link starts
returning 404, while the other images on that product keep working. The seller sees the
reason on their own image page.

**Correcting a listing.** As `merchant@example.com`, click *Solar Lantern* on
`/merchant`, change its price and save: the shop shows the new price and the address is
unchanged. Now change the name too, and the address follows it while the old one stops
resolving. Ask for another seller's product by putting their id in the URL and the page
is a 404. As the admin, hide that same product at `/admin/products`, edit it again as
the seller, and it stays hidden — editing is not a way back onto the shelf.

**Putting something on sale.** As `merchant@example.com`, open *Solar Lantern* from
`/merchant` and set a previous price above what it sells for: the shop shows the old
figure struck through and the percentage off, on the product page and on the card in the
grid. Set one below the selling price instead and it is refused with the product
unchanged. Empty the field and the product goes quietly back to full price.

**Reviewing something.** Sign in as `ada@example.com`, open the *Aurora X1 Phone* and
write a review. It appears with her name and a *Verified purchase* marker, because she
has a paid order carrying that phone; `tunde@example.com` reviews the same product and
gets no marker. Write a second review as Ada and it replaces her first rather than
adding one. As the admin, hide it at `/admin/reviews`: it leaves the page and the
average recalculates on the spot, while Ada still sees her own marked as hidden.

**Changing a charge.** Open the *Charges* tab at `/admin/settings`, set the tax to `0`
and the shipping to `2500`, then open a cart and look at the totals: the tax line is gone and
shipping has moved. `CheckoutModule` contributes all three charges through
`OrderTotalFilter`, so the order that gets written carries the same numbers the cart
showed.

**A module bringing its own tab.** Drop a module into `Modules/` that declares a group
through `SettingFilter` and reload `/admin/settings`: it has a tab, and nothing about
the settings page was edited to give it one. Move the file out again and the tab goes
with it. Save one tab and check another's checkboxes afterwards — they are untouched,
because each tab posts only its own group.

**Renaming the platform.** Change the platform name and the header brand, the browser
title, the home page greeting and the subject lines on outgoing mail all follow,
because `load_config('app')` is now reading the setting rather than the file. Who the
mail comes *from* is separate, under Email.

**Adding a slide.** Add a slide at `/admin/banners` with an image and a link, and it
appears on `/` in the position you gave it. Hide it and it leaves the home page while
staying in the list, and its image URL starts returning 404 to anyone signed out.

**Narrowing the shop.** Open `/products` and ask for 20,000 to 100,000: eleven products
become three. Add *Bola Electronics* in the merchant box and it becomes none, because
that seller's only listing is cheaper than the floor. Clear the price and the lantern
comes back on its own. Switch the sort between A to Z and Z to A and page two mirrors
page one, filters intact in the page links.

**Finishing a registration.** Register at `/register` and you land on `/verify` rather
than the account page, with the code in the log the mailer wrote. Type it wrong and the
page counts down the tries left; ask for another straight away and it tells you how many
seconds to wait; try to top up the wallet before verifying and the wallet says no. Type
the right one and the account page opens with the banner gone.

**Forgetting a password.** Ask for a code at `/forgot` for an address that does not
exist, and then for one that does: the two answers are identical. Set a new password at
`/reset`, and the old one stops working while the new one signs you in.

**A sale at the counter.** As `merchant@example.com`, open `/merchant/store`, add three
Solar Lanterns, and paste the wallet code from a customer's `/wallet` page into the field.
The receipt opens, the customer's balance is ₦46,500 lighter, the shelf is three lanterns
shorter, and the sale is sitting in that customer's order history. Try it against a
wallet that is short and the refusal names both figures while nothing moves.

**Taking that sale with a camera.** Open `/merchant/store` on a phone over https or on
the machine running the server, ring something up, and press *Scan the customer's QR with
the camera*. Point it at a `/wallet` page and the code appears in the field and the
payment goes through on its own; the receipt is the same receipt. Point it at any other QR
and it keeps looking. Open the same page over plain http from another machine and the
viewfinder says why it cannot start, with the typed field still there.

**Crowding the header.** Add a dozen categories at `/admin/categories` and watch the
header not change shape: three of them are named, the rest are under *Categories*, and
the search box and account links stay where they were. Set **Categories named in the
header** to `0` and even those three fold in; set it to `6` and six come back out on a
wide screen. Narrow the window and the named ones give way first, while the menu keeps
every one of them.

**Illustrating a category.** At `/admin/categories`, upload a picture for *Phones*: it
shows on the card on `/` and in the sidebar grid on `/products`. Upload a second one and
the first disappears from `storage/uploads/categories/` rather than piling up. Remove the
picture and the category stays, with `/media/category-image?id=` returning 404. Try to
delete *Phones* while products are filed under it and the page names how many.

**Scanning a wallet.** Sign in and open `/wallet`. The card carries a code and its QR;
`/wallet/qr` hands out the same thing as a PNG, and a phone reads either as
`wallet:` followed by the code on the card. Blank that account's `wallet_code` in the
database and load the page again — a new code is issued rather than an empty card being
drawn.

**Buying on instalments.** Sign in, put something over `bnpl.minimum_total` in the cart,
and pick the instalment option at the checkout, choosing how many payments you want from
the priced list. With `paystack.simulate` on, the first payment goes through and leaves a
card on file; `/bnpl` then shows one payment made and the rest with the dates they are
expected. Bring one of those dates forward in the database and run
`php cron.php --job=bnpl.installments`: a funded wallet is debited and an empty one falls
through to the saved card, and the channel that paid is recorded against the instalment.

**Capping the plan length.** Set *number of intervals* to `3` at `/admin/settings` and
the checkout drops to two offers, 2 and 3, without the choices list being touched. Put it
back to `6` and the longer plans return.

**Blacklisting a merchant.** Blacklist Bola Electronics from its back-office page. Its
products leave the storefront listing, search and detail pages, cannot be added to a
cart, and cannot be checked out, while the back office still shows them marked "seller
not approved". Nothing is deleted, so reinstating puts everything back.

## The look

The interface follows the theme in `ecommerce_site_theme/`: a white sticky header with
the platform name, category links, a search box and a cart icon; a hero slider on the
home page; product cards with a large image; and a dark footer. The back office keeps
its own shell, a dark bar over a white sidebar.

Tailwind and Font Awesome are loaded from a CDN in `templates/styles.tpl.php`, which is
how the theme itself loads them, so there is no build step and no static asset route to
maintain. The trade-off is that the pages need internet access to look right; swapping
in a locally compiled stylesheet only means editing that one file. Widgets that repeat
everywhere (`card`, `input`, `btn`, `pill`, `table`) are written once in the small style
block there, because without a build step there is no `@apply`.

Storefront HTML lives in `pages/*.page.php` and is wrapped with `fe_start` / `fe_stop`
(`templates/default.tpl.php`). Back-office pages use `admin_start` / `admin_stop`
(`templates/admin.tpl.php`). Flash messages are part of the page `$data` (`take_flash()`)
and must be passed into `*_start($data)` so the layout can show them.

The header is not hard-coded. Modules contribute their own links through
`NavigationFilter`, and each says which slot it belongs in: `main` sits beside the
brand, `account` sits on the right, and `cart` is the icon at the end, where a module
may also pass a Font Awesome name and a badge. `ShopModule` is what puts the search box
and the category links there, via `addSearch()`, so the layout never has to know which
module owns the product listing. Remove that module and the header simply loses them.

### Keeping the header the same width

A header row is only as wide as the page, and a shop that keeps adding categories will
run out of it — the theme's row starts clipping somewhere around the fifth one, and a
signed-in shopper is carrying wallet, instalments and back office links on the other side
of the search box as well. Two things keep it in hand, and neither depends on how big the
catalogue gets.

Categories live in a **menu**: `addMenu()` on the filter takes a label and the links to
fold under it, and the header draws it as a `<details>`, which opens and closes with no
script at all. One label is one label whether it holds four categories or four hundred,
and the panel scrolls past about ten. Beside it sit **shortcuts** to the busiest few —
ordinary links flagged `['shortcut' => true]`, meaning *droppable*: a narrow window hides
them rather than squeezing the row, and nothing is lost when it does, because everything
they point at is in the menu anyway. **Categories named in the header** sets how many
there are, and `0` puts the lot behind the menu.

The account side folds the same way: past three links they go under one heading rather
than fighting the search box for room, sign-out included, still as a POST. The footer
spells out every category regardless, because down there the room exists.

`addToMenu()` lets a module drop an item into a menu another module opened, so a header
menu is an extension point rather than one module's private list.

`install.php` generates a placeholder image per seeded product, since the theme leads
with a large picture on every card and an image-less catalogue reads as broken.

## Layout

| Path | Role |
|---|---|
| `Core/` | Capability **functions** (`User_login`, `Order_place`, …) that own the rules and announce what they did |
| `Events/Hooks/` | "This happened" payload **classes**, fired with `do_action()` |
| `Events/Filters/` | "Contribute to this" **classes**, applied with `apply_filter()` |
| `ValueObjects/` | Small typed **classes** (`Email`, `Password`, …) |
| `Modules/` | Page-controller and listener **functions**. Removable without touching Core |
| `pages/` | File-based routes: `/products` → `pages/products.page.php` (code + HTML) |
| `templates/` | Layouts (`default`, `admin`), partials (`stars`, `price_tag`, …), error pages |
| `cron.php` | Entry point for scheduled work (`Cron_run`), run from the system cron |
| `schema.sql` | Authoritative schema. `schema.sqlite.sql` mirrors it for local work |

Listeners auto-register by function name: `{Basename}_{FilterOrHookClass}` — there is
no `add_filter` / `add_action` step. URLs resolve by filesystem path under `pages/`,
not by a module route table. Nested paths mirror folders
(`/admin/orders/view` → `pages/admin/orders/view.page.php`); `/` is
`pages/index.page.php`. GET and POST for the same path share one file and branch on
`get_request_method()`. Details are in [ARCHITECTURE.md](ARCHITECTURE.md).

Uploads are written to `storage/uploads`, outside anything the web server hands out
directly, and are only ever served through `/media/product-image`, `/media/kyc-document`,
`/media/banner-slide` and `/media/category-image`, which re-check permissions and
moderation state per request.

The only JavaScript in the app is a few inline blocks in the pages that need one: the
home page slider, the product gallery, and the counter's QR scanner, which is also the
only thing that reaches for a library, and only when the browser has no QR reader of its
own.

## Pay later eligibility

Anyone can shop. Paying in instalments is for salary earners: the customer applies at
`/bnpl/apply` with their employer, pay day, salary, a three month bank statement and a payslip,
and an admin confirms the salary under **Pay later applications**. The band that salary falls
in (Settings → Pay later eligibility) sets the monthly maximum, the number of payments and the
most that can be owed. New borrowers get half until one plan is repaid, an overdue payment
stops new credit, and the salary has to be shown again after six months. The first payment is
taken at the checkout and the rest on the customer's pay day. The rules live in
`Core/PayLater.php`.
