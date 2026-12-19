<?php

// $context says where the sale came from: nothing for the storefront, or a// channel and the merchant who served it when it was rung up at a counter.
function Order_place(array $customer, array $items, float $total, string $paymentMethod, PaymentReference $reference, array $context = [])
{
        if (empty($items)){
            throw new Exception("There is nothing in your cart to order");
        }

        $name = new DeliveryName((string) ($customer['name'] ?? ''));
        $email = new ReceiptEmail((string) ($customer['email'] ?? ''));
        $phone = new LoginPhone((string) ($customer['phone'] ?? ''));
        $address = new DeliveryAddress((string) ($customer['address'] ?? ''));
        $userId = isset($customer['user_id']) && $customer['user_id'] ? (int) $customer['user_id'] : null;

        $channel = trim((string) ($context['channel'] ?? '')) === '' ? 'online' : trim((string) $context['channel']);
        $merchantId = isset($context['merchant_id']) && $context['merchant_id'] ? (int) $context['merchant_id'] : null;

        $opened = db_begin_transaction();
        try {
            db_query(
                "INSERT INTO orders (user_id, name, email, phone, address, total, payment_method, reference, status, channel, merchant_id, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $userId,
                    $name->value(),
                    $email->value(),
                    $phone->value(),
                    $address->value(),
                    $total,
                    $paymentMethod,
                    $reference->value(),
                    'pending',
                    $channel,
                    $merchantId,
                    date('Y-m-d H:i:s'),
                ]
            );

            $id = (int) db_insert_id();

            foreach ($items as $item){
                db_query(
                    "INSERT INTO order_items (order_id, product_id, name, price, quantity) VALUES (?, ?, ?, ?, ?)",
                    [$id, (int) $item['product_id'], $item['name'], (float) $item['price'], (int) $item['quantity']]
                );
            }

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        do_action(new OrderPlacedHook($id, $email->value(), $total, $paymentMethod, $reference->value()));

        return $id;
    }

// Codes on the exceptions Order_markPaid throws, so a caller that already holds
// the customer's money can tell "sold out" and "cancelled" from any other failure.
function Order_stockShortageCode()
{
        return 409;
    }

function Order_cancelledCode()
{
        return 410;
    }

// A locking read reads the latest committed row instead of the transaction's
// snapshot. SQLite serialises writers, has no such clause and does not need one.
function Order_lockingRead()
{
        return db_connect()->getAttribute(PDO::ATTR_DRIVER_NAME) == 'sqlite' ? '' : ' FOR UPDATE';
    }

// The payment states a payment may move to paid. Anything else (a cancelled
// order, a paid one) is never claimable, however late a callback arrives.
function Order_claimableStatuses()
{
        return ['pending', 'failed', 'payment_review'];
    }

