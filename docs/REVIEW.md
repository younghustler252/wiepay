# Code review: things to fix

Reviewed at commit 5e862de, 10 December 2026. "Confirmed" means it was
reproduced on a throwaway copy; the rest comes from reading the code.

## Do first

- [x] **App fails on Linux (confirmed).** `load_modules()` loads `Modules/*` but the folder is `modules/`.
- [x] **Wallet top-up completion (confirmed).** `Wallet_completeTopup` must only credit when it actually moves a transaction out of its unpaid state.
- [ ] **Repository contents.** `wiepay-full-project.zip` (contains a database and logs) is removed from the files; it still has to be cleared from git history.

## Money handling

- [x] Make wallet balance checks and deductions a single atomic step.
- [x] Require customer approval for counter (wallet code) sales.
- [ ] Require more than the merchant's own confirmation before a payout; skip cancelled orders.
- [ ] Add a Paystack webhook; do not treat pending transfers as complete or time-outs as failed.
- [ ] Make marking an order paid safe to run twice; handle stock running out.
- [ ] Stop an instalment being collected twice by overlapping requests.

## Accounts

- [ ] Renew the session ID at sign-in and limit sign-in attempts.
- [ ] Do not pass the plaintext password into `UserLoggedInHook`.

## Cleanup

- [ ] Delete `.rej`, `.orig`, `.patch` files and `wiepay-admin-orders-files/` after checking the admin orders change is complete.
- [ ] Add automated tests, starting with the wallet and checkout.
