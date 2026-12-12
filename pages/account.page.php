<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);

if (User_isSeller($account)) {
    include 'templates/seller_account.tpl.php';
    fe_stop();
    return;
}
?>
<?php
$plans = $plans ?? [];
$nextDue = $nextDue ?? null;
$orderMeta = $orderMeta ?? [];

$firstName = trim((string) strtok(trim($account['name']), ' '));
$initial = strtoupper(function_exists('mb_substr') ? mb_substr($firstName, 0, 1) : substr($firstName, 0, 1));

$liveStatuses = ['pending', 'active'];
$livePlans = [];
$slices = 0;
$slicesPaid = 0;
$outstanding = 0.0;
foreach ($plans as $plan) {
    if (!in_array($plan['status'], $liveStatuses, true)) {
        continue;
    }
    $livePlans[] = $plan;
    $outstanding += (float) $plan['outstanding'];
    foreach ($plan['installments'] as $installment) {
        $slices++;
        if ($installment['status'] == 'paid') {
            $slicesPaid++;
        }
    }
}
$percentPaid = $slices > 0 ? (int) round($slicesPaid / $slices * 100) : 0;

$dueText = '';
$dueDate = '';
$dueState = 'active';
if ($nextDue !== null) {
    $dueDay = strtotime(substr($nextDue['due_at'], 0, 10));
    $days = (int) round(($dueDay - strtotime(date('Y-m-d'))) / 86400);
    if ($days < 0) {
        $dueText = 'Overdue by ' . abs($days) . ' day' . (abs($days) === 1 ? '' : 's');
        $dueState = 'failed';
    } elseif ($days === 0) {
        $dueText = 'Due today';
        $dueState = 'pending';
    } elseif ($days === 1) {
        $dueText = 'Due tomorrow';
        $dueState = 'pending';
    } else {
        $dueText = 'Due in ' . $days . ' days';
        $dueState = $days <= 3 ? 'pending' : 'active';
    }
    $dueDate = date('j M Y', $dueDay);
}

$inFlight = 0;
foreach ($orders as $order) {
    if ($order['status'] == 'paid' && !in_array($order['fulfillment_status'], ['delivered', 'cancelled'], true)) {
        $inFlight++;
    }
}

$recent = array_slice($orders, 0, 5);
$older = array_slice($orders, 5);

$shortcuts = [
    ['icon' => 'fa-bag-shopping', 'label' => 'Orders', 'href' => '#orders'],
    ['icon' => 'fa-user', 'label' => 'Details', 'href' => '#details'],
    ['icon' => 'fa-life-ring', 'label' => 'Support', 'href' => url('/support')],
];

$renderOrder = function (array $order) use ($orderMeta) {
    $meta = $orderMeta[(int) $order['id']] ?? ['count' => 0, 'images' => []];
    $pillStatus = $order['status'] == 'paid' ? $order['fulfillment_status'] : $order['status'];
    $pillLabel = $order['status'] == 'paid' ? ($order['customer_label'] ?? $order['fulfillment_label']) : $order['payment_label'];
    $shortRef = strtoupper(substr((string) $order['reference'], -8));
    $placed = date('j M Y', strtotime(substr($order['created_at'], 0, 10)));
    ?>
    <li>
        <a class="flex items-center gap-3 p-3 transition-colors hover:bg-accent hover:no-underline sm:p-4"
           href="<?php echo url('/order?reference=' . urlencode($order['reference'])); ?>">
            <?php if (!empty($meta['images'])): ?>
                <span class="flex shrink-0 -space-x-3">
                    <?php foreach ($meta['images'] as $imageId): ?>
                        <img class="size-12 rounded-xl bg-muted object-cover ring-2 ring-card"
                             src="<?php echo url('/media/product-image?id=' . (int) $imageId); ?>" alt="" loading="lazy">
                    <?php endforeach; ?>
                </span>
            <?php else: ?>
                <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                    <i class="fas fa-receipt" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-bold text-foreground">Order <span class="font-mono"><?php echo htmlspecialchars($shortRef); ?></span></span>
                <span class="block truncate text-xs text-muted-foreground">
                    <?php echo htmlspecialchars($placed); ?><?php echo $meta['count'] > 0 ? ' &middot; ' . (int) $meta['count'] . ' item' . ((int) $meta['count'] === 1 ? '' : 's') : ''; ?>
                </span>
                <span class="pill mt-1.5 <?php echo htmlspecialchars($pillStatus); ?>"><?php echo htmlspecialchars($pillLabel); ?></span>
            </span>
            <span class="flex shrink-0 flex-col items-end gap-1">
                <span class="price text-sm"><?php echo format_money((float) $order['total']); ?></span>
                <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
            </span>
        </a>
    </li>
    <?php
};
?>

