<?php

// Buy now pay later. An order is released against a plan that splits the total
// into a number of intervals, each with the date its payment is expected. The
// customer picks how many from what the back office offers; the first payment is
// taken while they are at the checkout, and the rest are collected later by the
// scheduled job, from the wallet when it can cover the amount and from the
// customer's saved card when it cannot.

function Bnpl_settings()
{
    $config = load_config('bnpl');

    // A plan of one payment is not a plan, and a run away number of them is
    // almost always a typo in the settings page rather than an offer.
    $maximum = (int) ($config['intervals'] ?? 3);
    if ($maximum < 2) {
        $maximum = 2;
    }
    if ($maximum > 24) {
        $maximum = 24;
    }

    $intervalDays = (int) ($config['interval_days'] ?? 30);
    if ($intervalDays < 1) {
        $intervalDays = 1;
    }

    $maxAttempts = (int) ($config['max_attempts'] ?? 3);
    if ($maxAttempts < 1) {
        $maxAttempts = 1;
    }

    return [
        'enabled' => !empty($config['enabled']),
        // The setting is a ceiling rather than the split itself: the customer
        // chooses from the offers below, and none of them may go past it.
        'maximum_intervals' => $maximum,
        'choices' => Bnpl_parseChoices((string) ($config['interval_choices'] ?? ''), $maximum),
        'interval_days' => $intervalDays,
        'minimum_total' => (float) ($config['minimum_total'] ?? 0),
        'max_attempts' => $maxAttempts,
    ];
}

// The offers a customer may pick from, keyed by themselves so an answer off a// form can be checked without searching. Lowering the limit in the settings// quietly drops anything above it, and a list with nothing usable left in it// falls back to the limit, so the option never disappears by accident.
function Bnpl_parseChoices(string $raw, int $maximum)
{
    $choices = [];

    foreach (explode(',', $raw) as $piece) {
        $choice = (int) trim($piece);

        if ($choice < 2 || $choice > $maximum) {
            continue;
        }

        $choices[$choice] = $choice;
    }

    ksort($choices);

    return empty($choices) ? [$maximum => $maximum] : $choices;
}

function Bnpl_choices()
{
    $settings = Bnpl_settings();

    return $settings['choices'];
}

// What the customer gets if they say nothing: the fewest payments on offer,// which is the least credit the platform has to carry.
function Bnpl_defaultChoice()
{
    $choices = Bnpl_choices();

    return (int) reset($choices);
}

function Bnpl_allows(int $intervals)
{
    $choices = Bnpl_choices();

    return isset($choices[$intervals]);
}

function Bnpl_choicesSentence()
{
    $choices = array_values(Bnpl_choices());

    if (count($choices) == 1) {
        return (string) $choices[0];
    }

    $last = array_pop($choices);

    return implode(', ', $choices) . ' or ' . $last;
}

function Bnpl_enabled()
{
    $settings = Bnpl_settings();
    return $settings['enabled'];
}

function Bnpl_minimumTotal()
{
    $settings = Bnpl_settings();
    return $settings['minimum_total'];
}

function Bnpl_eligible(float $total)
{
    $settings = Bnpl_settings();

    return $settings['enabled'] && $total > 0 && $total >= $settings['minimum_total'];
}

// $intervals is what the customer asked for, and nothing but an offer they// were actually shown is accepted: the number arrives from a form.
function Bnpl_guard(float $total, int $intervals = 0)
{
    $settings = Bnpl_settings();

    if (!$settings['enabled']) {
        throw new Exception("Paying in instalments is not available at the moment");
    }

    if ($total < $settings['minimum_total']) {
        throw new Exception("Instalments are for orders of " . format_money($settings['minimum_total']) . " and above");
    }

    if ($intervals > 0 && !Bnpl_allows($intervals)) {
        throw new Exception("Choose how many payments you want: " . Bnpl_choicesSentence());
    }

    return true;
}

