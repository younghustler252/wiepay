<?php 

// Merchant payouts after goods change hands. A counter sale is already delivered
// at payment; an online order waits until the merchant marks delivery. The cash
// sits until delivered_at + hold_days (one day = 24 hours by default), then the
// cron credits the merchant's wallet.

function Settlement_settings()
{
        $config = load_config('settlement');
        $holdDays = (float) ($config['hold_days'] ?? 1);

        if ($holdDays < 0){
            $holdDays = 0.0;
        }

        $commission = (float) ($config['commission_percent'] ?? 0);

        return [
            'commission_percent' => round(min(100.0, max(0.0, $commission)), 2),
            'hold_days' => $holdDays,
        ];
    }

// due_at = delivery + hold. hold_days of 1 is twenty-four hours.
function Settlement_dueAt(string $deliveredAt)
{
        $settings = Settlement_settings();
        $seconds = (int) round($settings['hold_days'] * 24 * 60 * 60);
        $stamp = strtotime($deliveredAt);

        if ($stamp === false){
            throw new Exception("That delivery time is not valid");
        }

        return date('Y-m-d H:i:s', $stamp + $seconds);
    }

function Settlement_statuses()
{
        return [
            'pending' => 'Waiting for the hold to end',
            'settled' => 'Paid into the merchant wallet',
        ];
    }

function Settlement_findById(int $id)
{
        return db_fetch("SELECT * FROM merchant_settlements WHERE id = ?", [$id]);
    }

function Settlement_findForMerchantOrder(int $merchantId, int $orderId)
{
        return db_fetch(
            "SELECT * FROM merchant_settlements WHERE merchant_id = ? AND order_id = ?",
            [$merchantId, $orderId]
        );
    }

// Line totals for this merchant's products on the order — not tax, shipping// or service charge, which stay with the platform.
function Settlement_amountForMerchant(int $orderId, int $merchantId)
{
        $rows = db_fetch_all(
            "SELECT order_items.price, order_items.quantity FROM order_items"
            . " INNER JOIN products ON products.id = order_items.product_id"
            . " WHERE order_items.order_id = ? AND products.merchant_id = ?",
            [$orderId, $merchantId]
        );

        $amount = 0.0;
        foreach ($rows as $row){
            $amount = $amount + ((float) $row['price'] * (int) $row['quantity']);
        }

        return round($amount, 2);
    }

function Settlement_forMerchant(int $merchantId, int $limit = 50)
{
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT merchant_settlements.*, orders.reference AS order_reference,"
            . " orders.channel AS order_channel, orders.total AS order_total"
            . " FROM merchant_settlements"
            . " INNER JOIN orders ON orders.id = merchant_settlements.order_id"
            . " WHERE merchant_settlements.merchant_id = ?"
            . " ORDER BY merchant_settlements.id DESC LIMIT {$limit}",
            [$merchantId]
        );
    }

function Settlement_all(string $status = '', int $limit = 50)
{
        $limit = (int) $limit;
        $sql = "SELECT merchant_settlements.*, orders.reference AS order_reference,"
            . " orders.channel AS order_channel, merchants.business_name"
            . " FROM merchant_settlements"
            . " INNER JOIN orders ON orders.id = merchant_settlements.order_id"
            . " INNER JOIN merchants ON merchants.id = merchant_settlements.merchant_id";
        $params = [];

        if ($status !== ''){
            $sql .= " WHERE merchant_settlements.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY merchant_settlements.id DESC LIMIT {$limit}";

        return db_fetch_all($sql, $params);
    }

// Paid online orders that still need this merchant to confirm delivery.
function Settlement_awaitingDelivery(int $merchantId, int $limit = 50)
{
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT DISTINCT orders.*"
            . " FROM orders"
            . " INNER JOIN order_items ON order_items.order_id = orders.id"
            . " INNER JOIN products ON products.id = order_items.product_id"
            . " LEFT JOIN merchant_settlements ON merchant_settlements.order_id = orders.id"
            . " AND merchant_settlements.merchant_id = ?"
            . " WHERE orders.status = ? AND orders.channel = ? AND products.merchant_id = ?"
            . " AND merchant_settlements.id IS NULL"
            . " ORDER BY orders.id DESC LIMIT {$limit}",
            [$merchantId, 'paid', 'online', $merchantId]
        );
    }

// Counter sales are handed over at payment, so delivery is the paid moment.
function Settlement_scheduleFromPaidOrder(array $order)
{
        if (($order['status'] ?? '') != 'paid'){
            throw new Exception("Only a paid order can be settled");
        }

        if (($order['channel'] ?? '') != 'store'){
            throw new Exception("Online orders need delivery marked before they settle");
        }

        $merchantId = (int) ($order['merchant_id'] ?? 0);
        if ($merchantId < 1){
            throw new Exception("That counter sale has no merchant to settle");
        }

        $deliveredAt = date('Y-m-d H:i:s');

        return Settlement_schedule((int) $order['id'], $merchantId, $deliveredAt, 'store');
    }

