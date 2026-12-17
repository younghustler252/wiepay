<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BnplModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
// Plain-language explanation shared by the guest page and the not-applied state.
// Written for people who may not be approved: nothing here promises availability.
$howItWorks = [
    ['icon' => 'fa-file-invoice-dollar', 'title' => 'Apply with your salary', 'text' => 'Pay later is for salary earners. Send your employer, pay day and two documents. Applying is optional and shopping works the same without it.'],
    ['icon' => 'fa-user-check', 'title' => 'We review it', 'text' => 'A reviewer confirms your monthly salary from the documents. That figure sets how much you can pay later, and we text you the result.'],
    ['icon' => 'fa-calendar-check', 'title' => 'Choose it at checkout', 'text' => 'Pick ' . implode(', ', $settings['choices']) . ' payments on orders that fit your limit. The first part is paid at checkout and the rest follow on your pay day.'],
];
?>
<?php if (!empty($guest)): ?>
    <?php $appConfig = load_config('app'); ?>
    <?php $platform = $appConfig['name'] ?? 'the store'; ?>

    <?php load_template('components/page_header', [
        'title' => 'Pay later',
        'subtitle' => 'Split an order into smaller payments',
    ], ''); ?>

    <section class="brand-band mb-8 rounded-3xl p-6 sm:p-10">
        <p class="mb-2 text-xs font-semibold text-secondary"><?php echo htmlspecialchars($platform); ?> &middot; Buy now, pay later</p>
        <h2 class="m-0 text-2xl font-bold sm:text-3xl">One basket. Smaller payments.</h2>
        <p class="mt-3 mb-0 max-w-lg text-sm opacity-70">
            For salary earners. Apply once with proof of your salary, then choose instalments
            at the checkout and see every payment before you commit.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a class="btn btn-accent min-h-12 px-6" href="<?php echo url('/register'); ?>">Create an account</a>
            <a class="btn min-h-12 border-brand-deep-foreground/30 bg-transparent px-6 text-brand-deep-foreground hover:bg-brand-deep-foreground/15"
               href="<?php echo url('/login?next=/bnpl'); ?>">Sign in</a>
        </div>
    </section>

    <?php load_template('components/section_header', ['title' => 'How it works'], ''); ?>
    <ul class="m-0 grid list-none gap-3 p-0 sm:grid-cols-3 sm:gap-4">
        <?php foreach ($howItWorks as $index => $step): ?>
            <li class="card">
                <span class="mb-3 flex size-10 items-center justify-center rounded-xl bg-primary-soft text-primary">
                    <i class="fas <?php echo $step['icon']; ?>" aria-hidden="true"></i>
                </span>
                <h3 class="m-0 text-base font-bold text-primary"><?php echo ($index + 1) . '. ' . htmlspecialchars($step['title']); ?></h3>
                <p class="mt-1 mb-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($step['text']); ?></p>
            </li>
        <?php endforeach; ?>
    </ul>

    <p class="mt-6 mb-0 text-sm text-muted-foreground">
        Each payment is taken from your wallet when it covers the amount, then from your saved card.
        We stop after <?php echo (int) $settings['max_attempts']; ?> failed attempts.
    </p>
<?php else: ?>
<?php
$nextDue = null;
$outstanding = 0.0;
foreach ($plans as $plan) {
    $outstanding += (float) $plan['outstanding'];
    if (in_array($plan['status'], ['defaulted', 'cancelled'], true)) {
        continue;
    }
    foreach ($plan['installments'] as $installment) {
        if ($installment['status'] == 'paid') {
            continue;
        }
        if ($nextDue === null || $installment['due_at'] < $nextDue['due_at']) {
            $nextDue = [
                'amount' => (float) $installment['amount'],
                'due_at' => $installment['due_at'],
            ];
        }
    }
}

