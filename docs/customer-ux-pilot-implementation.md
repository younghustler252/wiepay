# Wiepay Customer Experience — Pilot UX Implementation Instructions

**Branch:** `ux/customer-experience-pilot`  
**Base:** `main`  
**Audience:** Frontend/product engineer implementing the first customer-facing UX work  
**Scope:** Customer experience only — marketplace discovery, customer navigation, customer dashboard, account settings, and BNPL discovery/application entry points.

This is an implementation brief, not a suggestion list. Follow the requirements below, inspect the existing PHP pages/templates before editing, and preserve working commerce functionality.

---

## 1. Product objective

Turn the existing Wiepay storefront into a polished customer marketplace experience for the agreed pilot.

The customer experience must feel like a trustworthy multi-vendor marketplace with an integrated payments/credit product. It must not feel like a generic wallet dashboard or a business administration panel.

The customer must be able to:
- Discover products across multiple sellers in one marketplace.
- Understand which vendor sells each product and visit that vendor's store.
- Search and browse categories.
- Add products to cart and complete normal checkout.
- Track orders and fulfilment.
- Manage their personal account.
- Learn about BNPL and optionally apply after completing ordinary customer onboarding.

**Important BNPL product rule:** A newly registered customer does not automatically receive BNPL, a credit limit, or BNPL checkout access. The customer first creates an ordinary customer account and completes the normal onboarding/profile steps. Only then should the product invite them to apply for BNPL. Applying is optional. Skipping the invitation must not block browsing, shopping, or ordinary payment methods.

## 2. Existing implementation to inspect and evolve

The repository currently uses PHP page routes, modules and shared templates. Keep the existing architecture and conventions; do not introduce a new frontend framework or rewrite the application as part of this UX task.

Relevant current files/routes:
- `pages/index.page.php` — marketplace home.
- `pages/products.page.php` — product catalogue.
- `pages/product.page.php` — product detail.
- `pages/cart.page.php` and `pages/checkout.page.php` — cart and checkout.
- `pages/account.page.php` — current combined customer dashboard and profile form.
- `pages/account/update.page.php` — current profile update action.
- `pages/bnpl.page.php` — current Pay Later/instalment page.
- `pages/order.page.php` — customer order details/tracking.
- `pages/login.page.php`, `pages/register.page.php`, `pages/verify.page.php` — authentication and verification.
- `modules/AccountModule.php` — customer account workflows/navigation.
- `modules/ShopModule.php` — marketplace navigation/catalogue.
- `modules/BnplModule.php` — current BNPL page data/navigation.
- `templates/default.tpl.php` — customer storefront layout.
- `templates/partials/header.tpl.php` — storefront header.
- `templates/partials/bottom-nav.tpl.php` — current mobile bottom navigation.
- `templates/components/*` — reusable page/card/empty-state components.
- `templates/partials/styles.tpl.php` — shared visual styles.

Before making changes:
1. Read the complete current page, module and template involved.
2. Trace how navigation links, active states, flash messages, authentication and page data are provided.
3. Preserve existing route names and POST/CSRF conventions where possible.
4. Reuse existing components/styles where they are sound; extract shared components only where there is real reuse.
5. Do not remove or break cart, checkout, payment, product, order, email verification, wallet or merchant entry functionality.

## 3. Customer information architecture

### 3.1 Primary mobile navigation

Replace the current five-tab navigation (Home, Shop, Pay later, Cart, Account) with:

1. **Home** — `/`
2. **Explore** — `/products`
3. **Cart** — `/cart`
4. **Orders** — customer order history/dashboard section (prefer a dedicated route such as `/orders` if implemented cleanly; otherwise use the orders section of `/account` with a stable anchor).
5. **Account** — `/account`

Requirements:
- Remove Pay Later from the permanent bottom navigation. BNPL remains accessible in the account/credit area, contextual invitation and eligible checkout.
- Preserve cart count/badge and active state.
- Active states must work for nested routes (product detail, category/filter, checkout, order detail, account settings).
- Do not make the five tabs too crowded on small devices. Use compact, consistent icon/label treatment and test narrow widths.
- The Orders tab must lead to a real customer order list, not a dead route. If a new `/orders` route is created, wire it to the existing authenticated order query and detail route.
- Desktop navigation may use a suitable header/secondary account menu; do not blindly duplicate the mobile bottom nav at desktop widths.
- Keep sign-in/register links for guests and account/sign-out actions for authenticated customers.