<header class="mb-5 flex items-center gap-3 sm:mb-6">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-primary text-lg font-bold text-primary-foreground" aria-hidden="true">
        <?php echo htmlspecialchars($initial); ?>
    </span>
    <div class="min-w-0 flex-1">
        <h1 class="m-0 truncate text-2xl font-extrabold tracking-tight text-primary sm:text-3xl">Hello, <?php echo htmlspecialchars($firstName); ?></h1>
        <p class="m-0 truncate text-sm text-muted-foreground"><?php echo htmlspecialchars($account['phone']); ?></p>
    </div>
    <?php if ($verified): ?>
        <span class="pill paid"><i class="fas fa-circle-check mr-1.5" aria-hidden="true"></i>Verified</span>
    <?php endif; ?>
</header>

<?php if (!$verified): ?>
    <a class="mb-5 flex items-center gap-3 rounded-2xl border border-brand-orange/40 bg-brand-orange/10 p-4 text-sm hover:no-underline"
       href="<?php echo url('/verify'); ?>">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-orange text-brand-orange-foreground">
            <i class="fas fa-mobile-screen" aria-hidden="true"></i>
        </span>
        <span class="min-w-0 flex-1">
            <strong class="block text-foreground">Verify your phone number</strong>
            <span class="text-muted-foreground">Your wallet and selling stay locked until you enter the code.</span>
        </span>
        <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
    </a>
<?php endif; ?>

<?php if ($verified && trim((string) $account['address']) === ''): ?>
    <a class="mb-5 flex items-center gap-3 rounded-2xl border bg-card p-4 text-sm shadow-sm hover:no-underline"
       href="#details">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
            <i class="fas fa-location-dot" aria-hidden="true"></i>
        </span>
        <span class="min-w-0 flex-1">
            <strong class="block text-foreground">Add your delivery details</strong>
            <span class="text-muted-foreground">An address makes checkout one tap faster.</span>
        </span>
        <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
    </a>
<?php endif; ?>