// An order becomes paid only when every line's stock has really been taken.
//
// The status change and the stock deductions are one transaction. The status
// update is the claim: it only succeeds for the single request that finds the
// order in a claimable state and not cancelled, and only that request takes
// stock and announces the payment, so a repeated or simultaneous callback finds
// nothing to claim and changes nothing. Each deduction is conditional on stock
// being there; a line that cannot be taken undoes the claim and every earlier
// line and throws, so a shortage can never leave a paid order behind. Callers
// that already hold the customer's money (a gateway payment) catch the
// exception and use Order_holdForReview.
function Order_markPaid(PaymentReference $reference)
{
        $order = Order_findByReference($reference);

        if ($order === null){
            throw new Exception("That order reference is not on record");
        }

        if ($order['status'] == 'paid'){
            return $order;
        }

        $claimed = false;
        $taken = [];
        $opened = db_begin_transaction();
        try {
            $marks = implode(', ', array_fill(0, count(Order_claimableStatuses()), '?'));
            $claimed = db_query(
                "UPDATE orders SET status = ? WHERE reference = ? AND fulfillment_status <> ? AND status IN ({$marks})",
                array_merge(['paid', $reference->value(), 'cancelled'], Order_claimableStatuses())
            )->rowCount() === 1;

            if ($claimed){
                $items = Order_items((int) $order['id']);

                // A fixed order keeps two checkouts that share products from
                // waiting on each other's rows.
                usort($items, function ($left, $right) {
                    return (int) $left['product_id'] <=> (int) $right['product_id'];
                });

                foreach ($items as $item){
                    $ok = db_query(
                        "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?",
                        [(int) $item['quantity'], (int) $item['product_id'], (int) $item['quantity']]
                    )->rowCount() === 1;

                    if (!$ok){
                        throw new Exception($item['name'] . " does not have enough stock left", Order_stockShortageCode());
                    }

                    $taken[] = $item;
                }
            }

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            } elseif ($claimed){
                // Inside the caller's own transaction there is nothing to roll
                // back here, so undo exactly what this call did. The caller's
                // rollback then undoes the rest (a wallet debit, say).
                foreach ($taken as $item){
                    db_query("UPDATE products SET stock = stock + ? WHERE id = ?", [(int) $item['quantity'], (int) $item['product_id']]);
                }
                db_query("UPDATE orders SET status = ? WHERE reference = ? AND status = ?", [$order['status'], $reference->value(), 'paid']);
            }
            throw $e;
        }

        if (!$claimed){
            // Somebody else completed it while this request was waiting. When this
            // call runs inside a caller's transaction MySQL keeps showing the
            // snapshot taken at the start of it, so the order is read again with a
            // locking read, which sees what the winner committed.
            $current = db_fetch("SELECT * FROM orders WHERE reference = ?" . Order_lockingRead(), [$reference->value()]);

            if ($current['status'] == 'paid'){
                return $current;
            }

            if (($current['fulfillment_status'] ?? '') == 'cancelled' || $current['status'] == 'cancelled'){
                throw new Exception("That order was cancelled", Order_cancelledCode());
            }

            throw new Exception("That order cannot be paid for in its current state");
        }

        $current = Order_findByReference($reference);

        do_action(new OrderPaidHook(
            (int) $current['id'],
            (string) $current['email'],
            (float) $current['total'],
            $current['payment_method'],
            $reference->value()
        ));

        return $current;
    }

// The customer's payment cleared but the order cannot be completed: the stock is
// gone, or the order was cancelled while they were paying. It is neither paid nor
// failed: it waits as payment_review, untouched by fulfilment and settlement. If
// only the stock was the problem, the same callback completes it once stock
// returns; a cancelled order is never completed and is refunded by hand.
// Nothing is deducted and nothing is announced.
function Order_holdForReview(PaymentReference $reference, string $reason = '')
{
        $held = db_query(
            "UPDATE orders SET status = ? WHERE reference = ? AND status IN (?, ?)",
            ['payment_review', $reference->value(), 'pending', 'failed']
        )->rowCount() === 1;

        if ($held){
            error_log("Order {$reference->value()} is on payment review, payment received but the order cannot be completed: {$reason}");
        }

        return Order_findByReference($reference);
    }

function Order_markFailed(PaymentReference $reference)
{
        db_query(
            "UPDATE orders SET status = ? WHERE reference = ? AND status = ?",
            ['failed', $reference->value(), 'pending']
        );
        return Order_findByReference($reference);
    }

function Order_findByReference(PaymentReference $reference)
{
        return db_fetch("SELECT * FROM orders WHERE reference = ?", [$reference->value()]);
    }

function Order_findById(int $id)
{
        return db_fetch("SELECT * FROM orders WHERE id = ?", [$id]);
    }

function Order_items(int $orderId)
{
        $rows = db_fetch_all("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC", [$orderId]);

        // Same shape cart/checkout already expose so receipt templates never multiply.
        foreach ($rows as $index => $row){
            $rows[$index]['subtotal'] = (float) $row['price'] * (int) $row['quantity'];
        }

        return $rows;
    }

function Order_forUser(int $userId, int $limit = 20)
{
        $limit = (int) $limit;
        return db_fetch_all("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}", [$userId]);
    }

function Order_totalPaid(int $userId)
{
        return db_sum("SELECT * FROM orders WHERE user_id = ? AND status = ?", 'total', [$userId, 'paid']);
    }