// Works the plan out in whole minor units so the parts always add back up to// the total, with any odd remainder carried by the payment made today.// Modules get the finished plan through BnplScheduleFilter before it counts.//// $intervals is the customer's choice; left at zero it falls to the smallest// offer, so a form that never asked still produces a plan.
function Bnpl_schedule(float $total, int $intervals = 0, string $startAt = '', int $payDay = 0)
{
    $settings = Bnpl_settings();
    $intervals = $intervals < 1 ? Bnpl_defaultChoice() : $intervals;

    if (!Bnpl_allows($intervals)) {
        throw new Exception("Instalments are not offered over " . $intervals . " payments");
    }

    $intervalDays = $settings['interval_days'];
    $startAt = $startAt === '' ? date('Y-m-d H:i:s') : $startAt;

    $units = (int) round($total * 100);
    $share = intdiv($units, $intervals);
    $remainder = $units - ($share * $intervals);

    $installments = [];
    for ($position = 1; $position <= $intervals; $position++) {
        $amount = $position == 1 ? $share + $remainder : $share;

        $installments[] = [
            'position' => $position,
            'amount' => round($amount / 100, 2),
            // Today's payment, then one on each pay day after it.
            'due_at' => $payDay > 0 && $position > 1
                ? PayLater_payDate($startAt, $payDay, $position - 1)
                : Bnpl_dueDate($startAt, ($position - 1) * $intervalDays),
        ];
    }

    $filter = apply_filter(new BnplScheduleFilter($total, $intervals, $intervalDays, $installments));
    $installments = $filter->installments;

    if (empty($installments)) {
        throw new Exception("This order cannot be split into instalments");
    }

    usort($installments, function ($first, $second) {
        return (int) $first['position'] - (int) $second['position'];
    });

    // A module is free to reshape the plan but not to change what is owed.
    if (abs($filter->total() - $total) > 0.01) {
        throw new Exception("The instalment plan does not add up to the order total");
    }

    return $installments;
}

// What each offer would actually come to. The checkout puts these figures on// the choices, so the customer picks between two amounts rather than between// two numbers and has to work the rest out themselves.
function Bnpl_previews(float $total)
{
    if (!Bnpl_eligible($total)) {
        return [];
    }

    $previews = [];

    foreach (Bnpl_choices() as $choice) {
        try {
            $schedule = Bnpl_schedule($total, $choice);
        } catch (Exception $e) {
            // An offer that cannot be worked out is simply not made.
            continue;
        }

        $previews[$choice] = [
            'intervals' => $choice,
            'count' => count($schedule),
            'first' => (float) $schedule[0]['amount'],
            'later' => (float) $schedule[count($schedule) - 1]['amount'],
            'last_due_at' => $schedule[count($schedule) - 1]['due_at'],
        ];
    }

    return $previews;
}

function Bnpl_dueDate(string $startAt, int $days)
{
    if ($days < 1) {
        return $startAt;
    }

    return date('Y-m-d H:i:s', strtotime($startAt . ' +' . $days . ' days'));
}

// Written before a penny moves, so the schedule survives the customer closing// the browser on the payment page. The plan stays 'pending' until the first// payment clears, which is what keeps the order from being released early.
function Bnpl_start(int $orderId, int $userId, float $total, int $intervals = 0)
{
    if ($userId < 1) {
        throw new Exception("Instalments need an account");
    }

    Bnpl_guard($total, $intervals);

    if (Bnpl_planForOrder($orderId) !== null) {
        throw new Exception("That order already has an instalment plan");
    }

    $settings = Bnpl_settings();
    $intervals = $intervals < 1 ? Bnpl_defaultChoice() : $intervals;
    $reference = new PaymentReference(generate_reference('BNPL'));
    $now = date('Y-m-d H:i:s');

    $opened = db_begin_transaction();
    try {
        // Holding the customer's row makes two checkouts take turns, so both
        // cannot be measured against the same unused limit.
        db_query("UPDATE users SET wallet_balance = wallet_balance WHERE id = ?", [$userId]);
        PayLater_guard($userId, $total, $intervals);
        $profile = PayLater_findByUser($userId);
        $schedule = Bnpl_schedule($total, $intervals, '', (int) $profile['pay_day']);
        Bnpl_cancelUnstarted($userId);

        db_query(
            "INSERT INTO bnpl_plans (order_id, user_id, reference, total, intervals, interval_days, status, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [$orderId, $userId, $reference->value(), $total, count($schedule), $settings['interval_days'], 'pending', $now]
        );

        $planId = (int) db_insert_id();

        foreach ($schedule as $installment) {
            db_query(
                "INSERT INTO bnpl_installments (plan_id, position, amount, due_at, status, channel, reference,"
                    . " attempts, last_error, paid_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $planId,
                    (int) $installment['position'],
                    (float) $installment['amount'],
                    $installment['due_at'],
                    'pending',
                    '',
                    Bnpl_installmentReference($reference->value(), (int) $installment['position']),
                    0,
                    '',
                    null,
                    $now,
                ]
            );
        }

        if ($opened) {
            db_commit();
        }
    } catch (Exception $e) {
        if ($opened) {
            db_rollback();
        }
        throw $e;
    }

    do_action(new BnplPlanStartedHook($planId, $orderId, $userId, $reference->value(), $total, count($schedule)));

    return Bnpl_findPlan($planId);
}

