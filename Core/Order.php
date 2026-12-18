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

// Raised when an order is paid for but its stock cannot be allocated. It is its
// own type so a caller holding the customer's money can tell "sold out" from any
// other failure and put the money back, instead of leaving a paid order that
// nobody can fulfil.
class OrderStockShortage extends Exception
{
}

// Turns a pending order into a paid one and takes its stock, as one step.
//
// The status change is a claim: it only succeeds for the single caller that
// finds the order unpaid, so a repeated or concurrent callback cannot take the
// stock a second time. Each line is then taken with a conditional update that
// refuses to go below zero. If any line is short the whole transaction is rolled
// back, so an order is never left paid without its stock. Inside a caller's own
// transaction (wallet checkout, counter sale) that caller's rollback undoes the
// debit as well.
function Order_markPaid(PaymentReference $reference)
{
        $order = Order_findByReference($reference);

        if ($order === null){
            throw new Exception("That order reference is not on record");
        }

        if ($order['status'] == 'paid'){
            return $order;
        }

        if ($order['status'] == 'stock_failed'){
            throw new OrderStockShortage("Part of that order sold out before it could be confirmed");
        }

        $claimed = false;
        $opened = db_begin_transaction();
        try {
            $claim = db_query(
                "UPDATE orders SET status = ? WHERE reference = ? AND status IN (?, ?)",
                ['paid', $reference->value(), 'pending', 'failed']
            );

            $claimed = $claim->rowCount() === 1;

            if ($claimed){
                foreach (Order_items((int) $order['id']) as $item){
                    $taken = db_query(
                        "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?",
                        [(int) $item['quantity'], (int) $item['product_id'], (int) $item['quantity']]
                    );

                    if ($taken->rowCount() !== 1){
                        throw new OrderStockShortage($item['name'] . " does not have enough stock left");
                    }
                }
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

        $order = Order_findByReference($reference);

        // Somebody else got there first. They did the work and fire the hooks.
        if (!$claimed){
            if ($order['status'] == 'stock_failed'){
                throw new OrderStockShortage("Part of that order sold out before it could be confirmed");
            }

            if ($order['status'] != 'paid'){
                throw new Exception("That order cannot be paid for in its current state");
            }

            return $order;
        }

        do_action(new OrderPaidHook(
            (int) $order['id'],
            (string) $order['email'],
            (float) $order['total'],
            $order['payment_method'],
            $reference->value()
        ));

        return $order;
    }

// The outcome for an order whose payment arrived but whose stock did not: it
// stays out of 'paid', so nothing is fulfilled, settled or counted as revenue,
// and is visible to staff under its own status. The claim means only one caller
// moves it; later calls are no-ops.
function Order_markStockFailed(PaymentReference $reference)
{
        db_query(
            "UPDATE orders SET status = ? WHERE reference = ? AND status IN (?, ?)",
            ['stock_failed', $reference->value(), 'pending', 'failed']
        );

        return Order_findByReference($reference);
    }

// Puts the money for a stock_failed order back into the customer's wallet, where
// it can be spent or withdrawn. Keyed on the order reference, so repeating it
// (a second callback, a retry after a crash) credits once. A guest has no wallet:
// the order simply stays stock_failed for staff to refund by hand. Returns true
// when the money is in the wallet.
function Order_refundStockFailed(array $order)
{
        if (($order['status'] ?? '') != 'stock_failed' || empty($order['user_id'])){
            return false;
        }

        try {
            Wallet_credit(
                (int) $order['user_id'],
                new PositiveMoney((float) $order['total']),
                new PaymentReference('REFUND-' . $order['reference']),
                'refund'
            );
        } catch (Exception $e) {
            // A concurrent request may have credited it a moment ago.
            $existing = Wallet_findTransaction(new PaymentReference('REFUND-' . $order['reference']));

            if ($existing === null || $existing['status'] != 'success'){
                throw $e;
            }
        }

        return true;
    }

// What to tell the customer when their payment could not become an order.
function Order_stockFailedMessage(array $order, bool $refunded)
{
        $message = "Something in your order sold out while your payment was being confirmed, so the order was not placed.";

        if ($refunded){
            return $message . " " . format_money((float) $order['total']) . " has been returned to your wallet.";
        }

        return $message . " Your payment is safe. Contact support with reference " . $order['reference'] . " for a refund.";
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
            'failed' => 'Failed',
            'stock_failed' => 'Out of stock, not placed',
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