// What a merchant rang up themselves, newest first.
function Order_forMerchant(int $merchantId, int $limit = 20)
{
        $limit = (int) $limit;
        return db_fetch_all(
            "SELECT * FROM orders WHERE merchant_id = ? ORDER BY id DESC LIMIT {$limit}",
            [$merchantId]
        );
    }

function Order_takings(int $merchantId)
{
        return db_sum(
            "SELECT * FROM orders WHERE merchant_id = ? AND status = ?",
            'total',
            [$merchantId, 'paid']
        );
    }

// Payment status stays on orders.status. This is the warehouse / delivery lane.
function Order_fulfillmentStatuses()
{
        return [
            'unassigned' => 'Unassigned',
            'processing' => 'Processing',
            'out_for_delivery' => 'Out for delivery',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
        ];
    }

function Order_paymentStatuses()
{
        return [
            'pending' => 'Pending payment',
            'paid' => 'Paid',
            'payment_review' => 'Payment received, order on hold',
            'failed' => 'Failed',
        ];
    }

function Order_assigneeTypes()
{
        return [
            'agent' => 'Agent',
            'dispatcher' => 'Dispatcher',
        ];
    }

// Labels templates can echo without looking up status maps. Also normalises// a missing fulfilment slug to unassigned so pills stay consistent.
function Order_annotateForDisplay(array $order)
{
        $payment = (string) ($order['status'] ?? '');
        $fulfillment = (string) ($order['fulfillment_status'] ?? 'unassigned');
        if ($fulfillment === ''){
            $fulfillment = 'unassigned';
        }

        $paymentStatuses = Order_paymentStatuses();
        $fulfillmentStatuses = Order_fulfillmentStatuses();

        $order['fulfillment_status'] = $fulfillment;
        $order['payment_label'] = $paymentStatuses[$payment] ?? $payment;
        $order['fulfillment_label'] = $fulfillmentStatuses[$fulfillment] ?? $fulfillment;
        // Staff say "Unassigned"; a customer whose order is paid and waiting should
        // read that as it being prepared.
        $order['customer_label'] = $fulfillment == 'unassigned'
            ? 'Preparing'
            : $order['fulfillment_label'];

        // A held order is not being prepared: it is waiting on staff.
        if ($payment == 'payment_review'){
            $order['customer_label'] = 'On hold';
        }

        return $order;
    }

function Order_annotateOrders(array $orders)
{
        foreach ($orders as $index => $order){
            $orders[$index] = Order_annotateForDisplay($order);
        }

        return $orders;
    }

// Back-office list with current assignee names. Filters are optional slugs.
function Order_all(string $paymentStatus = '', string $fulfillmentStatus = '', int $limit = 50, string $search = '', int $assignedTo = 0)
{
        $limit = (int) $limit;
        $sql = "SELECT orders.*,"
            . " agent.name AS agent_name, COALESCE(agent.email, agent.phone) AS agent_email,"
            . " dispatcher.name AS dispatcher_name, COALESCE(dispatcher.email, dispatcher.phone) AS dispatcher_email"
            . " FROM orders"
            . " LEFT JOIN users AS agent ON agent.id = orders.assigned_agent_id"
            . " LEFT JOIN users AS dispatcher ON dispatcher.id = orders.assigned_dispatcher_id";
        $where = [];
        $params = [];

        if ($paymentStatus !== ''){
            $where[] = "orders.status = ?";
            $params[] = $paymentStatus;
        }

        if ($fulfillmentStatus !== ''){
            $where[] = "orders.fulfillment_status = ?";
            $params[] = $fulfillmentStatus;
        }

        if ($assignedTo > 0){
            $where[] = "(orders.assigned_agent_id = ? OR orders.assigned_dispatcher_id = ?)";
            array_push($params, $assignedTo, $assignedTo);
        }

        if ($search !== ''){
            $like = '%' . str_replace(['%', '_'], ['', ''], $search) . '%';
            $where[] = "(orders.reference LIKE ? OR orders.name LIKE ? OR orders.email LIKE ? OR orders.phone LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        if (!empty($where)){
            $sql .= " WHERE " . implode(' AND ', $where);
        }

        $sql .= " ORDER BY orders.id DESC LIMIT {$limit}";

        return db_fetch_all($sql, $params);
    }

