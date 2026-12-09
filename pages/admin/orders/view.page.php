<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = OrderModule_view();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$fulfillmentStatuses = $fulfillmentStatuses ?? [];
$assigneeTypes = $assigneeTypes ?? [];
?>
<?php $shortRef = strtoupper(substr((string) $order['reference'], -8)); ?>
<?php load_template('components/page_header', [
    'title' => 'Order ' . $shortRef,
    'subtitle' => 'Placed ' . date('j M Y, g:ia', strtotime($order['created_at'])) . ' · ' . $order['payment_method'] . ' · ' . ($order['channel'] ?? 'online'),
    'back_href' => url('/admin/orders'),
    'back_label' => 'Orders',
], ''); ?>

<div class="-mt-2 mb-6 flex flex-wrap items-center gap-2">
    <span class="pill <?php echo htmlspecialchars($order['status']); ?>"><?php echo htmlspecialchars($order['payment_label']); ?></span>
    <span class="pill <?php echo htmlspecialchars($order['fulfillment_status']); ?>"><?php echo htmlspecialchars($order['fulfillment_label']); ?></span>
    <span class="font-mono text-xs text-muted-foreground break-all"><?php echo htmlspecialchars($order['reference']); ?></span>
</div>

<div class="mb-8 grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:gap-6">

    <div class="space-y-5">
        <section class="card">
            <h2 class="mb-4 text-base font-bold">Items</h2>
            <ul class="m-0 list-none divide-y p-0">
                <?php foreach ($items as $item): ?>
                    <li class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold"><?php echo htmlspecialchars($item['name']); ?></span>
                            <span class="text-xs text-muted-foreground"><?php echo (int) $item['quantity']; ?> &times; <?php echo format_money((float) $item['price']); ?></span>
                        </span>
                        <span class="shrink-0 font-semibold"><?php echo format_money((float) $item['price'] * (int) $item['quantity']); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="mt-4 flex items-center justify-between border-t pt-4">
                <span class="text-sm text-muted-foreground">Total</span>
                <span class="text-lg font-extrabold tracking-tight"><?php echo format_money((float) $order['total']); ?></span>
            </div>
        </section>

        <section class="card">
            <h2 class="mb-4 text-base font-bold">Customer</h2>
            <dl class="m-0 grid grid-cols-[6rem_minmax(0,1fr)] gap-x-4 gap-y-3 text-sm">
                <dt class="text-muted-foreground">Name</dt><dd class="m-0 font-semibold"><?php echo htmlspecialchars($order['name']); ?></dd>
                <dt class="text-muted-foreground">Email</dt><dd class="m-0 break-all"><?php if (!empty($order['email'])): ?><a href="mailto:<?php echo htmlspecialchars($order['email']); ?>"><?php echo htmlspecialchars($order['email']); ?></a><?php else: ?>—<?php endif; ?></dd>
                <dt class="text-muted-foreground">Phone</dt><dd class="m-0"><?php echo htmlspecialchars($order['phone'] ?: '—'); ?></dd>
                <dt class="text-muted-foreground">Address</dt><dd class="m-0"><?php echo nl2br(htmlspecialchars($order['address'])); ?></dd>
            </dl>
        </section>
    </div>

    <div class="space-y-5">
        <?php if ($canManage): ?>
            <section class="card">
                <h2 class="mb-4 text-base font-bold">Fulfilment</h2>
                <form class="flex flex-col gap-3 sm:flex-row sm:items-end" method="POST" action="<?php echo url('/admin/orders/fulfillment'); ?>">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $order['id']; ?>">
                    <div class="field mb-0 flex-1">
                        <label class="label" for="fulfillment_status">Status</label>
                        <select class="input" id="fulfillment_status" name="fulfillment_status">
                            <?php foreach ($fulfillmentStatuses as $key => $label): ?>
                                <option value="<?php echo htmlspecialchars($key); ?>" <?php echo ($order['fulfillment_status'] ?? '') === $key ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button class="btn btn-accent" type="submit">Update</button>
                </form>
            </section>
        <?php endif; ?>

        <section class="card">
            <h2 class="mb-1 text-base font-bold">Assignment</h2>
            <p class="muted mb-4 text-sm">The agent packs the order; the dispatcher delivers it.</p>
            <dl class="m-0 mb-4 grid grid-cols-[6rem_minmax(0,1fr)] gap-x-4 gap-y-2 text-sm">
                <dt class="text-muted-foreground">Agent</dt>
                <dd class="m-0 font-semibold"><?php echo htmlspecialchars($order['agent_name'] ?? 'Unassigned'); ?></dd>
                <dt class="text-muted-foreground">Dispatcher</dt>
                <dd class="m-0 font-semibold"><?php echo htmlspecialchars($order['dispatcher_name'] ?? 'Unassigned'); ?></dd>
            </dl>
            <?php if (!empty($order['assigned_at'])): ?>
                <p class="muted mb-4 text-xs">Last assignment <?php echo htmlspecialchars($order['assigned_at']); ?></p>
            <?php endif; ?>

            <?php if ($canAssign): ?>
                <form method="POST" action="<?php echo url('/admin/orders/assign'); ?>" class="border-t pt-4">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $order['id']; ?>">

                    <div class="field">
                        <label class="label" for="assigned_agent_id">Agent</label>
                        <select class="input" id="assigned_agent_id" name="assigned_agent_id">
                            <option value="0">Unassigned</option>
                            <?php foreach ($agents as $agent): ?>
                                <option value="<?php echo (int) $agent['id']; ?>" <?php echo (int) ($order['assigned_agent_id'] ?? 0) === (int) $agent['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($agent['name'] . ' · ' . $agent['email']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($agents)): ?>
                            <p class="muted mb-0 mt-1 text-xs">No agent users yet. Create one under People and give them the Agent role.</p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="label" for="assigned_dispatcher_id">Dispatcher</label>
                        <select class="input" id="assigned_dispatcher_id" name="assigned_dispatcher_id">
                            <option value="0">Unassigned</option>
                            <?php foreach ($dispatchers as $dispatcher): ?>
                                <option value="<?php echo (int) $dispatcher['id']; ?>" <?php echo (int) ($order['assigned_dispatcher_id'] ?? 0) === (int) $dispatcher['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dispatcher['name'] . ' · ' . $dispatcher['email']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($dispatchers)): ?>
                            <p class="muted mb-0 mt-1 text-xs">No dispatcher users yet. Create one under People and give them the Dispatcher role.</p>
                        <?php endif; ?>
                    </div>

                    <div class="field">
                        <label class="label" for="note">Note (optional)</label>
                        <input class="input" id="note" type="text" name="note" placeholder="Morning van run">
                    </div>

                    <button class="btn btn-block sm:w-auto" type="submit">Save assignment</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2 class="mb-3 text-base font-bold">What the customer sees</h2>
            <?php load_template('order_tracking', ['order' => $order, 'timeline' => $timeline], ''); ?>
        </section>
    </div>
</div>

<section>
    <h2 class="mb-3 text-base font-bold">Assignment history</h2>
    <?php if (empty($assignments)): ?>
        <div class="card"><p class="m-0 text-sm text-muted-foreground">No assignments recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table admin-table rtable min-w-full md:min-w-[40rem]">
                <thead>
                    <tr><th>When</th><th>Role</th><th>Assignee</th><th>By</th><th>Note</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $row): ?>
                        <tr>
                            <td class="text-sm text-muted-foreground"><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td data-label="Role"><?php echo htmlspecialchars($assigneeTypes[$row['assignee_type']] ?? $row['assignee_type']); ?></td>
                            <td data-label="Assignee">
                                <?php if ($row['assignee_id'] === null): ?>
                                    <span class="muted">Cleared</span>
                                <?php else: ?>
                                    <?php echo htmlspecialchars($row['assignee_name'] ?? ('#' . $row['assignee_id'])); ?>
                                <?php endif; ?>
                            </td>
                            <td data-label="By" class="text-sm text-muted-foreground"><?php echo htmlspecialchars($row['assigner_name'] ?? '—'); ?></td>
                            <td data-label="Note" class="text-sm text-muted-foreground"><?php echo htmlspecialchars($row['note'] ?: '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php
admin_stop();
