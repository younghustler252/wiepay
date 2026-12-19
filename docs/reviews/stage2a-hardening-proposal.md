# Stage 2A hardening: revised proposal (v2, for approval)

Base: PR #5 head `31ef5ba`. **Status: design only. No code written. Awaiting owner approval.**
Evidence labels: **[Code]** = established by reading code; **[Docs]** = from Paystack documentation, not yet exercised against a Paystack sandbox; **[Unverified]** = not run by me.

## 0. Delivery (as decided by the owner)
- New branch from `31ef5ba`, stacked PR targeting PR #5's branch `fix/stock-payment-integrity`.
- No push to `phone-login`, no edit of PR #5, no merge.
- **MySQL is unverified by me.** The PR author's MySQL results remain *their claims*. I will report SQLite results as SQLite. If a safe scratch MySQL database is provided I will run the critical cases and attach raw output; otherwise every MySQL statement stays marked unverified.

## 1. Held-order refunds

### 1.1 States (no schema change needed for status values; `orders.status` is VARCHAR(20))
| Status | Meaning | Claimable by a callback? |
|---|---|---|
| `payment_review` | Paid at Paystack, stock could not be allocated. Held. | Yes today (this is the hole) |
| `refund_pending` | **New, temporary.** Staff has begun an external refund; outcome not yet recorded. | **No** |
| `refunded` | **New, terminal.** Refund confirmed and recorded with a Paystack reference. | **No, never** |

`Order_claimableStatuses()` stays `pending, failed, payment_review`; `refund_pending` and `refunded` are deliberately absent.

### 1.2 Transitions (every one is a single conditional UPDATE on the exact current status, so exactly one concurrent actor wins)
1. `payment_review -> refund_pending` `Order_beginRefund(ref, staffId)`
   `UPDATE orders SET status='refund_pending' WHERE reference=? AND status='payment_review'`.
   Must succeed **before** any call to Paystack. From this moment no callback can claim the order. Audit row `refund_started` (staff id, amount) is written in the same DB transaction.
2. `refund_pending -> refunded` `Order_completeRefund(ref, staffId, refundRef)`
   Conditional on `status='refund_pending'`; also sets `fulfillment_status='cancelled'` and stores the validated refund reference (see 1.4). Audit row `refunded` in the same transaction.
3. `refund_pending -> payment_review` `Order_abortRefund(ref, staffId, reason)`
   Conditional on `refund_pending`. Reason is required. Audit row `refund_aborted`. **Allowed only if the app re-queries Paystack for this transaction and positively finds no refund (none, or only a failed one).** If Paystack errors, times out or is ambiguous, the abort is refused and the order stays in `refund_pending`. This prevents the dangerous case "refund actually went through, staff clicked abort, order becomes claimable again".
4. No other transitions into or out of `refund_pending` / `refunded`. `refunded` has no exit.

Order of operations for staff: Begin (DB) -> call Paystack refund -> Record (DB). A crash anywhere leaves the order in `refund_pending`, which is safe (1.5).

### 1.3 Replay, repeat and concurrency safety [Code design]
- `Checkout_complete` refuses `refund_pending` and `refunded` **before** calling `Paystack_verify`, with a neutral message. Paystack still reports the original transaction as successful after a refund, so verification alone can never be trusted to block replays.
- `Order_markPaid` cannot claim these statuses (not in the claimable list). `Order_holdForReview` only acts on `pending/failed`.
- `Order_updateFulfillment` refuses any change on `refund_pending`/`refunded`, and **refuses `cancelled` on `payment_review`/`refund_pending`** (this blocks the reversible cancellation route; staff are told to use the refund flow). This is what makes the refund permanent: a cancelled-but-claimable order could be reopened by a replay.
- Double-click / repeated request: the second `Begin` matches 0 rows, is a no-op and writes no extra audit row.
- Complete vs Abort vs callback racing: each is conditional on the exact status, so one wins and the others match 0 rows. Complete after Abort (or the reverse) is refused.
- Customer and admin labels ("Refund in progress", "Refunded") are added; the admin status filter picks them up through `Order_paymentStatuses()`.

### 1.4 Permission, reference validation and audit
**Permission.** New `orders.refund`, declared in `OrderModule` with default role `compliance`. All three actions and their forms require it; `orders.manage` does not imply it. Note [Code]: `upgrade_declarations()` grants every declared permission to the `admin` role as well, so `admin` and `compliance` will hold it. That matches the existing platform convention; if you want compliance only, that needs a deliberate change to the sync and I will not make it without your say-so. Existing deployments must run `upgrade.php` to register the permission.

**Validating the refund reference** (on Record):
1. Format: non-empty, at most 100 chars, `[A-Za-z0-9._-]` only.
2. Authoritative check against Paystack [Docs, sandbox-unverified]: Paystack documents `POST /refund` (body `transaction`, optional `amount` in kobo, optional own `reference`) and `GET /refund/:id`, returning `status` (e.g. `pending`, `processed`), `amount`, `currency`, `id`, `reference`. The app fetches the refund(s) for **this order's transaction reference** and requires: the supplied reference/id is one of them; currency matches the order; amount >= order total (full refund); status is `pending` or `processed` (not failed/needs-attention). Anything else is rejected and nothing changes. I will confirm exact endpoint/field behaviour against the Paystack sandbox or docs before coding; where I cannot, it stays flagged unverified.
3. Uniqueness: one refund reference can be attached to only one order. Proposed **additive nullable column `orders.refund_reference VARCHAR(100)` with a unique index** (added in `schema.sql`, `schema.sqlite.sql`, and `upgrade.php`). *Decision for you:* if you prefer no schema change, the fallback is audit-log-only, which gives weaker uniqueness.
4. Simulated mode (`PAYSTACK_SIMULATE=1`): validation is simulated deterministically so tests run, and is clearly labelled simulated.