// The payment due today, taken with the customer still at the checkout. They// are here, so a card can be asked for when nothing on file covers it.
function Bnpl_collectFirst(array $plan)
{
    $installment = Bnpl_firstUnpaid((int) $plan['id']);

    if ($installment === null) {
        throw new Exception("This plan has nothing left to pay");
    }

    return Bnpl_pay($installment, true);
}

// Takes one instalment. The wallet comes first because that money is already// the customer's to spend here; a saved card is only reached for when the// balance falls short. $allowRedirect is true only when the customer is at// the browser and can approve a payment themselves.
function Bnpl_pay(array $installment, bool $allowRedirect = false)
{
    $plan = Bnpl_findPlan((int) $installment['plan_id']);

    if ($plan === null) {
        throw new Exception("That instalment is not on record");
    }

    if ($installment['status'] == 'paid') {
        return [
            'status' => 'paid',
            'channel' => $installment['channel'],
            'installment' => $installment,
            'plan' => $plan,
        ];
    }

    if ($plan['status'] == 'settled') {
        throw new Exception("That plan is already settled");
    }

    if ($plan['status'] == 'cancelled') {
        throw new Exception("That plan was cancelled. Place the order again.");
    }

    // Starting a plan is taking on credit, however long it has been waiting.
    if ($plan['status'] == 'pending') {
        PayLater_guard((int) $plan['user_id'], (float) $plan['total'], (int) $plan['intervals']);
    }

    $installment = Bnpl_claim($installment);

    if ($installment === null) {
        // Another run took this one between the read and the write.
        throw new Exception("That instalment is already being collected, give it a moment");
    }

    $userId = (int) $plan['user_id'];
    $amount = new PositiveMoney((float) $installment['amount']);
    $reference = new PaymentReference(
        Bnpl_attemptReference($installment['reference'], (int) $installment['attempts'])
    );
    $reason = '';

    if (Wallet_balance($userId) >= $amount->value()) {
        try {
            Wallet_debit(
                $userId,
                $amount,
                $reference
            );

            return Bnpl_settle($installment, 'wallet', $reference->value());
        } catch (Exception $e) {
            // A balance can move between the check and the debit, so a short
            // wallet falls through to the card rather than ending the attempt.
            $reason = $e->getMessage();
        }
    }

    $card = PaymentAuthorization_active($userId);

    if ($card !== null) {
        try {
            $charge = Paystack_chargeAuthorization(
                $card['authorization_code'],
                new Email($card['email']),
                $amount,
                $reference
            );

            if (!empty($charge['success'])) {
                return Bnpl_settle($installment, 'paystack', $reference->value());
            }

            $reason = (string) ($charge['message'] ?? 'The saved card was declined');
        } catch (Exception $e) {
            $reason = $e->getMessage();
        }
    } elseif ($reason === '') {
        $reason = 'There is no saved card to charge';
    }

    if ($allowRedirect) {
        return Bnpl_startPaystackPayment($plan, $installment, $reference);
    }

    return Bnpl_fail($installment, $reason);
}