// Merchant confirms their goods on an online order reached the customer.
function Settlement_markDelivered(int $orderId, int $merchantId, string $deliveredAt = '')
{
        $row = Order_findById($orderId);

        if ($row === null){
            throw new Exception("That order is not on record");
        }

        if ($row['status'] != 'paid'){
            throw new Exception("That order has not been paid for yet");
        }

        if (($row['channel'] ?? 'online') != 'online'){
            throw new Exception("Counter sales are settled from the payment itself");
        }

        $amount = Settlement_amountForMerchant($orderId, $merchantId);
        if ($amount <= 0){
            throw new Exception("None of your products are on that order");
        }

        if ($deliveredAt === ''){
            $deliveredAt = date('Y-m-d H:i:s');
        }

        return Settlement_schedule($orderId, $merchantId, $deliveredAt, 'online');
    }

function Settlement_schedule(int $orderId, int $merchantId, string $deliveredAt, string $channel = '')
{
        $existing = Settlement_findForMerchantOrder($merchantId, $orderId);
        if ($existing !== null){
            return $existing;
        }

        $gross = Settlement_amountForMerchant($orderId, $merchantId);
        if ($gross <= 0){
            throw new Exception("There is nothing to settle for that merchant on this order");
        }

        // The rate in force now is written on the row, so a later change does
        // not rewrite what a seller was already told they would get.
        $rate = Settlement_settings()['commission_percent'];
        $commission = round($gross * $rate / 100, 2);
        $amount = round($gross - $commission, 2);

        $seller = Merchant_findById($merchantId);
        if ($seller === null){
            throw new Exception("That merchant is not on record");
        }

        $dueAt = Settlement_dueAt($deliveredAt);
        $reference = generate_reference('SETTLE');
        $createdAt = date('Y-m-d H:i:s');

        db_query(
            "INSERT INTO merchant_settlements"
            . " (merchant_id, order_id, gross_amount, commission_rate, commission_amount, amount, status, delivered_at, due_at, settled_at, reference, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$merchantId, $orderId, $gross, $rate, $commission, $amount, 'pending', $deliveredAt, $dueAt, null, $reference, $createdAt]
        );

        $id = (int) db_insert_id();
        $row = Settlement_findById($id);

        if ($channel === ''){
            $orderRow = Order_findById($orderId);
            $channel = (string) ($orderRow['channel'] ?? 'online');
        }

        do_action(new OrderDeliveredHook($orderId, $merchantId, $deliveredAt, $channel));
        do_action(new MerchantSettlementScheduledHook(
            $id,
            $merchantId,
            $orderId,
            $amount,
            $dueAt,
            $reference
        ));

        return $row;
    }

function Settlement_due(string $now = '', int $limit = 50)
{
        $now = $now === '' ? date('Y-m-d H:i:s') : $now;
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT * FROM merchant_settlements"
            . " WHERE status = ? AND due_at <= ?"
            . " ORDER BY due_at ASC, id ASC LIMIT {$limit}",
            ['pending', $now]
        );
    }

function Settlement_release(array $settlement)
{
        if (($settlement['status'] ?? '') == 'settled'){
            return $settlement;
        }

        if (($settlement['status'] ?? '') != 'pending'){
            throw new Exception("That settlement cannot be released");
        }

        $seller = Merchant_findById((int) $settlement['merchant_id']);

        if ($seller === null){
            throw new Exception("That merchant is not on record");
        }

        $userId = (int) $seller['user_id'];
        $amount = (float) $settlement['amount'];
        $reference = (string) $settlement['reference'];
        $settledAt = date('Y-m-d H:i:s');

        $opened = db_begin_transaction();
        try {
            // A 100% commission leaves nothing to pay.
            if ($amount > 0){
                Wallet_credit($userId, new PositiveMoney($amount), new PaymentReference($reference), 'settlement');
            }

            db_query(
                "UPDATE merchant_settlements SET status = ?, settled_at = ? WHERE id = ? AND status = ?",
                ['settled', $settledAt, (int) $settlement['id'], 'pending']
            );

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        $row = Settlement_findById((int) $settlement['id']);

        do_action(new MerchantSettlementReleasedHook(
            (int) $row['id'],
            (int) $row['merchant_id'],
            (int) $row['order_id'],
            $userId,
            $amount,
            $reference
        ));

        return $row;
    }

function Settlement_releaseDue(int $limit = 50)
{
        $processed = 0;

        foreach (Settlement_due(date('Y-m-d H:i:s'), $limit) as $settlement){
            try {
                Settlement_release($settlement);
            } catch (Exception $e) {
                error_log("Settlement {$settlement['id']} could not be released: " . $e->getMessage());
            }

            $processed++;
        }

        return $processed;
    }

