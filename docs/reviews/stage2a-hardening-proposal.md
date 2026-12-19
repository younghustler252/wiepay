# Stage 2A hardening: proposed approach (no code written yet)

Base reviewed: PR #5 head `31ef5ba`. Status: **awaiting owner approval**. Nothing below is implemented.
Labels: **[Code]** established by reading the code. **[MySQL]** needs a real MySQL run. Reported MySQL results from the PR #5 author are treated as unverified claims.

## What the existing code does today (facts the proposal is built on)
- **[Code]** There is no refund function for card orders anywhere. The only refunds in the app are BNPL wallet credits (`Bnpl_refundCancelled`, `Bnpl_cancelUnreleasable`) and a withdrawal reversal. A held (`payment_review`) card order is refunded by hand outside the app, and the app never records it.
- **[Code]** The only staff action that touches a held order is the fulfilment dropdown (`Order_updateFulfillment`, permission `orders.manage`, held by compliance, agent and dispatcher). It can set `cancelled` on a non-paid order and can set it back to `unassigned`. So today a "cancelled" held order can be re-opened and becomes completable again.
- **[Code]** `Order_claimableStatuses()` is `pending, failed, payment_review`, and `/checkout/callback` is a replayable GET. `Checkout_complete` only refuses `paid` and non-card orders before re-verifying with Paystack.
- **[Code]** Nothing returns stock when an order is cancelled.

## Item 1: refunded held orders

### Proposal
Add one terminal payment status, **`refunded`**, and one enforced transition into it. `orders.status` is `VARCHAR(20)`, so there is **no schema change**.

State transitions (payment status):

| From | Event | To | Who/what |
|---|---|---|---|
| `pending` / `failed` | payment confirmed, stock short or order cancelled | `payment_review` | `Order_holdForReview` (unchanged) |
| `payment_review` | payment confirmed, stock now available | `paid` | `Order_markPaid` claim (unchanged) |
| `payment_review` | staff records the refund | **`refunded`** | new `Order_markRefunded` |
| `refunded` | anything | (none) | terminal; no function leaves it |

`Order_markRefunded($reference, $staffId, $note)`:
1. One conditional update: `UPDATE orders SET status='refunded', fulfillment_status='cancelled' WHERE reference=? AND status='payment_review'`. Only the request that changes a row proceeds.
2. That request writes one `Moderation_log` entry (who, when, the Paystack refund reference as the required note).
3. A second click or request changes no row, writes no second log entry, and reports "already refunded".

Closing the replay path (belt and braces):
- `refunded` is **not** in `Order_claimableStatuses()`, so `Order_markPaid` can never claim it, however late a callback arrives.
- `Checkout_complete` refuses `refunded` **before** calling `Paystack_verify`, the same way it returns early for `paid`.
- `Order_updateFulfillment` refuses any change to a `refunded` order, and refuses setting `cancelled` on a `payment_review` order (message: "Record the refund instead"). That makes the refund transition the **only** way out of a hold other than completion, so it no longer depends on support remembering a cancel step, and a cancel can no longer be undone.
- Admin order view: a "Record refund" form (Paystack refund reference required) shown only for `payment_review` orders. Customer order page and admin filter get a "Refunded" label.

Safety under repetition and races:
- Repeated refund requests: one winner (conditional update), the rest are no-ops.
- Refund vs replayed callback at the same moment: both are conditional updates on the same row's status, so exactly one wins. If the refund wins, the callback finds `refunded` and is refused. If completion wins, the refund finds `paid`, changes nothing, and tells staff the order is now paid (refunding a paid order is out of scope and stays manual).
- Stock: a held order never had stock deducted, so refunding needs no stock change.

### Decisions needed from the owner
1. **Record-only vs automatic wallet credit.** Recommended: record-only. Staff refund at Paystack and enter the reference; the app does not move money (this matches the earlier owner direction to keep held orders manual). The alternative, crediting the wallet in the same transaction as the status change, can be added later.
2. **New permission `orders.refund`, granted to compliance only.** A new permission needs `upgrade.php` run on live databases to register it. The alternative is reusing `orders.manage`, which agents and dispatchers also hold (not recommended for a money action).
3. **Block the plain "Cancelled" fulfilment option on held orders** (recommended, as above).

## Item 2: wallet-paid BNPL first instalment

### The problem, precisely
For a wallet payment, `Bnpl_pay` commits the wallet debit, then `Bnpl_settle` commits "instalment paid", then `Bnpl_activate` runs in a separate transaction. If activation throws for any reason other than stock or cancellation (deadlock, lock timeout, database error) the customer has been charged, the first instalment is `paid`, the plan stays `pending` and the order stays `pending`. Nothing recovers it: the cron job only collects `active` plans, `Bnpl_cancelPlan` refuses a plan with a paid instalment, and only the **card** callback has a redelivery path. **[Code]**