// Marks the attempt before taking any money, and refuses to do so twice, so// two runs of the job overlapping cannot charge the same instalment twice.// One the job gave up on can still be claimed: that is the customer paying it// off themselves.
function Bnpl_claim(array $installment)
{
    $attempts = (int) $installment['attempts'];

    $statement = db_query(
        "UPDATE bnpl_installments SET attempts = ?, attempted_at = ? WHERE id = ? AND status <> ? AND attempts = ?",
        [$attempts + 1, date('Y-m-d H:i:s'), (int) $installment['id'], 'paid', $attempts]
    );

    if ($statement->rowCount() < 1) {
        return null;
    }

    return Bnpl_findInstallment((int) $installment['id']);
}

// Sends the customer to Paystack for a payment they approve themselves. The// card they use comes back with the verification and is kept, which is what// lets the rest of the plan be collected without them.
function Bnpl_startPaystackPayment(array $plan, array $installment, PaymentReference $reference)
{
    $account = User_findById((int) $plan['user_id']);

    if ($account === null) {
        throw new Exception("That account is not on record");
    }

    $authorizationUrl = Paystack_initialize(
        Paystack_email((string) $account['email'], $account['phone']),
        new PositiveMoney((float) $installment['amount']),
        $reference,
        url('/bnpl/callback')
    );

    return [
        'status' => 'redirect',
        'url' => $authorizationUrl,
        'reference' => $reference->value(),
        'installment' => $installment,
        'plan' => $plan,
    ];
}

// Back from Paystack. The reference carries the attempt it was started for,// so the instalment it belongs to is read straight off it.
function Bnpl_confirmPaystackPayment(PaymentReference $reference)
{
    $installment = Bnpl_findInstallmentByReference(
        new PaymentReference(Bnpl_baseReference($reference->value()))
    );

    if ($installment === null) {
        throw new Exception("That payment reference is not on record");
    }

    $plan = Bnpl_findPlan((int) $installment['plan_id']);

    if ($plan === null) {
        throw new Exception("That payment reference is not on record");
    }

    if ($installment['status'] == 'paid') {
        // A callback that stopped part way (a crash, a lock timeout) can leave the
        // first payment recorded with its plan never released. Delivering the
        // callback again finishes that: releasing is safe to repeat, because the
        // order claim and the plan claim each succeed only once.
        if ($plan['status'] == 'pending') {
            $plan = Bnpl_activate($plan);

            if ($plan['status'] == 'cancelled') {
                return Bnpl_unreleasedResult(Bnpl_findInstallment((int) $installment['id']), $plan);
            }

            $installment = Bnpl_findInstallment((int) $installment['id']);
        }

        return [
            'status' => 'paid',
            'channel' => $installment['channel'],
            'installment' => $installment,
            'plan' => $plan,
        ];
    }

    $payment = Paystack_verify($reference);

    if (empty($payment['success']) && $plan['status'] == 'cancelled') {
        return ['status' => 'failed', 'reason' => 'That payment was not completed', 'installment' => $installment, 'plan' => $plan];
    }

    if (empty($payment['success'])) {
        return Bnpl_fail($installment, 'That payment was not completed');
    }

    // A simulated verification reports no amount, so only a real figure is checked.
    if ($payment['amount'] > 0 && $payment['amount'] + 0.01 < (float) $installment['amount']) {
        return Bnpl_fail($installment, 'The amount paid is less than the instalment');
    }

    $account = User_findById((int) $plan['user_id']);

    // Keeping the card must never stop a paid instalment being recorded.
    if ($account !== null && !empty($payment['authorization'])) {
        try {
            PaymentAuthorization_remember((int) $plan['user_id'], Paystack_email((string) $account['email'], $account['phone']), $payment['authorization']);
        } catch (Exception $e) {
            error_log("Card for plan {$plan['id']} could not be kept: " . $e->getMessage());
        }
    }

    return Bnpl_settle($installment, 'paystack', $reference->value());
}