### 3.2 Header

The customer header should consistently provide:
- Wiepay logo/marketplace home link.
- Search entry point.
- Cart access with item count.
- Account/sign-in access.
- Notifications entry point only if the notification destination is functional; do not add an inert bell.
- Responsive layout without overflow or duplicated navigation.

Search should be easy to reach on mobile and desktop. Preserve current search query/filter behavior.

## 4. Marketplace home — `pages/index.page.php`

Reorganize the page into a clear shopping hierarchy:

1. Header and search.
2. Promotional hero/banner area (retain existing banner functionality).
3. Category shortcuts.
4. Featured products.
5. Featured sellers/stores.
6. Popular/recommended products (only if based on real data; do not fabricate recommendations).
7. A tasteful BNPL information/invitation section, shown according to the state rules in section 7.
8. Recently viewed products only if the data/behavior is implemented; otherwise omit it.

Product cards should clearly show:
- Product image with graceful fallback.
- Product name.
- Price and sale price where applicable.
- Seller/store name for vendor-owned products.
- Rating/review count only when real data exists.
- A clear product-detail action.
- Wishlist/save action only if it actually persists and is available to the customer.

Seller/store cards should:
- Show real vendor identity and branding when available.
- Link to a real seller catalogue/store page.
- Not misrepresent platform-owned products as vendor stores.
- Use a consistent layout and clear seller distinction.

Avoid a wall of cards. Establish clear section headings, spacing, visual rhythm and sensible product counts. The first screen should communicate that Wiepay is a marketplace, not a wallet.

## 5. Explore/catalogue — `pages/products.page.php`

Improve discovery while preserving existing catalogue query behavior:
- Prominent search field.
- Category browsing/filtering.
- Sort controls (only supported sorts).
- Price filtering only if it can be correctly applied server-side.
- Clear filter chips and a working reset action.
- Product grid that adapts to mobile/tablet/desktop.
- Clear seller/store identity on each card.
- Useful empty state when no products match.
- Pagination or load-more behavior that preserves search and filters.

Do not create fake filters that only change their visual selected state. Every visible filter must affect the actual query/results.

## 6. Product detail — `pages/product.page.php`

Make the purchase decision clear:
- Product gallery and image selection.
- Product name, real price, stock/availability.
- Vendor/store identity with a link to that seller's storefront/catalogue.
- Product description and real review information.
- Quantity selector with stock validation.
- Add-to-cart action and clear confirmation.
- Shipping/returns/policy details only where reliable data exists.
- Mobile sticky purchase bar must not cover page controls or content.

BNPL messaging on product pages must not imply the customer already has a credit limit. If the customer has not activated a BNPL facility, use neutral informational copy and direct them to learn/apply; never promise approval or display a made-up limit.

## 7. BNPL discovery, onboarding invitation and customer centre

### 7.1 Customer onboarding sequence

Normal customer onboarding must remain independent from BNPL:
1. Register an ordinary customer account.
2. Verify email/contact details as currently required.
3. Complete basic profile/delivery details.
4. Finish the normal customer onboarding.
5. Show a contextual, optional BNPL invitation.

Do not ask for BNPL income data or identity documents during ordinary account registration. Do not automatically run credit assessment or create a facility at signup.

The invitation should explain in plain language:
- What Pay Later is.
- That an application and review are required.
- That approval is not guaranteed.
- That the customer can continue using normal payment methods if they skip.
- A primary **Apply for Pay Later** action and a secondary **Not now** action.

The invitation should be shown at a sensible post-onboarding moment (e.g. a one-time onboarding completion panel or a contextual dashboard banner). It must not repeatedly interrupt the customer. Persist dismissal/completion only through a suitable existing server-side preference mechanism; if no safe persistence exists, do not invent a browser-only state that falsely claims permanent dismissal.