$dueNote = 'Nothing due right now';
$dueTone = 'default';
if ($nextDue !== null) {
    $dueDay = strtotime(substr($nextDue['due_at'], 0, 10));
    $days = (int) round(($dueDay - strtotime(date('Y-m-d'))) / 86400);
    if ($days < 0) {
        $dueNote = 'Overdue by ' . abs($days) . ' day' . (abs($days) === 1 ? '' : 's');
        $dueTone = 'danger';
    } elseif ($days === 0) {
        $dueNote = 'Due today';
    } elseif ($days === 1) {
        $dueNote = 'Due tomorrow';
    } else {
        $dueNote = 'Due in ' . $days . ' days';
    }
    $dueNote .= ' · ' . date('j M Y', $dueDay);
}
?>

<?php load_template('components/page_header', [
    'title' => 'Pay later',
    'subtitle' => 'Your credit status and instalments',
    'back_href' => url('/account'),
    'back_label' => 'Back to account',
], ''); ?>

<div class="mb-6">
    <?php load_template('components/bnpl_status_card', ['centre' => $centre, 'variant' => 'full'], ''); ?>
</div>

<?php if (empty($plans) && !in_array($centre['state'], ['agreement', 'approved', 'active'], true)): ?>
    <?php load_template('components/section_header', ['title' => 'How Pay later works'], ''); ?>
    <ul class="m-0 mb-6 grid list-none gap-3 p-0 sm:grid-cols-3 sm:gap-4">
        <?php foreach ($howItWorks as $index => $step): ?>
            <li class="card">
                <span class="mb-3 flex size-10 items-center justify-center rounded-xl bg-primary-soft text-primary">
                    <i class="fas <?php echo $step['icon']; ?>" aria-hidden="true"></i>
                </span>
                <h3 class="m-0 text-base font-bold text-primary"><?php echo ($index + 1) . '. ' . htmlspecialchars($step['title']); ?></h3>
                <p class="mt-1 mb-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($step['text']); ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
<div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
    <?php load_template('balance_card', [
        'balance' => $balance,
        'link_label' => 'Top up wallet',
        'link_href' => url('/wallet'),
    ], ''); ?>

    <?php load_template('components/stat_card', [
        'icon' => 'fa-calendar-check',
        'label' => 'Next payment',
        'value' => $nextDue === null ? 'None due' : format_money($nextDue['amount']),
        'note' => $dueNote,
        'tone' => $dueTone,
    ], ''); ?>

    <?php load_template('components/stat_card', [
        'icon' => 'fa-hourglass-half',
        'label' => 'Left to pay',
        'value' => format_money($outstanding),
        'note' => count($plans) . ' plan' . (count($plans) === 1 ? '' : 's'),
    ], ''); ?>
</div>

<section class="card mb-8">
    <?php load_template('components/card_title', [
        'icon' => 'fa-circle-info',
        'title' => 'How collection works',
        'subtitle' => 'Each payment is taken on the date it falls due. You can always pay one early.',
    ], ''); ?>

    <p class="mb-3 text-sm text-muted-foreground">
        The first payment is taken at the checkout and the rest on your pay day each month. We try
        the wallet first, then your saved card, once a day, and give up after <?php echo (int) $settings['max_attempts']; ?> attempts.
    </p>

    <p class="m-0 flex flex-wrap items-center gap-2 text-sm">
        <?php if ($card === ''): ?>
            <span class="pill failed">No saved card</span>
            <span class="text-muted-foreground">Keep your wallet funded, or pay an instalment here with a card to leave one on file.</span>
        <?php else: ?>
            <span class="pill paid">Card on file</span>
            <span class="text-muted-foreground"><?php echo htmlspecialchars($card); ?></span>
        <?php endif; ?>
    </p>
</section>

<?php endif; ?>