function Bnpl_settle(array $installment, string $channel, string $paymentReference = '')
{
    $now = date('Y-m-d H:i:s');
    $plan = Bnpl_findPlan((int) $installment['plan_id']);

    // Another checkout can drop an unstarted plan while its payment is going
    // through. Both take the customer's row, so one of them sees the other.
    $opened = db_begin_transaction();
    try {
        db_query("UPDATE users SET wallet_balance = wallet_balance WHERE id = ?", [(int) $plan['user_id']]);
        $statement = db_query(
            "UPDATE bnpl_installments SET status = ?, channel = ?, paid_at = ?, last_error = ?"
                . " WHERE id = ? AND status <> ?"
                . " AND EXISTS (SELECT 1 FROM bnpl_plans WHERE bnpl_plans.id = bnpl_installments.plan_id AND bnpl_plans.status <> ?)",
            ['paid', $channel, $now, '', (int) $installment['id'], 'paid', 'cancelled']
        );
        $recorded = $statement->rowCount() > 0;

        if ($opened) {
            db_commit();
        }
    } catch (Exception $e) {
        if ($opened) {
            db_rollback();
        }
        throw $e;
    }

    $plan = Bnpl_findPlan((int) $installment['plan_id']);

    if (!$recorded && $plan['status'] == 'cancelled') {
        return Bnpl_refundCancelled(
            $installment,
            $plan,
            $paymentReference !== ''
                ? $paymentReference
                : Bnpl_attemptReference($installment['reference'], (int) $installment['attempts'])
        );
    }

    $installment = Bnpl_findInstallment((int) $installment['id']);
    $plan = Bnpl_findPlan((int) $installment['plan_id']);

    do_action(new BnplInstallmentPaidHook(
        (int) $installment['id'],
        (int) $plan['id'],
        (int) $plan['user_id'],
        (int) $installment['position'],
        (float) $installment['amount'],
        $channel,
        $installment['reference']
    ));

    $plan = Bnpl_activate($plan);

    if ($plan['status'] == 'cancelled') {
        return Bnpl_unreleasedResult(Bnpl_findInstallment((int) $installment['id']), $plan);
    }

    $plan = Bnpl_revive($plan);
    $plan = Bnpl_settleWhenComplete($plan);

    return [
        'status' => 'paid',
        'channel' => $channel,
        'installment' => $installment,
        'plan' => $plan,
    ];
}

function Bnpl_fail(array $installment, string $reason)
{
    $settings = Bnpl_settings();
    $attempts = (int) $installment['attempts'];
    $exhausted = $attempts >= $settings['max_attempts'];

    db_query(
        "UPDATE bnpl_installments SET status = ?, last_error = ? WHERE id = ? AND status <> ?",
        [$exhausted ? 'failed' : 'pending', substr($reason, 0, 255), (int) $installment['id'], 'paid']
    );

    $installment = Bnpl_findInstallment((int) $installment['id']);
    $plan = Bnpl_findPlan((int) $installment['plan_id']);

    do_action(new BnplInstallmentFailedHook(
        (int) $installment['id'],
        (int) $plan['id'],
        (int) $plan['user_id'],
        (int) $installment['position'],
        (float) $installment['amount'],
        $attempts,
        $exhausted,
        $reason
    ));

    if ($exhausted) {
        $plan = Bnpl_markDefaulted($plan, $reason);
    }

    return [
        'status' => 'failed',
        'reason' => $reason,
        'installment' => $installment,
        'plan' => $plan,
    ];
}

// The first payment to clear is what releases the order. Everything after it// is collected against goods the customer already has, which is the whole// point of the arrangement.
function Bnpl_activate(array $plan)
{
    if ($plan['status'] != 'pending') {
        return $plan;
    }

    $row = Order_findById((int) $plan['order_id']);

    // Releasing the order and activating the plan happen together, and the order
    // goes first: a plan only becomes active (and collectable) once its order has
    // really been released, so a stock shortage can never leave an active plan
    // behind.
    $opened = db_begin_transaction();
    try {
        if ($row !== null && $row['status'] != 'paid') {
            Order_markPaid(new PaymentReference($row['reference']));
        }

        db_query("UPDATE bnpl_plans SET status = ? WHERE id = ? AND status = ?", ['active', (int) $plan['id'], 'pending']);

        if ($opened) {
            db_commit();
        }
    } catch (Exception $e) {
        if ($opened) {
            db_rollback();
        }

        $code = $e->getCode();

        if ($row !== null && ($code == Order_stockShortageCode() || $code == Order_cancelledCode())) {
            return Bnpl_cancelUnreleasable($plan, $row);
        }

        throw $e;
    }

    return Bnpl_findPlan((int) $plan['id']);
}