### 7.2 BNPL page / credit centre

Evolve `/bnpl` from a generic instalment explainer into a customer BNPL centre with state-based presentation.

The UI must be ready to consume authoritative backend state. Do not infer approval from email verification, wallet balance, order value, purchase history alone, or the existence of an instalment plan.

Render the correct state:
- **Not applied:** explain BNPL, show application CTA, explicitly state no application/credit facility exists yet.
- **Draft:** resume application and show saved progress.
- **Submitted:** confirmation and submission date/reference.
- **Under review:** status and next steps; do not imply a decision date unless backend provides one.
- **More information required:** list requested items and allow secure continuation/resubmission.
- **Approved / agreement pending:** show the actual approved offer and agreement acceptance action. Clearly say the facility is not active until required acceptance/activation is complete.
- **Active:** show approved limit, available credit, used credit, next due amount/date, active plans and repayment history using real backend values.
- **Declined:** show clear status and only permitted reapplication/support steps; do not expose internal risk rules.
- **Suspended/closed/expired:** explain that BNPL is unavailable and provide support path.

For an active facility, present repayment terms clearly before the customer accepts a BNPL purchase: amount due today, each future instalment, due dates, fees/interest if applicable, and total repayment. Values must come from the backend and match the actual contract. Never hardcode illustrative amounts as real account data.

### 7.3 Application screens

If application backend endpoints/schema are not yet implemented, do not build a fake submission flow or store sensitive application data in an improvised location. In this UX phase:
- Build the not-applied information/entry state.
- Build a clean application shell and step indicator only if it can be wired to a real draft/save endpoint.
- Coordinate the field list and validation with the backend task.
- Keep sensitive document upload and consent controls behind a real secure endpoint.
- Add a clear disabled/coming-next state only if necessary; do not present a fake successful application.

The agreed future application journey includes identity, address, employment/income/affordability information as required by the approved policy, required documents, consent, review and submission. The exact fields/documents must be confirmed by product/compliance before collection.

### 7.4 Checkout visibility rule

This UX task must not accidentally expose BNPL to customers who have not activated a facility. The current checkout BNPL method is driven by the existing minimum-order check; this is known to require a backend eligibility change.

Until the backend facility gate is implemented:
- Do not represent the existing minimum-order check as customer credit approval.
- Do not display a credit limit to a customer who has not been approved.
- Keep ordinary payment methods available.
- Coordinate with the BNPL backend owner before changing checkout visibility.
- Add an explicit integration contract that checkout must receive a server-authoritative `bnpl_available` decision based on active facility state and available credit. The frontend must not calculate or trust this decision from local state.

## 8. Customer dashboard — `/account`

Refocus `/account` as a customer dashboard, not a long profile-editing form.

Recommended content:
- Welcome/greeting and account verification state.
- Active orders / orders requiring attention.
- Recent orders with order reference, date, item summary, total and meaningful payment/fulfilment status.
- BNPL application/facility status card, based on section 7.
- Useful shortcuts: Explore, Orders, Account settings, Help.
- Optional saved items only if a working wishlist exists.

Do not place a large wallet balance card above shopping/order information by default. Wallet access may remain under Payments & credit or account shortcuts. Do not remove wallet functionality.

Order statuses must distinguish payment state from fulfilment state. Do not label an unpaid order as processing/delivered. Preserve access to order detail/tracking.

## 9. Account Settings

Move the current inline profile form from `pages/account.page.php` into a dedicated settings experience, e.g. `/account/settings`.

Organize settings into clear groups:
- Personal information: name and contact details.
- Addresses: delivery address management; if the current schema supports only one address, implement a clear single-address experience and do not imply multiple saved addresses.
- Contact verification.
- Security/password.
- Notifications/preferences only where supported.
- Payment methods/wallet.
- Payments & credit / BNPL centre.
- Help and support.
- Sign out.

Preserve existing profile update validation and CSRF behavior. Do not duplicate profile data in separate tables without a migration and clear source of truth. If multiple addresses are a pilot requirement but unsupported by current schema, record it as a backend dependency instead of faking it in the UI.

## 10. Orders

