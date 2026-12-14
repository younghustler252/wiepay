# Wiepay Pilot — Product & Architecture Gap Review

**Repository reviewed:** [younghustler252/wiepay](https://github.com/younghustler252/wiepay)  
**Branch reviewed:** `main`  
**Review scope:** Current repository structure, customer account and BNPL flows, merchant onboarding/workspace, RBAC, checkout/order/settlement model, database schema and architecture notes.  
**Status:** Initial code-grounded review. No source files changed.

## 1. Product target

Wiepay is to launch as a full pilot of the agreed hybrid commerce platform:

- Central multi-vendor marketplace.
- Independent vendor storefronts driven by a shared, tenant-configured storefront engine.
- Separate customer, vendor and admin frontend experiences (they may initially share the existing codebase/runtime).
- Centralized user identity.
- Shared modular backend initially.
- Shared database with strict tenant isolation.
- RBAC plus organization/store-level authorization.
- Dedicated BNPL application, underwriting, facility and ledger domain.
- Independent payment integration layer.

**Pilot principle:** Launch the agreed product journeys as functioning workflows, not as static/demo screens. Advanced capabilities may be staged, but customer, vendor, marketplace, payment, BNPL application/review/activation, repayment and settlement paths must work end to end.

## 2. Current repository baseline

The repo documents a PHP 7.4+ modular/event-driven storefront architecture. It uses file-based routes under `pages/`, a `Core/` capability layer, `modules/` feature packages, event hooks/filters, PHP templates, and MySQL/SQLite schemas. The modules are PHP functions loaded by convention; the current design is not yet three independently deployed frontend applications.

Existing features visible in the repository include:
- Customer registration, login, email verification, profile updates and account dashboard.
- Marketplace home, product catalogue, product details, cart and checkout.
- Merchant KYC/application with document uploads, pending/approved/rejected/blacklisted states, merchant dashboard, product CRUD/images/CSV import, POS and settlements.
- Admin back office for orders, BNPL instalment plans, merchant KYC, catalogue, users, roles/permissions, settings, settlements and cron.
- Wallet, Paystack integration, BNPL instalment schedules and collections, merchant settlements, reviews, moderation and notifications.

The existing product is therefore a substantial storefront foundation. We should evolve it, not replace it wholesale.

## 3. Evidence-based findings

### 3.1 Customer Account/Profile UX

Current route: `/account` (`pages/account.page.php`).

The page currently combines:
- Greeting, avatar initial and email.
- Email-verification notice.
- Delivery-details reminder.
- Wallet balance and wallet actions.
- Pay Later summary.
- Recent order history.
- Editable name, phone and address form.

The account page itself is a combined dashboard and settings form. The recommended change is to separate customer activity from account administration:
- `/account`: customer dashboard (orders in progress, recent orders, saved items if implemented, contextual BNPL application/account status, helpful actions).
- `/account/settings`: account profile and preferences (personal details, addresses, contact verification, security, notifications, support).
- Payment methods and BNPL should be reached through a clearly grouped payments/credit section.

Avoid creating a second generic profile page that duplicates the existing Account page. Reorganize and split responsibilities.

### 3.2 Customer navigation

The existing mobile bottom navigation is Home, Shop, Pay later, Cart, Account. It is defined in `templates/partials/bottom-nav.tpl.php`.

Recommended pilot navigation:
- Home
- Explore
- Cart
- Orders
- Account

Remove Pay Later as a permanent bottom-nav destination. Keep BNPL discoverable through:
- A contextual post-onboarding invitation.
- Account > Payments & credit.
- Product/checkout messaging where relevant.
- A BNPL status and facility page once applied/approved.

Keep the invitation optional and dismissible. Never block shopping or ordinary payment because a customer has not applied for BNPL.

### 3.3 Existing BNPL is an instalment engine, not a credit eligibility system

Current files:
- `Core/Bnpl.php`
- `modules/BnplModule.php`
- `pages/bnpl.page.php`
- `pages/admin/bnpl.page.php`
- `Core/PaymentAuthorization.php`
- `Core/Checkout.php`
- Existing `bnpl_plans` and `bnpl_installments` schema.

Current `Bnpl_eligible(float $total)` checks whether BNPL is enabled, the order total is positive and it meets a configured minimum. `BnplModule_PaymentMethodFilter` adds BNPL to checkout for a signed-in customer when instalment previews are returned. There is no customer credit application/approval/facility gate in that path.

Existing useful functionality to preserve and adapt:
- Configurable instalment choices and schedule generation.
- Installment records and due dates.
- Paystack integration and payment callback.
- Saved payment authorization tokens.
- Wallet-first collection and scheduled collection attempts.
- Paid/failed/defaulted/settled plan states.
- Admin list and manual collection permission.
- Plan details on order pages.

Required change:
- Decouple *order minimum eligibility* from *customer credit approval*.
- A customer account is not a credit account.
- Registration must never automatically grant BNPL or a credit limit.
- New customers can browse and shop with ordinary payment methods without a BNPL application.
- After normal onboarding, invite them to apply. They can skip and continue.
- BNPL checkout is available only to a customer with an approved, accepted and activated credit facility, with sufficient available credit and no applicable restriction.
- An application being submitted, under review or approved-but-not-activated must not make checkout BNPL available.

### 3.4 BNPL lifecycle required

Recommended lifecycle:
1. `not_applied`
2. `draft`
3. `submitted`
4. `incomplete` / `additional_information_required`
5. `under_review`
6. `approved` (not yet spendable)
7. `declined`
8. `agreement_pending`
9. `active` (facility activated after agreement acceptance and required conditions)
10. `suspended` / `restricted`
11. `closed` / `expired`

Customer UI must render state-specific messaging:
- Not applied: explain product and invite to apply.
- Draft: resume application.
- Submitted/incomplete: checklist of missing items and ability to continue.
- Under review: transparent status and next steps.
- Additional information required: exact request and secure resubmission.
- Approved: display offer/terms and agreement acceptance, not spendable credit yet.
- Active: show limit, available credit, used credit, repayment schedule and account activity.
- Declined: clear decision status and permitted reconsideration/reapplication path.
- Suspended/closed: explain restrictions and support route without exposing internal risk rules.

### 3.5 BNPL application & credit domain

Add a dedicated domain alongside the existing instalment-plan engine:

| Entity | Purpose |
|---|---|
| `bnpl_applications` | Application, applicant, version, status, submitted timestamps |
| `bnpl_application_documents` | Secure document references, type, checksum, validation and review status |
| `bnpl_verifications` | Identity/address/document verification attempts, provider/reference, outcome |
| `bnpl_assessments` | Affordability and risk assessment snapshots, policy version and evidence |
| `bnpl_decisions` | Approval/decline, decision maker or ruleset, reason codes, timestamp |
| `bnpl_facilities` | Approved limit, available balance, state, terms and lifecycle |
| `bnpl_agreements` | Versioned terms, acceptance evidence, timestamp |
| `bnpl_ledger_entries` | Immutable postings for drawdown, repayment, fees/adjustments, reversal and write-off |

Link existing `bnpl_plans` to a facility (and order/suborder allocations where needed). Preserve existing instalment collection logic where safe, but refactor it so it is a repayment servicing component of an activated facility rather than the eligibility engine.

Assessment criteria, affordability policy, limits and required documents must be configurable/versioned, server-side and auditable; do not hardcode risk policy in the frontend. Define document requirements against the actual operating model and applicable Nigerian financial, identity, consumer-credit and data-protection requirements. Collect only necessary information and obtain appropriate explicit consent.

Operational safeguards:
- Private object/document storage; strict access checks and short-lived authorized viewing.
- File type/size/content validation, malware scanning where available, retention and deletion policy.
- Maker-checker or other appropriately separated approval permissions for manual decisions/limit changes.
- Every decision/override is attributable with timestamp, actor, policy version and reason.
- Idempotent submissions, callbacks, collections and ledger postings.
- Database transactions and concurrency protection around facility availability and order authorization.
- No facility creation or spendable limit before approval, agreement acceptance and activation conditions.
- Repayment posting and balance calculation must reconcile against an immutable ledger; do not rely on a mutable display-only balance.

### 3.6 Identity, roles, organization and tenants

Current schema has a single `users.role_id`; `Core/Access.php` resolves permissions from that one role. Merchant onboarding is a single `merchants` row per user. This is insufficient for a user who can be both customer and member of one or several vendor organizations, or for staff with different permissions per organization/store.

Add:
- `organizations` (business/legal entity).
- `stores` (storefront/workspace belonging to an organization; tenant identifier).
- `organization_memberships` (user, organization, membership status).
- `membership_roles` or membership-to-role join, scoped to organization and optionally store.
- `store_domains` / domain mappings if custom domains are in pilot scope.
- Storefront configuration (branding, policies, theme configuration, catalog settings).
- Ownership/tenant identifiers on all organization-owned data.

Keep central user identity and customer account. A customer becoming a vendor does not turn the customer's global role into merchant and should not redirect/convert their ordinary customer experience. Access should be resolved against the active workspace and organization membership.

Do not retrofit tenant IDs casually: identify every query, update, media route, export, background job, search, order, settlement and admin action that must enforce tenant scope. Put tenant scope in repository/data access operations and enforce server-side on every request. Admin cross-tenant access must be a separate privileged, audited permission.

Migration must preserve existing user and merchant IDs, map current merchants into organizations/stores, migrate role membership and existing merchant product ownership, then dual-run/verify before dropping or deprecating old role fields.

### 3.7 Marketplace orders and settlements

Current `orders` table has a single `merchant_id`, while `order_items` reference individual products. `Order_place` and `Settlement` currently use merchant scoping, with settlement calculation deriving seller amount from items.

For a central multi-vendor basket, use:
- Customer-facing parent order (one checkout/payment intent).
- Vendor suborders/fulfilment allocations per store.
- Order items owned by a specific vendor suborder and store.
- Payment allocation/reconciliation across the parent and vendor allocations.
- Separate fulfilment lifecycle per vendor suborder.
- Settlement allocation per vendor suborder, net of platform fees/refunds/adjustments.

Suggested tables: `vendor_suborders`, `vendor_suborder_items` (or item-level foreign key), `payment_allocations`, `settlement_allocations`, and an explicit refund/adjustment model. BNPL funding and repayments must be reconciled against the parent order and corresponding vendor allocations. Ensure one seller's fulfilment/refund/settlement cannot mutate another seller's suborder.

Do not assume the current order structure cannot be adapted; it needs a deliberate parent/child migration and all read/write/reporting paths must be updated.

### 3.8 Vendor experience

Existing vendor functionality to preserve:
- `/sell` acquisition page and `/sell/apply` KYC application.
- Merchant application document upload and status.
- `/merchant` dashboard.
- Product creation/edit/images/CSV import.
- POS/store counter.
- Settlements.

Reorganize into a vendor workspace:
- Overview
- Products & inventory
- Orders & fulfilment
- Storefront & branding
- Customers (only if customer relationship capabilities are supported)
- Finance (transactions, earnings, settlements, payout settings)
- Staff & permissions
- Business verification
- Subscription & billing
- Workspace settings

Use grouped navigation rather than a separate top-level route for every sub-action. Add an organization/store switcher. Each screen, action and data query is scoped to the selected organization/store. Keep POS as a functional sub-area, not a competing primary workspace.

Existing `merchants` KYC is a useful foundation, but map it into organization/vendor onboarding; it is not equivalent to the new tenant model.

### 3.9 Admin experience

Existing admin layout currently groups Sales (orders, BNPL instalments, settlements), Merchants (KYC), and People & access (users, roles). Preserve the operational capabilities while reorganizing:
- Overview / operations dashboard
- Marketplace operations (orders, suborders, disputes/refunds)
- Vendor operations (onboarding, verification, stores, restrictions)
- BNPL operations (applications, document review, assessment, decisions, facilities, arrears, repayments)
- Finance (payments, reconciliation, settlements, refunds)
- Platform configuration (catalogue, categories, banners, subscriptions)
- Users, roles and access
- Audit trail and system health

Separate application review, credit approval/override, repayment operations and finance settlement permissions. Any privileged cross-tenant visibility must be explicit and audited.

### 3.10 Storefront engine

Build one shared tenant-configured storefront engine. Each store configuration should support brand identity, logo, colors, content sections, navigation, catalog settings, shipping/returns/policies, store contact details and domain/slug resolution. Storefront requests resolve tenant/store context from domain or path, and every product/catalogue query is tenant-aware. Platform marketplace listings aggregate eligible public store products while retaining canonical store identity. Do not fork separate vendor-specific storefront codebases.

## 4. Proposed customer information architecture

### Bottom navigation
Home | Explore | Cart | Orders | Account

BNPL is accessed via Account > Payments & credit, post-onboarding invitation, product context and eligible checkout. Remove permanent Pay Later tab to simplify primary shopping navigation.

### Customer dashboard (`/account`)
- Welcome and notifications.
- Active order/delivery summary.
- Recent orders.
- Contextual BNPL application/facility status.
- Helpful account shortcuts.
- Saved items only if wishlist functionality exists and works.

### Account settings
- Personal details.
- Addresses.
- Contact verification.
- Security and password.
- Notification preferences.
- Payment methods.
- Help/support.
- Sign out.

### Payments & credit
Separate wallet/payment methods from BNPL credit facility. Show the BNPL states and data listed above. Do not show an artificial ₦0 credit balance to people who have not applied; explicitly say “You have not applied” and show the optional application CTA.

## 5. Pilot acceptance criteria

### Customer
- Can register, verify, browse, search, shop and checkout using ordinary available payment options without applying for BNPL.
- After normal onboarding sees a contextual optional BNPL invitation and can dismiss it.
- Can start, save, resume and submit an application.
- Can securely upload each required document and see whether it was received, accepted or requires replacement.
- Can see accurate application status and requested next action.
- Cannot choose BNPL at checkout while not applied, draft, submitted, under review, approved-but-not-activated, declined, suspended, expired or otherwise restricted.
- Once facility is active, checkout checks available credit server-side and shows clear repayment terms before commitment.
- Can see each BNPL transaction, repayment and remaining obligation.
- Can manage profile details and addresses without the current dashboard becoming cluttered.

### Vendor
- Can apply and submit verification materials.
- Pending/unapproved vendors cannot publish or transact as approved sellers.
- Approved vendor can configure a store, add/manage products, stock and images, fulfil only own suborders and view own settlements.
- Staff permissions are restricted to their organization/store.
- Storefront is independently branded but served by the shared engine.

### Admin / finance / credit operations
- Can review and request further information for BNPL applications.
- Can record identity/document checks and assessment.
- Authorized approver can approve/decline with recorded reasons.
- Approval alone does not grant spendable credit; activation requires accepted agreement and required checks.
- Can inspect full decision history, facility/ledger, repayments and arrears.
- Can manage vendor KYC, suborders, disputes, settlements and reconciliation.
- All sensitive actions are permission-gated and audited.

### Platform/security
- Cross-tenant access tests fail closed across product, order, file/media, settlement, reporting, export and background jobs.
- Payment webhooks and callbacks are signature-verified and idempotent.
- Ledger and settlement totals reconcile against transactions and vendor allocations.
- Migrations are reversible/backed up and preserve current live data.
- End-to-end automated tests cover primary flows and failure/edge conditions.

## 6. Priority register

| ID | Work item | Priority |
|---|---|---|
| UX-01 | Customer bottom navigation and information architecture | Critical |
| UX-02 | Split customer dashboard from Account Settings | High |
| UX-03 | Contextual post-onboarding BNPL invitation | Critical |
| UX-04 | State-based BNPL centre and application UX | Critical |
| UX-05 | Vendor workspace navigation and store switcher | High |
| UX-06 | Admin operational/credit review information architecture | High |
| UX-07 | Tenant-configured storefront experience | Critical |
| BE-01 | Organization/store/membership/role data model | Critical |
| BE-02 | Tenant context and server-side tenant isolation | Critical |
| BE-03 | BNPL application, document and verification domain | Critical |
| BE-04 | Assessment, decision, agreement and facility domain | Critical |
| BE-05 | Enforce active-facility/available-credit gate in checkout | Critical |
| BE-06 | Facility ledger and repayment reconciliation | Critical |
| BE-07 | Parent order/vendor suborder and allocation model | Critical |
| BE-08 | Tenant-aware product, order, media, settlement and reporting queries | Critical |
| QA-01 | Migration tests and backward compatibility | Critical |
| QA-02 | Customer/vendor/admin E2E tests | Critical |
| QA-03 | Tenant isolation, payment idempotency and financial reconciliation tests | Critical |

## 7. Recommended delivery sequence

1. Lock UX/page inventory and domain boundaries; mark keep/redesign/merge/remove/create.
2. Design migration-safe organization, store, membership and tenant model.
3. Define BNPL product policy, required documents, consent and approval responsibility; design application/credit schema.
4. Implement BNPL applications and admin review before exposing new checkout UX.
5. Enforce facility activation and available-credit checks server-side; adapt existing instalment/collection engine.
6. Rework order structure into parent order/vendor suborders and settlements.
7. Reorganize customer, vendor and admin UX around actual domain states.
8. Implement shared tenant-configured storefront engine and marketplace aggregation.
9. End-to-end pilot test, reconcile finances and complete security/operational hardening.

**Implementation boundary:** This document records the target and first-pass gaps. The review has not altered repository code, live data, or production configuration. Before coding the BNPL policy, confirm the actual credit provider/funding model, regulated entity, required verification sources/documents, credit terms and approval authority. Those are product/compliance inputs, not assumptions to hardcode.