**Audit.** Each transition writes a `moderation_logs` row (`Moderation_log`: staff id, order id, action `refund_started | refunded | refund_aborted`, note with reference/amount/reason, truncated to 255) **inside the same transaction** as the status change, so there is never a state change without an audit row. No-op repeats write nothing.

### 1.5 Recovery procedure for orders left in `refund_pending`
`refund_pending` is always safe: not claimable, no stock held, no fulfilment possible. It costs only delay. Who: staff with `orders.refund`.
1. Find them: admin orders list filtered by status "Refund in progress". The order page shows who started it and when (from the audit log).
2. Check Paystack for a refund against the order's transaction reference.
3. Outcome A, refund exists: use **Record refund** with the Paystack reference. It is validated (1.4) then the order becomes `refunded`.
4. Outcome B, no refund exists (the Paystack call failed): use **Return to review** with a reason. The app re-checks Paystack; if it finds no refund the order returns to `payment_review` and an `refund_aborted` audit row is written. Staff may then retry Begin.
5. Outcome C, cannot tell (Paystack unreachable, ambiguous): do nothing; the order stays in `refund_pending`. Retry later.
6. Never edit the database by hand. If unavoidable, add a `Moderation_log` note explaining it.
7. Visibility: the existing housekeeping cron job will `error_log` a greppable line `REFUND_PENDING_STALE` for orders in `refund_pending` longer than 1 hour so none is silently forgotten.

## 2. BNPL wallet recovery (approved smaller approach)

### 2.1 Stop the fall-through
In `Bnpl_pay`, only a failure of `Wallet_debit` itself may fall through to saved-card / Paystack redirect. Once the debit has returned successfully, no other payment method is ever attempted for any later error. Instead: run recovery once immediately, and if still unresolved, return a "payment received, being finalised" outcome to the customer.

### 2.2 `Bnpl_recoverStuck()` (idempotent reconciler) for the two stuck states
- **R1:** first instalment `paid`, plan `pending`, order not paid. Action: call `Bnpl_activate`. Outcomes: released (plan active); stock/cancel shortage -> `Bnpl_cancelUnreleasable` (plan cancelled, instalment `refunded`, wallet credited once under fixed reference `REFUND-<attempt ref>`); any other error -> no state change, logged, retried next run.
- **R2:** wallet debited (a successful `debit` row for the attempt reference) but instalment not recorded paid. Action: `Bnpl_settle($instalment,'wallet',$ref)` then R1.
- Not covered: a card charged at Paystack but never recorded (needs a Paystack webhook; out of Stage 2A scope, noted as a limitation).

### 2.3 Schedule
Run immediately after the failure, and via a new cron job every **5 minutes** with a **2-minute settle window** (only rows older than 2 minutes are touched so an in-flight request is not raced). Dependency [Code]: the README expects `cron.php` to run every minute from system cron; if a deployment runs it less often, recovery is correspondingly slower. The deployment must confirm this.

### 2.4 No duplicate charges, instalments or refunds [Code design]
Overlapping runs and callback retries are safe because every step is conditional: order claim (`status IN claimable`), plan `pending -> active`, plan cancel claim, instalment `paid` marker, and the fixed `REFUND-<attempt ref>` wallet reference (unique, so a second refund attempt cannot insert). Recovery never initiates a new charge.

### 2.5 Logging unresolved failures
`error_log` line `BNPL_RECOVERY_FAILED` with plan id, instalment id, order ref, attempt ref and error, plus a throttled `Moderation_log` row per plan (at most one per hour) so it is visible in the back office.

## 3. Test plan
All on SQLite via `php tests/run.php`-style tests; raw output reported. MySQL: **unverified by me** unless a scratch MySQL DB is provided.
- Refund: begin twice; begin vs callback; complete vs abort concurrently (parallel processes); replay of `/checkout/callback` after `refund_pending` and `refunded`; cancel blocked on held orders; refunded order cannot be moved by fulfilment; reference rejected when malformed, reused across orders, wrong amount/currency; abort refused when Paystack check errors; audit row exists for each transition and none for no-ops; `orders.refund` enforced (staff without it denied).
- BNPL: failure injected once during activation after a successful wallet debit -> no card charge attempted, recovery activates; injected failure with stock gone -> single refund; debit succeeded but settle failed (R2); two recovery runs in parallel -> one instalment record, one refund; settle-window respected; unresolved failure is logged.
- Whole existing suite must stay green (PR #5 baseline: 202 passed on SQLite, my run).

## 4. Known limitations that remain
- MySQL behaviour (deadlocks, lock timeouts, rowCount semantics) unverified by me.
- Paystack refund endpoints are from documentation, not yet exercised in a sandbox.
- Card payments not recorded locally need a webhook (out of scope).
- Merchant stale-stock overwrite and raw SQL text in the callback flash message are pre-existing, outside this scope, left alone unless you say otherwise.

## 5. Decisions needed from you
1. Add nullable unique `orders.refund_reference` column (recommended), or audit-log-only?
2. `orders.refund` will also be held by `admin` because the sync grants every permission to `admin`. Accept, or require a change to that rule?
3. Stale `refund_pending` threshold of 1 hour acceptable?
4. Confirm the deployment runs `cron.php` every minute.

Approve this design (with answers to the four decisions) and I will implement on a new branch from `31ef5ba`.