Make order history easy to find from bottom navigation and Account.
- Provide useful empty state with a Browse marketplace action.
- Group or filter by meaningful lifecycle status if supported.
- Each row/card should show order reference, date, total, item summary and current status.
- Link to existing `/order` detail/tracking.
- For multi-vendor orders, customer-facing order history should ultimately show one parent order with seller fulfilment updates; do not expose internal vendor suborder complexity as confusing separate purchases.
- Do not invent tracking events or delivery estimates.

## 11. Visual and interaction standards

Use the existing brand system and shared components unless a specific improvement is required. The design direction:
- Clean, modern, confident and commerce-first.
- Clear hierarchy, readable typography and consistent spacing.
- Product imagery is prominent and consistently cropped.
- Subtle surfaces/borders; avoid excessive gradients, decorative cards and oversized dashboard metrics.
- Accessible contrast, focus states, labels and semantic headings.
- Responsive layouts designed mobile-first.
- Buttons and links have clear labels and visible loading/error/success states.
- Forms explain validation errors next to the relevant field.
- Empty/loading/error states are designed, not blank.
- Avoid horizontal scrolling except where intentionally used for product carousels.
- Preserve keyboard navigation and screen-reader labels.
- Use real server data. No fake metrics, fake ratings, fake stock, fake credit balances or fake order statuses.

## 12. Scope boundaries — do not do these in this branch

This branch is for the first customer UX work. Do not:
- Rewrite BNPL underwriting/credit backend in this branch.
- Change the BNPL financial schema or collection engine as part of UI work.
- Implement vendor/admin redesigns yet.
- Implement organization/store tenancy or multi-vendor order schema yet.
- Replace the PHP architecture or introduce a new framework.
- Remove working wallet, merchant POS, merchant settlement, admin, order or payment features.
- Make broad unrelated refactors.
- Commit secrets, live credentials or customer data.
- Claim BNPL application submission/approval is working until a real backend exists.

If a UI requirement is blocked by a missing backend capability, document the exact endpoint/data contract needed and keep the UI honest. Do not invent an alternative persistence mechanism.

## 13. Suggested implementation sequence

1. Inspect existing customer routes, modules, navigation and styles; document any route/data dependencies.
2. Implement the primary navigation and responsive header.
3. Refactor the marketplace home hierarchy.
4. Improve Explore/catalogue and product detail seller identity.
5. Separate customer dashboard from Account Settings.
6. Add an Orders destination using the real customer order query.
7. Build the BNPL not-applied invitation and state-based credit-centre shell using a clearly defined backend view model.
8. Test the full customer journey on mobile and desktop.
9. Run existing tests and add coverage for route access, active navigation, filter behavior, form validation, empty states and customer order visibility.
10. Submit a PR with screenshots and a concise list of any backend blockers.

## 14. Definition of done

This customer UX work is complete only when:

- A guest can discover products and reach login/register without dead links.
- A registered customer can browse, search, add to cart and use existing normal checkout.
- The customer can identify the seller for vendor products and navigate to the seller's store/catalogue where that route exists.
- Mobile navigation has Home, Explore, Cart, Orders and Account; active states and cart badge work.
- Orders destination displays the customer's actual orders and links to real order details.
- Account dashboard is focused on orders and customer actions; profile editing is in Account Settings.
- Customer can update existing profile fields without regression.
- BNPL invitation appears only after normal onboarding and is optional/dismissible.
- A customer who has not applied sees no approved credit limit and is not told they are eligible.
- BNPL application states are driven by backend data; no fake successful submission.
- Checkout does not grant or show BNPL merely because the order exceeds a minimum.
- Existing merchant, admin, wallet, order, payment and settlement routes remain functional.
- Responsive/mobile, accessibility, error, empty and loading states are checked.
- No unrelated backend/schema refactor is included.

## 15. Required PR notes

When opening the PR, include:
- Routes/files changed.
- Before/after screenshots for home, Explore, product detail, customer dashboard, Account Settings, BNPL not-applied state and mobile navigation.
- Tests run and results.
- Any missing backend endpoints/data contracts.
- Confirmation that normal checkout remains functional and that no unapproved BNPL access is exposed.
