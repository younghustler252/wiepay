# Pay later credit centre: backend contract

The customer UX pilot builds the Pay later screens against **one view-model**. The UI
displays it and never decides eligibility, limits or approval itself. This document is
the hand-off for the backend work that makes the other states real.

## What exists today

There is no application, facility or credit-limit data in the codebase. `bnpl_plans` and
`bnpl_installments` record instalments for orders already placed; nothing records whether a
customer has applied, been approved, or has a limit.

So `BnplModule_centre()` can only truthfully answer `not_applied`, with applications closed.
The UI shows that honestly: a disabled "Apply for Pay later", a note that applications are not
open, and a plain-language explanation. It never shows a limit, an approval or a fake form.

## The seam

`modules/BnplModule.php` → `BnplModule_centre(array $account): array`

Replace its body with a read of the real application/facility state. Nothing else in the UI
needs to change. The `/bnpl` page, the dashboard invitation and the status card all read it.

| Key | Type | Meaning |
| --- | --- | --- |
| `state` | string | One of the states below. Unknown values render as `not_applied`. |
| `applications_open` | bool | Whether Apply / Continue may be offered at all. |
| `limit` | float\|null | Credit limit. Only displayed for `approved` and `active`. |
| `available` | float\|null | Remaining credit. Only displayed for `approved` and `active`. |
| `next_due` | `['amount' => float, 'due_on' => 'Y-m-d']`\|null | Next instalment. Only displayed for `active`/`approved`. |
| `reason` | string\|null | A customer-safe sentence. Displayed for `declined`, `needs_info`, `suspended`. |

### States

`not_applied` · `draft` · `submitted` · `under_review` · `needs_info` · `approved` · `active` · `declined` · `suspended`

`tests/bnpl_states.php` renders every state and asserts, for example, that a limit is never
shown outside `approved`/`active` even when the data carries one.

## Endpoints the UI expects (not built)

* `GET /bnpl/apply`: the application flow. The "Apply" and "Continue application" buttons link
  here when `applications_open` is true. Until it exists the button stays disabled.
* Permanent "Not now": today `POST /bnpl/dismiss` hides the invitation **for the current
  sign-in session only**, because there is no per-customer preference storage. A durable
  dismissal needs a stored preference (or an application-state value such as `dismissed_at`).

## Decisions the backend must own

1. **Checkout eligibility.** `BnplModule_PaymentMethodFilter` still offers instalments to any
   signed-in customer whose order meets `bnpl.minimum_total`. This pilot deliberately did not
   change it. Once approval exists, it should require `state` of `approved` or `active`, and
   the available credit should cap the instalment total. Until then the storefront copy only says
   "approved customers", which is ahead of what checkout enforces.
2. **Who may apply** and what "complete onboarding" means for Pay later. The invitation
   currently appears for a verified customer who has saved a phone number and an address
   (`AccountModule_onboardingComplete`).
3. **Reasons shown to customers** for `declined`, `needs_info` and `suspended` must be written
   to be shown to the customer.
