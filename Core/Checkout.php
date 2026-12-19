<?php

// Modules decide what can be offered, so the wallet only appears when// something has contributed it for the current visitor. The total goes with// the question, because an option like instalments only applies above a figure.
function Checkout_methods(float $total = 0.0)
{
    return apply_filter(new PaymentMethodFilter([], $total));
}

function Checkout_summary()
{
    $items = Cart_items();
    $subtotal = 0.0;
    foreach ($items as $item) {
        $subtotal = $subtotal + $item['subtotal'];
    }

    $filter = apply_filter(new OrderTotalFilter($subtotal));

    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'adjustments' => $filter->adjustments,
        'total' => $filter->total,
    ];
}

// $options carries the answers a payment method asked for on the checkout// form, keyed by the field names it declared through PaymentMethodFilter.
function Checkout_process(array $customer, string $paymentMethod, array $options = [])
{
    if (!empty($customer['user_id']) && User_isSeller((int) $customer['user_id'])) {
        throw new Exception("Seller accounts cannot buy");
    }

    $summary = Checkout_summary();

    if (empty($summary['items'])) {
        throw new Exception("Your cart is empty");
    }

    if (!Checkout_methods($summary['total'])->has($paymentMethod)) {
        throw new Exception("That payment option is not available on this order");
    }

    // Stock can move between filling a cart and paying for it, and so can a
    // seller's standing, so both are checked again here.
    foreach ($summary['items'] as $item) {
        $row = Product_findPublicById($item['product_id']);

        if ($row === null) {
            throw new Exception($item['name'] . " is no longer on sale");
        }

        if ((int) $row['stock'] < $item['quantity']) {
            throw new Exception($item['name'] . " does not have enough stock left");
        }
    }

    $total = $summary['total'];
    $reference = new PaymentReference(generate_reference('ORDER'));
    if ($paymentMethod == 'wallet') {
        $account = User_current();

        if ($account === null) {
            throw new Exception("Sign in to pay from your wallet");
        }

        $customer['user_id'] = (int) $account['id'];

        $opened = db_begin_transaction();
        try {
            $id = Order_place($customer, $summary['items'], $total, 'wallet', $reference);
            Wallet_debit((int) $account['id'], new PositiveMoney($total), $reference);
            Order_markPaid($reference);

            if ($opened) {
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened) {
                db_rollback();
            }
            throw $e;
        }

        Cart_clear();

        return [
            'status' => 'paid',
            'order_id' => $id,
            'reference' => $reference->value(),
            'total' => $total,
        ];
    }

    // Instalments release the order against a plan rather than a payment for
    // the whole total. Only the first instalment is taken here; the rest are
    // collected on their own dates by the scheduled job.
    if ($paymentMethod == 'bnpl') {
        $account = User_current();

        if ($account === null) {
            throw new Exception("Sign in to pay in instalments");
        }

        $intervals = (int) ($options['bnpl_intervals'] ?? 0);
        $intervals = $intervals < 1 ? Bnpl_defaultChoice() : $intervals;
        Bnpl_guard($total, $intervals);
        PayLater_guard((int) $account['id'], $total, $intervals);

        $customer['user_id'] = (int) $account['id'];

        $id = Order_place($customer, $summary['items'], $total, 'bnpl', $reference);
        $plan = Bnpl_start($id, (int) $account['id'], $total, $intervals);
        $result = Bnpl_collectFirst($plan);

        if ($result['status'] == 'redirect') {
            return [
                'status' => 'redirect',
                'order_id' => $id,
                'reference' => $reference->value(),
                'total' => $total,
                'url' => $result['url'],
            ];
        }

        if ($result['status'] != 'paid') {
            Bnpl_cancelPlan($plan);
            throw new Exception($result['reason'] ?? "That first instalment could not be taken");
        }

        Cart_clear();

        return [
            'status' => 'paid',
            'order_id' => $id,
            'reference' => $reference->value(),
            'total' => (float) $result['installment']['amount'],
            'plan' => $result['plan'],
        ];
    }

    $id = Order_place($customer, $summary['items'], $total, 'paystack', $reference);

    $authorizationUrl = Paystack_initialize(
        Paystack_email((string) $customer['email'], (string) $customer['phone']),
        new PositiveMoney($total),
        $reference,
        url('/checkout/callback')
    );

    return [
        'status' => 'redirect',
        'order_id' => $id,
        'reference' => $reference->value(),
        'total' => $total,
        'url' => $authorizationUrl,
    ];
}

function Checkout_complete(PaymentReference $reference)
{
    $row = Order_findByReference($reference);

    if ($row === null) {
        throw new Exception("We could not find that order");
    }

    if ($row['status'] == 'paid') {
        return $row;
    }

    // Only a card order is confirmed by a gateway callback. A Pay later order
    // dropped with its plan, or a wallet sale, is never paid by one.
    if ($row['payment_method'] != 'paystack') {
        throw new Exception("That order is not paid for by card");
    }

    $payment = Paystack_verify($reference);

    if (!$payment['success']) {
        Order_markFailed($reference);
        throw new Exception("That payment was not completed, so the order is still unpaid");
    }

    // A simulated verification reports no amount, so only a real figure is checked.
    if ($payment['amount'] > 0 && $payment['amount'] + 0.01 < (float) $row['total']) {
        Order_markFailed($reference);
        throw new Exception("The amount paid is less than the order total");
    }

    // A card the customer let us keep is worth holding on to: it is what a
    // later instalment, or any other payment taken while they are away, is
    // charged against. A guest checkout has no account to keep it against.
    // Keeping the card is a convenience and must never stand between a customer
    // who has paid and their order: two callbacks arriving together can both try
    // to save the same card, and the loser would otherwise fail before the order
    // was confirmed.
    if ($row['user_id'] !== null && !empty($payment['authorization'])) {
        try {
            PaymentAuthorization_remember((int) $row['user_id'], Paystack_email((string) $row['email'], (string) $row['phone']), $payment['authorization']);
        } catch (Exception $e) {
            error_log("Card for order {$row['reference']} could not be kept: " . $e->getMessage());
        }
    }

    // The money has cleared, so a stock shortage or a cancelled order here is
    // not a failed payment. The order is held for review (nothing deducted,
    // shipped or confirmed) and the customer is told so. If only stock was
    // short, the same callback completes the order once stock comes back.
    try {
        $row = Order_markPaid($reference);
    } catch (Exception $e) {
        $code = $e->getCode();

        if ($code != Order_stockShortageCode() && $code != Order_cancelledCode()) {
            throw $e;
        }

        Order_holdForReview($reference, $e->getMessage());

        $why = $code == Order_cancelledCode()
            ? "this order had been cancelled, so it was not placed"
            : $e->getMessage() . ", so we could not confirm it";

        throw new Exception(
            "Your payment was received, but " . $why . ". The order is not confirmed and nothing will be shipped. It is on hold under reference "
                . $reference->value() . ". Contact support with that reference to be refunded"
                . ($code == Order_cancelledCode() ? "." : " or to have it completed when stock returns."),
            $code
        );
    }

    Cart_clear();

    return $row;
}

// Checkout page chrome: summary, methods and the signed-in account.// Flash stays off this list so an empty-cart redirect can set its own// message without take_flash() having already cleared the session.
function Checkout_CheckoutViewFilter(CheckoutViewFilter $filter)
{
    $summary = Checkout_summary();
    $filter->setSummary($summary)
        ->setMethods(Checkout_methods($summary['total'])->methods)
        ->setAccount(User_current());
}