function Bnpl_unreleasedResult(array $installment, array $plan)
{
    return [
        'status' => 'failed',
        'reason' => 'Something in your order sold out or was cancelled while your payment was being confirmed, so the order was not placed. Your payment is now in your wallet.',
        'installment' => $installment,
        'plan' => $plan,
    ];
}

// The first instalment cleared but the order cannot be released: the goods sold
// out or the order was cancelled. Nothing is shipped, so the plan is cancelled
// (the job only collects active plans) and what was paid goes back to the
// customer's wallet. The plan change is the claim, so the refund happens once; it
// uses the reference Bnpl_refundCancelled uses, so a repeated callback for the
// same payment finds it already credited. The instalment is marked refunded so it
// never reads as paid again.
function Bnpl_cancelUnreleasable(array $plan, array $order)
{
    $opened = db_begin_transaction();
    try {
        // The customer's row first, as Bnpl_settle and Bnpl_cancelPlan take it, so
        // this never waits on the plan while a settle waits on the wallet.
        db_query("UPDATE users SET wallet_balance = wallet_balance WHERE id = ?", [(int) $plan['user_id']]);

        $cancelled = db_query(
            "UPDATE bnpl_plans SET status = ? WHERE id = ? AND status IN (?, ?)",
            ['cancelled', (int) $plan['id'], 'pending', 'active']
        )->rowCount() === 1;

        if ($cancelled) {
            foreach (Bnpl_installments((int) $plan['id']) as $installment) {
                if ($installment['status'] != 'paid') {
                    continue;
                }

                Wallet_credit(
                    (int) $plan['user_id'],
                    new PositiveMoney((float) $installment['amount']),
                    new PaymentReference('REFUND-' . Bnpl_attemptReference($installment['reference'], (int) $installment['attempts'])),
                    'refund'
                );

                db_query("UPDATE bnpl_installments SET status = ? WHERE id = ? AND status = ?", ['refunded', (int) $installment['id'], 'paid']);
            }

            Order_markFailed(new PaymentReference($order['reference']));
        }

        if ($opened) {
            db_commit();
        }
    } catch (Exception $e) {
        if ($opened) {
            db_rollback();
        }
        throw $e;
    }

    return Bnpl_findPlan((int) $plan['id']);
}

function Bnpl_revive(array $plan)
{
    if ($plan['status'] != 'defaulted' || Bnpl_outstanding((int) $plan['id']) <= 0.009) {
        return $plan;
    }

    db_query("UPDATE bnpl_plans SET status = ? WHERE id = ? AND status = ?", ['active', (int) $plan['id'], 'defaulted']);

    // Whatever the job gave up on is owed again, on the date it always was.
    db_query(
        "UPDATE bnpl_installments SET status = ?, attempts = ? WHERE plan_id = ? AND status = ?",
        ['pending', 0, (int) $plan['id'], 'failed']
    );

    return Bnpl_findPlan((int) $plan['id']);
}

function Bnpl_settleWhenComplete(array $plan)
{
    if ($plan['status'] == 'settled') {
        return $plan;
    }

    if (Bnpl_outstanding((int) $plan['id']) > 0.009) {
        return $plan;
    }

    db_query("UPDATE bnpl_plans SET status = ? WHERE id = ?", ['settled', (int) $plan['id']]);

    do_action(new BnplPlanSettledHook(
        (int) $plan['id'],
        (int) $plan['order_id'],
        (int) $plan['user_id'],
        $plan['reference'],
        (float) $plan['total']
    ));

    return Bnpl_findPlan((int) $plan['id']);
}

