# Independent review: PR #5 "Stage 2A (final): stock and payment integrity"

- **Reviewed commit:** `31ef5ba` (head of `fix/stock-payment-integrity`, base `phone-login` `e608f1e`)
- **Date:** 2026-12-19
- **Method:** code reading only. No code was modified, no tests were run, and no MySQL was used by the reviewer.
- **Labels:** **[Code]** = established from reading the code. **[MySQL]** = needs a real MySQL run (or the Paystack sandbox) to confirm or refute.
- **Status of MySQL evidence:** to be supplied separately by the PR #5 author. Nothing here relies on it or repeats it.

## Summary
The core stock-claim design is sound and no flaw was found in the main path. Two financial-integrity gaps (A and C below) and several smaller issues were found.

## 1. Locking-read fix in `Order_markPaid`
Correct for the case it targets.
- **[Code]** A plain `SELECT` inside a MySQL transaction reuses the first snapshot (REPEATABLE READ), while the claim `UPDATE` sees the latest committed data. Without the fix, a loser whose snapshot predates the winner's commit would see `pending`, claim 0 rows, and wrongly throw "cannot be paid in its current state". `SELECT ... FOR UPDATE` reads the latest committed row.
- **[Code]** It only matters inside `Bnpl_activate`'s transaction. Wallet and POS sales use a fresh reference, so they always claim. In `Checkout_complete` the transaction has already committed.
- **[Code]** The manual undo branch (restore stock and status when nested in a caller's transaction) restores exactly what the call took.
- **[Code]** Stock rows are taken in `product_id` order, so carts sharing products cannot deadlock on stock. No lock-order cycle was found with the other paths.
- **[MySQL]** Confirm `rowCount()` is 1 for the claim and stock updates. PDO MySQL counts changed rows by default (`FOUND_ROWS` not set); every update here changes a value, but a zero-quantity line would break this.
- **[MySQL]** Confirm no deadlocks or lock timeouts under the stress test.

## 2. BNPL refund lock ordering and transaction recovery
**Good:** `Bnpl_cancelUnreleasable` takes the customer's row first, then the plan, matching `Bnpl_settle` and `Bnpl_cancelPlan`. The plan update is the single claim, so the refund runs once, and the wallet credit reference makes it idempotent.

**Issue A (high) [Code]: first instalment can be left paid with no recovery path.**
- `Bnpl_settle` commits the "instalment paid" record, then calls `Bnpl_activate` in a separate transaction.
- If `Bnpl_activate` throws for any reason other than stock or cancellation (deadlock, lock timeout, database error), the instalment stays `paid`, the plan `pending` and the order `pending`; the customer has been charged.
- The card callback recovers via the new redelivery branch. The wallet path (`Bnpl_collectFirst` to `Bnpl_pay`) does not: `Bnpl_firstUnpaid` skips paid instalments, the cron job only collects `active` plans, and `Bnpl_cancelPlan` refuses to cancel a plan with a paid instalment.
- **[MySQL]** How often activation fails in practice depends on lock behaviour; the code gap is real regardless.

**Issue B (low) [Code]:** `OrderPaidHook` fires inside `Bnpl_activate`'s open transaction, before the plan update and commit. If the commit fails, the "order paid" notification has already been sent for an order that rolled back.

**[Code]** No lock-order cycle found in the BNPL paths. A stress run should still confirm.

## 3. Callback redelivery
**Issue C (high) [Code]: a held order can be completed after it has been refunded.**
- `payment_review` is claimable and `/checkout/callback` is a GET with no ownership check. Anyone holding the reference can replay it, including the customer reloading the URL.
- If support refunds a held order by hand without cancelling it, a later replay can complete it once stock returns, giving the customer both the refund and the goods.
- The only block is `fulfillment_status = 'cancelled'`. `Order_updateFulfillment` does allow cancelling a non-paid order, but nothing forces that step.
- Held orders do not reserve stock, so a replay can take stock the merchant has since put back for someone else.
- **[MySQL / sandbox]** Whether Paystack still reports `success` for a refunded transaction, or `reversed`, can only be checked in the Paystack sandbox.

Other behaviour:
- **[Code]** The BNPL redelivery branch activates from database state without re-verifying with Paystack. This is safe, because an instalment only becomes `paid` after verification or a wallet debit.
- **[Code]** After a BNPL stock cancellation the instalment is `refunded`, so a replay goes through `Bnpl_refundCancelled`; its reference matches the refund already made, so it credits once.
- **[Code]** A callback that loses a race to a concurrent winner can still tell the customer "on hold" although the winner made the order paid. Only the message is wrong.

## 4. Remaining risks
- **[Code]** `CheckoutModule_callback` flashes `$e->getMessage()`. `db_query` errors include the full SQL, so a lock timeout or deadlock after a verified payment would show raw SQL to the customer. The order stays `pending` and a replay is safe.
- **[Code]** Card orders held for review get no automatic refund, while BNPL cancellations are refunded to the wallet automatically. The PR says this follows owner direction. Nothing in the admin area lists `payment_review` orders or lets staff act on them.
- **[Code]** Pre-existing and unchanged: no Paystack webhook; hooks fire before an outer transaction commits (wallet and POS); the POS code is spent before the sale transaction runs.
- **[MySQL]** Needs a run: lock waits under load, deadlock retries, real concurrent callbacks. Issues A and C additionally need failure injection or a sandbox check.

## Suggested follow-ups (not done)
1. Issue A: make wallet-path activation recoverable (for example, re-run activation when an instalment is paid and the plan is pending).
2. Issue C: require an explicit refund or cancel step so a refunded order cannot be completed later.
3. Fire the paid hook after commit.
4. Stop showing raw database errors in the callback flash.