// Headline numbers and per-status counts for the back-office list.
// True for someone who packs or delivers orders, so their screens can lead with
// their own queue instead of the whole platform.
function Order_isTeamMember(int $userId)
{
        return db_count(
            "SELECT users.id FROM users INNER JOIN roles ON roles.id = users.role_id"
            . " WHERE users.id = ? AND roles.slug IN ('agent', 'dispatcher')",
            [$userId]
        ) > 0;
    }

// Open orders waiting on one person, oldest first.
function Order_queueFor(int $userId, int $limit = 10)
{
        $limit = (int) $limit;

        return Order_annotateOrders(db_fetch_all(
            "SELECT orders.*, agent.name AS agent_name, dispatcher.name AS dispatcher_name"
            . " FROM orders"
            . " LEFT JOIN users AS agent ON agent.id = orders.assigned_agent_id"
            . " LEFT JOIN users AS dispatcher ON dispatcher.id = orders.assigned_dispatcher_id"
            . " WHERE (orders.assigned_agent_id = ? OR orders.assigned_dispatcher_id = ?)"
            . " AND orders.status = 'paid' AND orders.fulfillment_status IN ('unassigned', 'processing', 'out_for_delivery')"
            . " ORDER BY orders.id ASC LIMIT {$limit}",
            [$userId, $userId]
        ));
    }

function Order_adminStats()
{
        $rows = db_fetch_all("SELECT status, fulfillment_status, COUNT(*) AS n, COALESCE(SUM(total), 0) AS amount FROM orders GROUP BY status, fulfillment_status");
        $stats = ['orders' => 0, 'revenue' => 0.0, 'paid' => 0, 'toAssign' => 0, 'inTransit' => 0, 'delivered' => 0,
                  'payment' => [], 'fulfillment' => []];

        foreach ($rows as $row){
            $n = (int) $row['n'];
            $stats['orders'] += $n;
            $stats['payment'][$row['status']] = ($stats['payment'][$row['status']] ?? 0) + $n;
            $stats['fulfillment'][$row['fulfillment_status']] = ($stats['fulfillment'][$row['fulfillment_status']] ?? 0) + $n;

            if ($row['status'] === 'paid'){
                $stats['paid'] += $n;
                $stats['revenue'] += (float) $row['amount'];
                if ($row['fulfillment_status'] === 'unassigned'){ $stats['toAssign'] += $n; }
                if ($row['fulfillment_status'] === 'out_for_delivery'){ $stats['inTransit'] += $n; }
                if ($row['fulfillment_status'] === 'delivered'){ $stats['delivered'] += $n; }
            }
        }

        return $stats;
    }

function Order_findDetailed(int $id)
{
        return db_fetch(
            "SELECT orders.*,"
            . " agent.name AS agent_name, COALESCE(agent.email, agent.phone) AS agent_email,"
            . " dispatcher.name AS dispatcher_name, COALESCE(dispatcher.email, dispatcher.phone) AS dispatcher_email"
            . " FROM orders"
            . " LEFT JOIN users AS agent ON agent.id = orders.assigned_agent_id"
            . " LEFT JOIN users AS dispatcher ON dispatcher.id = orders.assigned_dispatcher_id"
            . " WHERE orders.id = ?",
            [$id]
        );
    }

function Order_assignments(int $orderId, int $limit = 50)
{
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT order_assignments.*,"
            . " assignee.name AS assignee_name, COALESCE(assignee.email, assignee.phone) AS assignee_email,"
            . " assigner.name AS assigner_name"
            . " FROM order_assignments"
            . " LEFT JOIN users AS assignee ON assignee.id = order_assignments.assignee_id"
            . " LEFT JOIN users AS assigner ON assigner.id = order_assignments.assigned_by"
            . " WHERE order_assignments.order_id = ?"
            . " ORDER BY order_assignments.id DESC LIMIT {$limit}",
            [$orderId]
        );
    }

// People holding a role slug, for the assign dropdowns.
function Order_usersWithRole(string $roleSlug)
{
        return db_fetch_all(
            "SELECT users.id, users.name, COALESCE(users.email, users.phone) AS email FROM users"
            . " INNER JOIN roles ON roles.id = users.role_id"
            . " WHERE roles.slug = ? ORDER BY users.name ASC, users.id ASC",
            [$roleSlug]
        );
    }