<?php if (!empty($plans)): ?>
    <?php load_template('components/section_header', ['title' => 'Your plans'], ''); ?>

    <div class="space-y-4">
        <?php foreach ($plans as $plan): ?>
            <?php
            $paidCount = 0;
            foreach ($plan['installments'] as $installment) {
                if ($installment['status'] == 'paid') {
                    $paidCount++;
                }
            }
            $intervals = max(1, (int) $plan['intervals']);
            $percent = (int) round($paidCount / $intervals * 100);
            ?>
            <article class="card-flush">
                <div class="p-4 sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="m-0 text-base font-bold text-primary sm:text-lg">
                                <?php if ($plan['order'] !== null): ?>
                                    <a class="hover:underline" href="<?php echo url('/order?reference=' . urlencode($plan['order']['reference'])); ?>">
                                        Order <?php echo htmlspecialchars($plan['order']['reference']); ?>
                                    </a>
                                <?php else: ?>
                                    Plan <?php echo htmlspecialchars($plan['reference']); ?>
                                <?php endif; ?>
                            </h3>
                            <p class="mt-1 mb-0 text-xs text-muted-foreground sm:text-sm">
                                <?php echo format_money((float) $plan['total']); ?> over
                                <?php echo (int) $plan['intervals']; ?> payments &middot; opened
                                <?php echo htmlspecialchars(date('j M Y', strtotime(substr($plan['created_at'], 0, 10)))); ?>
                            </p>
                        </div>
                        <span class="pill <?php echo htmlspecialchars($plan['status']); ?>"><?php echo htmlspecialchars($plan['status']); ?></span>
                    </div>

                    <div class="mt-4 flex items-end justify-between gap-3">
                        <p class="m-0 text-sm text-muted-foreground">
                            <?php echo $paidCount; ?> of <?php echo (int) $plan['intervals']; ?> paid
                        </p>
                        <p class="m-0 text-sm">
                            <span class="text-muted-foreground">Left to pay</span>
                            <span class="price ml-1 text-base"><?php echo format_money((float) $plan['outstanding']); ?></span>
                        </p>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-muted" role="progressbar"
                         aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100"
                         aria-label="Plan progress">
                        <div class="h-full rounded-full bg-secondary" style="width:<?php echo $percent; ?>%"></div>
                    </div>
                </div>

                <ul class="m-0 list-none divide-y border-t p-0">
                    <?php foreach ($plan['installments'] as $installment): ?>
                        <?php $isPaid = $installment['status'] == 'paid'; ?>
                        <li class="flex flex-wrap items-center gap-3 p-3 sm:p-4">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-bold <?php echo $isPaid ? 'bg-success-soft text-success' : 'bg-primary-soft text-primary'; ?>">
                                <?php if ($isPaid): ?>
                                    <i class="fas fa-check" aria-hidden="true"></i>
                                <?php else: ?>
                                    <?php echo (int) $installment['position']; ?>
                                <?php endif; ?>
                            </span>

                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-foreground">
                                    Payment <?php echo (int) $installment['position']; ?> of <?php echo (int) $plan['intervals']; ?>
                                </span>
                                <span class="block text-xs text-muted-foreground">
                                    Expected <?php echo htmlspecialchars(date('j M Y', strtotime(substr($installment['due_at'], 0, 10)))); ?>
                                </span>
                                <span class="mt-1 flex flex-wrap items-center gap-2">
                                    <span class="pill <?php echo htmlspecialchars($installment['status']); ?>"><?php echo htmlspecialchars($installment['status']); ?></span>
                                    <?php if ($isPaid && $installment['channel'] !== ''): ?>
                                        <span class="text-xs text-muted-foreground">by <?php echo htmlspecialchars($installment['channel']); ?></span>
                                    <?php endif; ?>
                                </span>
                                <?php if (!$isPaid && $installment['last_error'] !== ''): ?>
                                    <span class="mt-1 block text-xs text-destructive"><?php echo htmlspecialchars($installment['last_error']); ?></span>
                                <?php endif; ?>
                            </span>

                            <span class="shrink-0 text-sm font-bold text-foreground amount"><?php echo format_money((float) $installment['amount']); ?></span>

                            <?php if (!$isPaid): ?>
                                <form class="w-full sm:w-auto" method="POST" action="<?php echo url('/bnpl/pay'); ?>">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="installment_id" value="<?php echo (int) $installment['id']; ?>">
                                    <button class="btn btn-sm btn-block sm:w-auto" type="submit">Pay now</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php endif; ?>

<?php
fe_stop();
