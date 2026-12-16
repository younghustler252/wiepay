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

$recent = array_slice($orders, 0, 3);

$links = [
    ['icon' => 'fa-wallet', 'label' => 'Wallet', 'note' => format_money((float) $balance) . ' available', 'href' => '/wallet'],
    ['icon' => 'fa-calendar-check', 'label' => 'Pay later', 'note' => empty($plans) ? 'Credit status and how it works' : 'Your plans and instalments', 'href' => '/bnpl'],
    ['icon' => 'fa-gear', 'label' => 'Settings', 'note' => 'Details, address and security', 'href' => '/account/settings'],
    ['icon' => 'fa-life-ring', 'label' => 'Help and support', 'note' => 'Questions about an order or payment', 'href' => '/support'],
];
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

<?php if ($verified && !$onboarded): ?>
    <a class="mb-5 flex items-center gap-3 rounded-2xl border bg-card p-4 text-sm shadow-sm hover:no-underline"
       href="<?php echo url('/account/settings'); ?>">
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

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:gap-8">

    <section class="min-w-0 lg:col-span-2" id="orders" aria-label="Recent orders">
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
                'action_label' => 'Explore products',
                'action_href' => url('/products'),
            ], ''); ?>
        <?php else: ?>
            <div class="card-flush">
                <ul class="m-0 list-none divide-y p-0">
                    <?php foreach ($recent as $order): ?>
                        <?php load_template('components/order_row', ['order' => $order, 'meta' => $orderMeta[(int) $order['id']] ?? null], ''); ?>
                    <?php endforeach; ?>
                </ul>
                <a class="flex min-h-12 items-center justify-center gap-2 border-t p-3 text-sm font-bold text-primary hover:bg-accent hover:no-underline"
                   href="<?php echo url('/orders'); ?>">
                    View all orders <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
                </a>
            </div>
        <?php endif; ?>
    </section>

    <div class="min-w-0 space-y-6">

        <?php if (!empty($livePlans)): ?>
            <section class="card flex flex-col p-4 sm:p-5" aria-label="Pay later">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="m-0 flex items-center gap-2.5 text-base font-bold text-primary">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-primary-soft text-primary">
                            <i class="fas fa-calendar-check text-sm" aria-hidden="true"></i>
                        </span>
                        Pay later
                    </h2>
                    <a class="action-link shrink-0" href="<?php echo url('/bnpl'); ?>">All plans <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i></a>
                </div>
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
                <a class="btn btn-sm btn-block mt-4" href="<?php echo url('/bnpl'); ?>">Pay now</a>
            </section>
        <?php elseif ($inviteVisible): ?>
            <?php load_template('components/bnpl_status_card', ['centre' => $centre, 'variant' => 'invite', 'next' => '/account'], ''); ?>
        <?php elseif (($centre['state'] ?? 'not_applied') !== 'not_applied'): ?>
            <?php // Anything that has happened to the customer's application or credit is always shown, never hidden by "Not now". ?>
            <?php load_template('components/bnpl_status_card', ['centre' => $centre, 'variant' => 'summary', 'next' => '/account'], ''); ?>
        <?php endif; ?>

        <section class="card card-flush" aria-label="Payments, settings and help">
            <ul class="m-0 list-none divide-y p-0">
                <?php foreach ($links as $link): ?>
                    <li>
                        <a class="flex min-h-14 items-center gap-3 p-4 hover:bg-accent hover:no-underline" href="<?php echo url($link['href']); ?>">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                                <i class="fas <?php echo $link['icon']; ?>" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-foreground"><?php echo htmlspecialchars($link['label']); ?></span>
                                <span class="block truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($link['note']); ?></span>
                            </span>
                            <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</div>

<?php
fe_stop();