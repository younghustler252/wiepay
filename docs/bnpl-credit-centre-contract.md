# Pay later centre: how the customer screens use the salary backend

The customer Pay later screens read **one view-model**, `BnplModule_centre(array $account)` in
`Modules/BnplModule.php`. It does not decide anything. It restates what the salary Pay later
backend already knows, using `PayLater_standing()` (`Core/PayLater.php`), `PayLater_canApply()`
and the customer's instalment plans (`Bnpl_forUser()`), so the screens, the checkout and the
admin review can never disagree.

## Where each state comes from

| `state` | Backend fact | Apply offered? |
| --- | --- | --- |
| `not_applied` | no row in `paylater_profiles` | yes, to `/bnpl/apply` |
| `under_review` | profile `pending` | no |
| `approved` | profile `approved`, in date, salary in a band, nothing overdue | no |
| `active` | as `approved`, and a plan is running with money owed | no |
| `declined` | profile `rejected`; `reason` is the reviewer's note | yes, "Apply again" |
| `expired` | approval older than `paylater.valid_months` | yes, "Send new salary details" |
| `ineligible` | verified salary below the lowest band | no |
| `overdue` | an instalment is more than a day late, or a plan defaulted | no, shows "Pay now" |

`can_apply` is exactly `PayLater_canApply()` (and false for seller accounts). The Apply action is
therefore a live link whenever the existing application workflow will accept an application. If
the phone is not verified yet, `needs_verify` is true and the card links to `/verify` first,
because `/bnpl/apply` requires it. The UI never says applications are closed and never renders a
disabled Apply.

## Money

`available`, `monthly`, `months` and `starter` are copied from `PayLater_standing()` for the
`approved` and `active` states only. They are the same figures `PayLater_refusal()` enforces at
the checkout, which also decides which instalment choices the payment-method filter offers. The
card shows "You can pay later for up to", "Most a month" and the longest plan. There is no
separate "credit limit": the backend stores a verified salary and derives limits from its band,
so none is invented. `next_due` is the earliest unpaid instalment of a plan that is not defaulted.

## Where it is shown

- `/bnpl`: the full status card, then the customer's plans once they have any.
- `/account`: the live plan card when instalments are running; otherwise the status card. The
  optional invitation (with "Not now") appears only for a customer who has not applied, can
  apply, and has finished onboarding. Any other state is always shown.
- Product page: signed-in customers with an approval see what they can pay later; everyone
  else sees a general note. Product cards and Explore promise nothing.
- Checkout is unchanged: it already hides instalments and explains why when `PayLater_refusal()`
  says no.

"Not now" is remembered for the current sign-in session only (`bnpl_invite_dismissed`). A
permanent dismissal would need a stored preference, which does not exist.

## Tests

`php tests/run.php` installs a throwaway database from the repository, applies as a customer
through `/bnpl/apply`, approves through the admin queue, and then checks every state above
against `PayLater_standing()` (`tests/bnpl_states.php`).