function Bnpl_markDefaulted(array $plan, string $reason)
{
    if (in_array($plan['status'], ['defaulted', 'settled', 'cancelled'], true)) {
        return $plan;
    }

    db_query("UPDATE bnpl_plans SET status = ? WHERE id = ?", ['defaulted', (int) $plan['id']]);

    do_action(new BnplPlanDefaultedHook(
        (int) $plan['id'],
        (int) $plan['order_id'],
        (int) $plan['user_id'],
        $plan['reference'],
        Bnpl_outstanding((int) $plan['id']),
        $reason
    ));

    return Bnpl_findPlan((int) $plan['id']);
}

// What the scheduled job runs. Only plans whose first payment has cleared are// collected against, so an abandoned checkout is never charged.
function Bnpl_collectDue(int $limit = 50)
{
    $processed = 0;

    foreach (Bnpl_due(date('Y-m-d H:i:s'), $limit) as $installment) {
        try {
            Bnpl_pay($installment, false);
        } catch (Exception $e) {
            // One unhappy instalment must not stop the rest of the run.
            error_log("BNPL instalment {$installment['id']} could not be collected: " . $e->getMessage());
        }

        $processed++;
    }

    return $processed;
}

function Bnpl_due(string $now, int $limit = 50)
{
    $limit = (int) $limit;

    return db_fetch_all(
        "SELECT bnpl_installments.* FROM bnpl_installments"
            . " JOIN bnpl_plans ON bnpl_plans.id = bnpl_installments.plan_id"
            . " WHERE bnpl_installments.status = ? AND bnpl_installments.due_at <= ? AND bnpl_plans.status = ?"
            // A salary can land late, so a failed try waits a day for the next.
            . " AND (bnpl_installments.attempted_at IS NULL OR bnpl_installments.attempted_at <= ?)"
            . " ORDER BY bnpl_installments.due_at ASC, bnpl_installments.id ASC LIMIT {$limit}",
        ['pending', $now, 'active', date('Y-m-d H:i:s', strtotime($now . ' -23 hours'))]
    );
}

function Bnpl_countDue(string $now = '')
{
    $now = $now === '' ? date('Y-m-d H:i:s') : $now;

    return db_count(
        "SELECT bnpl_installments.id FROM bnpl_installments"
            . " JOIN bnpl_plans ON bnpl_plans.id = bnpl_installments.plan_id"
            . " WHERE bnpl_installments.status = ? AND bnpl_installments.due_at <= ? AND bnpl_plans.status = ?",
        ['pending', $now, 'active']
    );
}

function Bnpl_findPlan(int $id)
{
    return db_fetch("SELECT * FROM bnpl_plans WHERE id = ?", [$id]);
}

function Bnpl_planForOrder(int $orderId)
{
    return db_fetch("SELECT * FROM bnpl_plans WHERE order_id = ?", [$orderId]);
}

function Bnpl_planByReference(PaymentReference $reference)
{
    return db_fetch("SELECT * FROM bnpl_plans WHERE reference = ?", [$reference->value()]);
}

function Bnpl_installments(int $planId)
{
    return db_fetch_all(
        "SELECT * FROM bnpl_installments WHERE plan_id = ? ORDER BY position ASC",
        [$planId]
    );
}

function Bnpl_findInstallment(int $id)
{
    return db_fetch("SELECT * FROM bnpl_installments WHERE id = ?", [$id]);
}

function Bnpl_findInstallmentByReference(PaymentReference $reference)
{
    return db_fetch("SELECT * FROM bnpl_installments WHERE reference = ?", [$reference->value()]);
}

function Bnpl_firstUnpaid(int $planId)
{
    return db_fetch(
        "SELECT * FROM bnpl_installments WHERE plan_id = ? AND status <> ? ORDER BY position ASC LIMIT 1",
        [$planId, 'paid']
    );
}

function Bnpl_outstanding(int $planId)
{
    return (float) db_sum(
        "SELECT * FROM bnpl_installments WHERE plan_id = ? AND status <> ?",
        'amount',
        [$planId, 'paid']
    );
}

function Bnpl_nextDue(int $planId)
{
    return db_fetch(
        "SELECT * FROM bnpl_installments WHERE plan_id = ? AND status = ? ORDER BY due_at ASC LIMIT 1",
        [$planId, 'pending']
    );
}