<div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:gap-6">

    <?php load_template('components/balance_card', [
        'label' => 'Wallet balance',
        'balance' => (float) $balance,
        'actions' => [
            ['label' => 'Add money', 'href' => url('/wallet#add-money'), 'icon' => 'fa-plus', 'kind' => 'accent'],
            ['label' => 'Wallet', 'href' => url('/wallet'), 'kind' => 'ghost'],
        ],
    ], ''); ?>

    <section class="card flex flex-col p-4 sm:p-5" aria-label="Pay later">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="m-0 flex items-center gap-2.5 text-base font-bold text-primary">
                <span class="flex size-9 items-center justify-center rounded-xl bg-primary-soft text-primary">
                    <i class="fas fa-calendar-check text-sm" aria-hidden="true"></i>
                </span>
                Pay later
            </h2>
            <a class="action-link shrink-0" href="<?php echo url('/bnpl'); ?>">
                <?php echo empty($plans) ? 'How it works' : 'All plans'; ?> <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
            </a>
        </div>

        <?php if (empty($livePlans)): ?>
            <?php if (empty($plans)): ?>
                <p class="m-0 text-base font-bold text-foreground">Split an order into smaller payments</p>
                <p class="mt-1 mb-4 text-sm text-muted-foreground">Pick instalments at checkout and see every payment before you commit.</p>
                <a class="btn btn-sm btn-block mt-auto sm:w-auto sm:self-start" href="<?php echo url('/products'); ?>">Shop eligible products</a>
            <?php else: ?>
                <p class="m-0 flex items-center gap-2 text-base font-bold text-foreground">
                    <span class="pill paid">Settled</span> You are all paid up
                </p>
                <p class="mt-1 mb-0 text-sm text-muted-foreground">Nothing is due. Your instalment history is on the plans page.</p>
            <?php endif; ?>
        <?php else: ?>
            <div class="flex items-end justify-between gap-3">
                <div class="min-w-0">
                    <p class="m-0 text-xs font-semibold text-muted-foreground">Next payment</p>
                    <p class="amount mt-1 mb-0 text-2xl font-extrabold tracking-tight text-primary">
                        <?php echo $nextDue === null ? 'None due' : format_money((float) $nextDue['amount']); ?>
                    </p>
                </div>
                <?php if ($nextDue !== null): ?>
                    <div class="text-right">
                        <span class="pill <?php echo htmlspecialchars($dueState); ?>"><?php echo htmlspecialchars($dueText); ?></span>
                        <p class="m-0 mt-1 text-xs text-muted-foreground"><?php echo htmlspecialchars($dueDate); ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="mt-4 flex items-center justify-between gap-3 text-sm">
                <span class="text-muted-foreground"><?php echo $slicesPaid; ?> of <?php echo $slices; ?> payments made</span>
                <span class="text-muted-foreground">Left to pay <span class="price ml-1 text-sm"><?php echo format_money($outstanding); ?></span></span>
            </div>
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted" role="progressbar"
                 aria-valuenow="<?php echo $percentPaid; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Share of payments made">
                <div class="h-full rounded-full bg-secondary" style="width:<?php echo $percentPaid; ?>%"></div>
            </div>

            <ul class="m-0 mt-4 list-none divide-y border-t p-0">
                <?php foreach (array_slice($livePlans, 0, 2) as $plan): ?>
                    <?php
                    $planPaid = 0;
                    foreach ($plan['installments'] as $installment) {
                        if ($installment['status'] == 'paid') {
                            $planPaid++;
                        }
                    }
                    $planLabel = $plan['order'] !== null ? $plan['order']['reference'] : $plan['reference'];
                    ?>
                    <li class="flex items-center gap-3 py-2.5">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-foreground"><?php echo htmlspecialchars($planLabel); ?></span>
                            <span class="mt-1.5 flex gap-1" aria-hidden="true">
                                <?php foreach ($plan['installments'] as $installment): ?>
                                    <span class="h-1 flex-1 rounded-full <?php echo $installment['status'] == 'paid' ? 'bg-secondary' : 'bg-muted'; ?>"></span>
                                <?php endforeach; ?>
                            </span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="price block text-sm"><?php echo format_money((float) $plan['outstanding']); ?></span>
                            <span class="block text-xs text-muted-foreground"><?php echo $planPaid; ?>/<?php echo (int) $plan['intervals']; ?> paid</span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <a class="btn btn-sm btn-block mt-auto" href="<?php echo url('/bnpl'); ?>">Pay now</a>
        <?php endif; ?>
    </section>
</div>

<nav class="mb-8 grid grid-cols-3 gap-2 lg:hidden" aria-label="Account shortcuts">
    <?php foreach ($shortcuts as $shortcut): ?>
        <a class="flex flex-col items-center gap-2 rounded-2xl border bg-surface px-1 py-3 text-xs font-semibold text-foreground transition-colors hover:bg-accent hover:no-underline"
           href="<?php echo htmlspecialchars($shortcut['href']); ?>">
            <span class="flex size-10 items-center justify-center rounded-xl bg-primary-soft text-primary">
                <i class="fas <?php echo htmlspecialchars($shortcut['icon']); ?>" aria-hidden="true"></i>
            </span>
            <?php echo htmlspecialchars($shortcut['label']); ?>
        </a>
    <?php endforeach; ?>
