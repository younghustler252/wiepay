<?php

// Admin order inbox (assign agent/dispatcher, move fulfilment) and the customer
// tracking panel on /order. Payment status stays on Core\Order; this module is
// the UI and permission surface around fulfilment.

function OrderModule_PermissionFilter(PermissionFilter $permissionFilter)
{
    OrderModule_ensureStaffRoles();

    $permissionFilter->add('orders.view', 'View orders in the back office', 'Orders', ['compliance', 'moderator', 'agent', 'dispatcher']);
    $permissionFilter->add('orders.assign', 'Assign orders to an agent or dispatcher', 'Orders', ['compliance']);
    $permissionFilter->add('orders.manage', 'Update order fulfilment status', 'Orders', ['compliance', 'agent', 'dispatcher']);
}

function OrderModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
    $adminMenuFilter->addItem('Orders', '/admin/orders', 'orders.view', 28);
}

// Customer-facing timeline on the receipt page. Staff names stay off it.// Labels are already on the annotated order from OrderViewFilter.
function OrderModule_OrderPanelFilter(OrderPanelFilter $orderPanelFilter)
{
    $row = $orderPanelFilter->order;

    $orderPanelFilter->addPanel(
        'tracking',
        'Order tracking',
        'order_tracking',
        [
            'order' => $row,
            'timeline' => Order_trackingTimeline($row),
        ],
        20
    );
}

function OrderModule_admin()
{
    if (!Access_gate('orders.view', '/admin/orders')) {
        return;
    }

    $fulfillmentStatuses = Order_fulfillmentStatuses();
    $paymentStatuses = Order_paymentStatuses();

    $paymentStatus = (string) (get_request_param('status') ?? '');
    $fulfillmentStatus = (string) (get_request_param('fulfillment') ?? '');
    $search = trim((string) (get_request_param('q') ?? ''));
    $mine = (string) (get_request_param('mine') ?? '') === '1' ? User_id() : 0;

    if ($paymentStatus !== '' && !isset($paymentStatuses[$paymentStatus])) {
        $paymentStatus = '';
    }

    if ($fulfillmentStatus !== '' && !isset($fulfillmentStatuses[$fulfillmentStatus])) {
        $fulfillmentStatus = '';
    }

    return [
        'orders' => Order_annotateOrders(Order_all($paymentStatus, $fulfillmentStatus, 50, $search, $mine)),
        'stats' => Order_adminStats(),
        'search' => $search,
        'mine' => $mine > 0,
        'isTeam' => Order_isTeamMember(User_id()),
        'paymentTabs' => OrderModule_filterTabs(
            $paymentStatuses,
            $paymentStatus,
            'status',
            'fulfillment',
            $fulfillmentStatus,
            'All payments',
            $search,
            $mine > 0
        ),
        'fulfillmentTabs' => OrderModule_filterTabs(
            $fulfillmentStatuses,
            $fulfillmentStatus,
            'fulfillment',
            'status',
            $paymentStatus,
            'All fulfilment',
            $search,
            $mine > 0
        ),
        'canAssign' => Access_can('orders.assign'),
        'flash' => take_flash(),
    ];
}

function OrderModule_view()
{
    if (!Access_gate('orders.view', '/admin/orders')) {
        return;
    }

    $id = (int) (get_request_param('id') ?? 0);
    $row = Order_findDetailed($id);

    if ($row === null) {
        throw new Exception("404");
    }

    $row = Order_annotateForDisplay($row);

    return [
        'order' => $row,
        'items' => Order_items($id),
        'assignments' => Order_assignments($id),
        'agents' => Order_usersWithRole('agent'),
        'dispatchers' => Order_usersWithRole('dispatcher'),
        'fulfillmentStatuses' => Order_fulfillmentStatuses(),
        'assigneeTypes' => Order_assigneeTypes(),
        'timeline' => Order_trackingTimeline($row),
        'canAssign' => Access_can('orders.assign'),
        'canManage' => Access_can('orders.manage'),
        'flash' => take_flash(),
    ];
}

function OrderModule_assign()
{
    if (!Access_gate('orders.assign', '/admin/orders')) {
        return;
    }

    $id = (int) (get_request_param('id') ?? 0);
    $agentId = (int) (get_request_param('assigned_agent_id') ?? 0);
    $dispatcherId = (int) (get_request_param('assigned_dispatcher_id') ?? 0);
    $note = (string) (get_request_param('note') ?? '');
    try {
        Order_assign(
            $id,
            $agentId > 0 ? $agentId : null,
            $dispatcherId > 0 ? $dispatcherId : null,
            User_id(),
            $note
        );
        set_flash('Assignment saved', 'success');
    } catch (Exception $e) {
        set_flash($e->getMessage(), 'error');
    }

    redirect('/admin/orders/view?id=' . $id);
}

function OrderModule_fulfillment()
{
    if (!Access_gate('orders.manage', '/admin/orders')) {
        return;
    }

    $id = (int) (get_request_param('id') ?? 0);
    $status = (string) (get_request_param('fulfillment_status') ?? '');
    try {
        $row = Order_updateFulfillment($id, $status, User_id());
        $labels = Order_fulfillmentStatuses();
        set_flash(
            'Fulfilment updated to ' . ($labels[$row['fulfillment_status']] ?? $row['fulfillment_status']),
            'success'
        );
    } catch (Exception $e) {
        set_flash($e->getMessage(), 'error');
    }

    redirect('/admin/orders/view?id=' . $id);
}

// Roles are seeded for fresh installs; upgrade only syncs permissions, so// existing databases need these rows created before default grants run.
function OrderModule_ensureStaffRoles()
{
    $roles = [
        'agent' => [
            'name' => 'Agent',
            'description' => 'Handles order fulfilment on the warehouse or packing floor.',
        ],
        'dispatcher' => [
            'name' => 'Dispatcher',
            'description' => 'Coordinates dispatch and last-mile delivery for paid orders.',
        ],
    ];

    foreach ($roles as $slug => $meta) {
        if (Access_findRoleBySlug($slug) !== null) {
            continue;
        }

        db_query(
            "INSERT INTO roles (name, slug, description, created_at) VALUES (?, ?, ?, ?)",
            [$meta['name'], $slug, $meta['description'], date('Y-m-d H:i:s')]
        );
    }
}

// Ready-made filter chips for the admin inbox: href, label, active flag.// $otherParam keeps the sibling filter when both payment and fulfilment are set.
function OrderModule_filterTabs(array $statuses, string $activeKey, string $param, string $otherParam, string $otherValue, string $allLabel, string $search = '', bool $mine = false)
{
    $tabs = [];
    $base = [];
    if ($otherValue !== '') { $base[$otherParam] = $otherValue; }
    if ($search !== '') { $base['q'] = $search; }
    if ($mine) { $base['mine'] = '1'; }
    $allQuery = $base ? '?' . http_build_query($base) : '';
    $tabs[] = [
        'key' => '',
        'label' => $allLabel,
        'href' => '/admin/orders' . $allQuery,
        'active' => $activeKey === '',
    ];

    foreach ($statuses as $key => $label) {
        $tabs[] = [
            'key' => $key,
            'label' => $label,
            'href' => '/admin/orders?' . http_build_query([$param => $key] + $base),
            'active' => $activeKey === $key,
        ];
    }

    return $tabs;
}