// Plans with the figures the customer's page needs, so the module does not// have to add them up itself.
function Bnpl_forUser(int $userId)
{
    $plans = db_fetch_all("SELECT * FROM bnpl_plans WHERE user_id = ? ORDER BY id DESC", [$userId]);
    foreach ($plans as $index => $plan) {
        $plans[$index]['installments'] = Bnpl_installments((int) $plan['id']);
        $plans[$index]['outstanding'] = Bnpl_outstanding((int) $plan['id']);
        $plans[$index]['next'] = Bnpl_nextDue((int) $plan['id']);
        $plans[$index]['order'] = Order_findById((int) $plan['order_id']);
    }

    return $plans;
}

function Bnpl_adminList(string $status = '', int $limit = 100)
{
    $limit = (int) $limit;
    $sql = "SELECT bnpl_plans.*, users.name AS customer_name, COALESCE(users.email, users.phone) AS customer_email,"
        . " orders.reference AS order_reference FROM bnpl_plans"
        . " JOIN users ON users.id = bnpl_plans.user_id"
        . " LEFT JOIN orders ON orders.id = bnpl_plans.order_id";
    $params = [];

    if ($status !== '') {
        $sql .= " WHERE bnpl_plans.status = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY bnpl_plans.id DESC LIMIT {$limit}";

    $plans = db_fetch_all($sql, $params);

    foreach ($plans as $index => $plan) {
        $plans[$index]['outstanding'] = Bnpl_outstanding((int) $plan['id']);
        $plans[$index]['next'] = Bnpl_nextDue((int) $plan['id']);
    }

    return $plans;
}

function Bnpl_statuses()
{
    return [
        'pending' => 'Awaiting first payment',
        'active' => 'Paying',
        'settled' => 'Settled',
        'defaulted' => 'Defaulted',
        'cancelled' => 'Cancelled',
    ];
}

function Bnpl_counts()
{
    $counts = [];
    foreach (array_keys(Bnpl_statuses()) as $status) {
        $counts[$status] = db_count("SELECT * FROM bnpl_plans WHERE status = ?", [$status]);
    }

    return $counts;
}

function Bnpl_installmentReference(string $planReference, int $position)
{
    return $planReference . '-I' . $position;
}

// Each attempt goes to the gateway under its own reference, because Paystack// refuses one it has already seen and a retry would be rejected before it// ever reached the card.
function Bnpl_attemptReference(string $installmentReference, int $attempt)
{
    return $installmentReference . '-' . $attempt;
}

function Bnpl_baseReference(string $attemptReference)
{
    $separator = strrpos($attemptReference, '-');

    return $separator === false ? $attemptReference : substr($attemptReference, 0, $separator);
}

// Money that arrives for a dropped plan goes to the customer's wallet.
function Bnpl_refundCancelled(array $installment, array $plan, string $paymentReference)
{
    Wallet_credit(
        (int) $plan['user_id'],
        new PositiveMoney((float) $installment['amount']),
        new PaymentReference('REFUND-' . $paymentReference),
        'refund'
    );

    return [
        'status' => 'failed',
        'reason' => 'That order was cancelled, so your payment is now in your wallet',
        'installment' => $installment,
        'plan' => $plan,
    ];
}

// A plan whose first payment never cleared is dropped, along with its order.
function Bnpl_cancelPlan(array $plan)
{
    $statement = db_query(
        "UPDATE bnpl_plans SET status = ? WHERE id = ? AND status = ?"
            . " AND NOT EXISTS (SELECT 1 FROM bnpl_installments WHERE bnpl_installments.plan_id = bnpl_plans.id AND bnpl_installments.status = ?)",
        ['cancelled', (int) $plan['id'], 'pending', 'paid']
    );

    if ($statement->rowCount() < 1) {
        return;
    }

    $order = Order_findById((int) $plan['order_id']);

    if ($order !== null) {
        Order_markFailed(new PaymentReference($order['reference']));
    }
}

function Bnpl_cancelUnstarted(int $userId)
{
    foreach (db_fetch_all("SELECT * FROM bnpl_plans WHERE user_id = ? AND status = ?", [$userId, 'pending']) as $plan) {
        Bnpl_cancelPlan($plan);
    }
}