</nav>

<div class="grid grid-cols-1 gap-8 lg:mt-6 lg:grid-cols-3 lg:gap-8">

    <section class="min-w-0 scroll-mt-24 lg:col-span-2" id="orders">
        <?php load_template('components/section_header', [
            'title' => 'Recent orders',
            'subtitle' => empty($orders) ? '' : count($orders) . ' order' . (count($orders) === 1 ? '' : 's')
                . ' · ' . format_money((float) $spent) . ' paid'
                . ($inFlight > 0 ? ' · ' . $inFlight . ' on the way' : ''),
        ], ''); ?>

        <?php if (empty($orders)): ?>
            <?php load_template('components/empty_state', [
                'icon' => 'fa-box-open',
                'title' => 'No orders yet',
                'text' => 'When you place an order, you can follow it from here.',
                'action_label' => 'Start shopping',
                'action_href' => url('/products'),
            ], ''); ?>
        <?php else: ?>
            <div class="card-flush">
                <ul class="m-0 list-none divide-y p-0">
                    <?php foreach ($recent as $order): ?>
                        <?php $renderOrder($order); ?>
                    <?php endforeach; ?>
                </ul>

                <?php if (!empty($older)): ?>
                    <details class="group border-t">
                        <summary class="flex min-h-12 cursor-pointer list-none items-center justify-center gap-2 p-3 text-sm font-bold text-primary [&::-webkit-details-marker]:hidden">
                            Show <?php echo count($older); ?> more order<?php echo count($older) === 1 ? '' : 's'; ?>
                            <i class="fas fa-chevron-down text-xs transition-transform group-open:rotate-180" aria-hidden="true"></i>
                        </summary>
                        <ul class="m-0 list-none divide-y border-t p-0">
                            <?php foreach ($older as $order): ?>
                                <?php $renderOrder($order); ?>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="min-w-0 scroll-mt-24 lg:sticky lg:top-24 lg:self-start" id="details">
        <form class="card" method="POST" action="<?php echo url('/account/update'); ?>">
            <?php csrf_field(); ?>

            <?php load_template('components/card_title', [
                'icon' => 'fa-user',
                'title' => 'Your details',
                'subtitle' => 'Used to speed up checkout',
            ], ''); ?>

            <div class="field">
                <label class="label" for="name">Full name</label>
                <input class="input" id="name" type="text" name="name" required autocomplete="name"
                       value="<?php echo htmlspecialchars($account['name']); ?>">
            </div>

            <div class="field">
                <label class="label" for="phone">Phone (used to sign in)</label>
                <input class="input" id="phone" type="tel" data-phone name="phone" inputmode="tel" autocomplete="tel" required
                       value="<?php echo htmlspecialchars($account['phone']); ?>">
            </div>

            <div class="field">
                <label class="label" for="current_password">Current password <span class="font-normal text-muted-foreground">(only to change your number)</span></label>
                <input class="input" id="current_password" type="password" name="current_password" autocomplete="current-password">
            </div>

            <div class="field">
                <label class="label" for="email">Email <span class="font-normal text-muted-foreground">(optional)</span></label>
                <input class="input" id="email" type="email" name="email" autocomplete="email"
                       value="<?php echo htmlspecialchars((string) $account['email']); ?>">
            </div>

            <div class="field">
                <label class="label" for="address">Delivery address</label>
                <textarea data-address="<?php echo url('/address/search'); ?>" class="input" id="address" name="address" rows="3" autocomplete="street-address"><?php echo htmlspecialchars($account['address']); ?></textarea>
            </div>

            <button class="btn btn-block" type="submit">Save details</button>
        </form>
    </section>
</div>

<?php
fe_stop();