**New finding, not in my earlier review (missed there):** in `Bnpl_pay` the `try { Wallet_debit(...); return Bnpl_settle(...); } catch (Exception $e)` swallows **any** exception after the debit and falls through to the saved-card charge, or to a Paystack redirect, using the **same attempt reference**. So an activation failure after a successful wallet debit can **charge the customer a second time** (card or Paystack redirect) for the same instalment. **[Code]** This is not new in PR #5 (it existed before), but it sits directly in the failure path and must be fixed with item 2. Whether the second charge actually succeeds against a real card is **[Paystack sandbox]**.

### Proposal (smallest safe change)
A. **Stop the fall-through.** Only a failure of `Wallet_debit` itself may fall through to the card (that means nothing was charged). Once the debit has returned, errors from `Bnpl_settle` are no longer swallowed: the code runs recovery (C) once and, if it still cannot finish, returns a clear "Your payment was received and is being finalised" outcome instead of charging again.

B. **Make activation retryable by anyone.** `Bnpl_activate` is already idempotent: the order claim and the plan claim each succeed once, and a stock shortage goes through `Bnpl_cancelUnreleasable` (refund once, plan cancelled). It only needs a caller beyond the card callback.

C. **Add an idempotent reconciler `Bnpl_recoverStuck()`**, run (i) once immediately from the failure path in A, and (ii) by a new cron job on a short interval. It handles two stuck states:

| Stuck state | Detected by | Action | Outcomes |
|---|---|---|---|
| R1: first instalment `paid`, plan `pending` | plan `pending` joined to a paid position-1 instalment, older than a short settle window | `Bnpl_activate($plan)` | released (order `paid`, plan `active`), or stock/cancel shortfall: `Bnpl_cancelUnreleasable` (wallet refund once, plan `cancelled`, instalment `refunded`, order `failed`), or any other error: nothing changes, logged, retried next run |
| R2: wallet debited but instalment not recorded | position-1 instalment not `paid`, with a successful `debit` wallet row whose reference is that attempt's reference | `Bnpl_settle($installment,'wallet',$ref)` (records paid, then activates) | continues as R1 |

State transitions (plan / instalment 1 / order):

| Step | Plan | Instalment 1 | Order |
|---|---|---|---|
| start | `pending` | `pending` | `pending` |
| wallet debited, recorded | `pending` | `paid` | `pending` |
| activation succeeds | `active` | `paid` | `paid` |
| activation fails on stock/cancel | `cancelled` | `refunded` (wallet credited once) | `failed` |
| activation fails on a DB error | `pending` | `paid` | `pending`, **retried by C**, never left permanent |

Why repeats are safe: each step is a conditional update (order claim, `plan pending→active`, `plan pending/active→cancelled`), and the refund uses a fixed `REFUND-<attempt reference>` wallet reference. Two overlapping recovery runs, a callback redelivery and the cron job can all run together and at most one of each change happens. The settle window only reduces racing an in-flight request; correctness does not depend on it.

Not covered (by design): a card charged at Paystack but never recorded in our database needs a Paystack webhook or a verify-by-reference sweep. That is out of scope here and stays a listed limitation.

### Decisions needed from the owner
4. **Reconciler + fall-through fix (recommended)** vs. a larger change that puts the wallet debit, the instalment record and activation in one transaction. The single-transaction option is cleaner for wallet payments but changes transaction boundaries across `Bnpl_pay`/`Bnpl_settle` and does not help the card path, so I recommend the reconciler.
5. **Cron cadence and settle window** (suggested: every 5 minutes, settle window 2 minutes). The existing BNPL job is registered at 60.
6. **Where the work goes:** a new branch from `31ef5ba` with a PR targeting `fix/stock-payment-integrity` (stacked on PR #5), so the PR #5 diff stays reviewable. Nothing is pushed to `phone-login`, nothing is merged.

## Testing plan (only after approval)
- SQLite: every transition above, with failure injection (a test-only listener that throws once during activation) for R1/R2, double-submit of refund, refund-vs-callback ordering, replayed callback after refund, and the fall-through case proving **no second charge** after a successful debit.
- Parallel processes (as in the existing suite) for refund vs callback and for two recovery runs.
- **MySQL (item 3):** I have no MySQL server in this environment and will not claim the PR author's results. If a safe scratch MySQL database is provided I will reproduce the critical cases independently and report raw output; otherwise these remain unverified by me.

## Schema / migration
None for the new status. One new permission (`orders.refund`) if decision 2 is approved: run `upgrade.php` on live databases. One new cron job if decision 4/5 is approved.