function Order_assign(int $orderId, ?int $agentId, ?int $dispatcherId, int $assignedBy, string $note = '')
{
        $order = Order_findById($orderId);
        if ($order === null){
            throw new Exception("That order is not on record");
        }

        $agentId = $agentId && $agentId > 0 ? $agentId : null;
        $dispatcherId = $dispatcherId && $dispatcherId > 0 ? $dispatcherId : null;
        $note = trim($note);

        if ($agentId !== null){
            Order_assertAssigneeRole($agentId, 'agent');
        }

        if ($dispatcherId !== null){
            Order_assertAssigneeRole($dispatcherId, 'dispatcher');
        }

        $currentAgent = isset($order['assigned_agent_id']) && $order['assigned_agent_id'] !== null
            ? (int) $order['assigned_agent_id'] : null;
        $currentDispatcher = isset($order['assigned_dispatcher_id']) && $order['assigned_dispatcher_id'] !== null
            ? (int) $order['assigned_dispatcher_id'] : null;

        $agentChanged = $currentAgent !== $agentId;
        $dispatcherChanged = $currentDispatcher !== $dispatcherId;

        if (!$agentChanged && !$dispatcherChanged){
            throw new Exception("Nothing changed on the assignment");
        }

        $now = date('Y-m-d H:i:s');
        $fulfillment = (string) ($order['fulfillment_status'] ?? 'unassigned');

        // First time someone is put on the order, it leaves the unassigned pile.
        if (($agentId !== null || $dispatcherId !== null)
            && $fulfillment == 'unassigned'
            && $order['status'] == 'paid'
        ){
            $fulfillment = 'processing';
        }

        $opened = db_begin_transaction();
        try {
            db_query(
                "UPDATE orders SET assigned_agent_id = ?, assigned_dispatcher_id = ?,"
                . " assigned_at = ?, fulfillment_status = ? WHERE id = ?",
                [$agentId, $dispatcherId, $now, $fulfillment, $orderId]
            );

            if ($agentChanged){
                Order_recordAssignment($orderId, 'agent', $agentId, $assignedBy, $note, $now);
            }

            if ($dispatcherChanged){
                Order_recordAssignment($orderId, 'dispatcher', $dispatcherId, $assignedBy, $note, $now);
            }

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        do_action(new OrderAssignedHook(
            $orderId,
            $order['reference'],
            $agentId,
            $dispatcherId,
            $assignedBy
        ));

        if ($fulfillment !== (string) ($order['fulfillment_status'] ?? 'unassigned')){
            do_action(new OrderFulfillmentUpdatedHook(
                $orderId,
                $order['reference'],
                (string) ($order['fulfillment_status'] ?? 'unassigned'),
                $fulfillment,
                $assignedBy
            ));
        }

        return Order_findDetailed($orderId);
    }

function Order_updateFulfillment(int $orderId, string $status, int $updatedBy)
{
        $statuses = Order_fulfillmentStatuses();
        if (!isset($statuses[$status])){
            throw new Exception("That fulfilment status is not recognised");
        }

        $order = Order_findById($orderId);
        if ($order === null){
            throw new Exception("That order is not on record");
        }

        $from = (string) ($order['fulfillment_status'] ?? 'unassigned');
        if ($from === $status){
            throw new Exception("The order is already " . $statuses[$status]);
        }

        if ($status == 'processing' || $status == 'out_for_delivery' || $status == 'delivered'){
            if ($order['status'] != 'paid'){
                throw new Exception("Only a paid order can move into " . $statuses[$status]);
            }
        }

        db_query(
            "UPDATE orders SET fulfillment_status = ? WHERE id = ?",
            [$status, $orderId]
        );

        do_action(new OrderFulfillmentUpdatedHook(
            $orderId,
            $order['reference'],
            $from,
            $status,
            $updatedBy
        ));

        return Order_findDetailed($orderId);
    }

// Milestones a customer can follow on their receipt. Read-only view of what// already happened; staff names stay off this list.
function Order_trackingTimeline(array $order)
{
        $fulfillment = (string) ($order['fulfillment_status'] ?? 'unassigned');
        $payment = (string) ($order['status'] ?? 'pending');
        $createdAt = (string) ($order['created_at'] ?? '');
        $assignedAt = $order['assigned_at'] ?? null;

        $steps = [
            [
                'key' => 'placed',
                'label' => 'Order placed',
                'done' => true,
                'current' => false,
                'at' => $createdAt,
            ],
            [
                'key' => 'paid',
                'label' => $payment == 'failed' ? 'Payment failed' : 'Payment confirmed',
                'done' => $payment == 'paid' || $payment == 'failed',
                'current' => $payment == 'pending',
                'at' => $payment == 'paid' || $payment == 'failed' ? $createdAt : '',
            ],
            [
                'key' => 'processing',
                'label' => 'Assigned / processing',
                'done' => in_array($fulfillment, ['processing', 'out_for_delivery', 'delivered'], true)
                    || ($order['assigned_agent_id'] ?? null) !== null
                    || ($order['assigned_dispatcher_id'] ?? null) !== null,
                'current' => $fulfillment == 'processing' || ($fulfillment == 'unassigned' && $payment == 'paid'),
                'at' => $assignedAt ? (string) $assignedAt : '',
            ],
            [
                'key' => 'out_for_delivery',
                'label' => 'Out for delivery',
                'done' => in_array($fulfillment, ['out_for_delivery', 'delivered'], true),
                'current' => $fulfillment == 'out_for_delivery',
                'at' => '',
            ],
            [
                'key' => 'delivered',
                'label' => $fulfillment == 'cancelled' ? 'Cancelled' : 'Delivered',
                'done' => $fulfillment == 'delivered' || $fulfillment == 'cancelled',
                'current' => $fulfillment == 'delivered' || $fulfillment == 'cancelled',
                'at' => '',
            ],
        ];

        if ($fulfillment == 'cancelled'){
            foreach ($steps as $index => $step){
                if (in_array($step['key'], ['out_for_delivery'], true) && !$step['done']){
                    $steps[$index]['current'] = false;
                }
            }
        }

        // Only one current marker: the first incomplete step, or the last done one.
        $foundCurrent = false;
        foreach ($steps as $index => $step){
            if ($step['current'] && !$foundCurrent){
                $foundCurrent = true;
                continue;
            }
            if ($foundCurrent){
                $steps[$index]['current'] = false;
            }
        }

        if (!$foundCurrent){
            for ($index = count($steps) - 1; $index >= 0; $index--){
                if ($steps[$index]['done']){
                    $steps[$index]['current'] = true;
                    break;
                }
            }
        }

        return $steps;
    }

function Order_recordAssignment(int $orderId, string $type, ?int $assigneeId, int $assignedBy, string $note, string $at)
{
        db_query(
            "INSERT INTO order_assignments (order_id, assignee_type, assignee_id, assigned_by, note, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?)",
            [$orderId, $type, $assigneeId, $assignedBy > 0 ? $assignedBy : null, $note, $at]
        );
    }

function Order_assertAssigneeRole(int $userId, string $roleSlug)
{
        $row = db_fetch(
            "SELECT users.id FROM users"
            . " INNER JOIN roles ON roles.id = users.role_id"
            . " WHERE users.id = ? AND roles.slug = ?",
            [$userId, $roleSlug]
        );

        if ($row === null){
            $label = Order_assigneeTypes()[$roleSlug] ?? $roleSlug;
            throw new Exception("Pick a user who holds the {$label} role");
        }
    }

// Customer receipt chrome: annotated order, line items, status maps and the// side panels modules hang off OrderPanelFilter. Flash stays off this list// so the controller can take it only when the page will render.
function Order_OrderViewFilter(OrderViewFilter $filter)
{
        $order = Order_annotateForDisplay($filter->order);
        $panels = apply_filter(new OrderPanelFilter($order))->sorted();

        $filter->setOrder($order)
            ->setItems(Order_items((int) $order['id']))
            ->setPanels($panels)
            ->setFulfillmentStatuses(Order_fulfillmentStatuses())
            ->setPaymentStatuses(Order_paymentStatuses());
    }

