<?php
// Renders the customer's Pay later status from the BnplModule_centre() view-model.
// It never decides eligibility and never invents a limit: every figure shown comes
// from $centre. variant "invite" is the optional dashboard invitation (adds "Not now").
$centre = $centre ?? ['state' => 'not_applied', 'can_apply' => true];
$variant = (string) ($variant ?? 'full');
$next = (string) ($next ?? '/account');
$state = (string) ($centre['state'] ?? 'not_applied');
$reason = trim((string) ($centre['reason'] ?? ''));
$canApply = !empty($centre['can_apply']);
$needsVerify = !empty($centre['needs_verify']);

$copy = [
    'not_applied' => ['pill' => '', 'title' => 'Spread the cost of bigger purchases',
        'text' => 'Pay later is for salary earners. Apply once with proof of your salary. It is optional and never affects normal shopping, your wallet or card payments.'],
    'under_review' => ['pill' => 'pending', 'title' => 'Application under review',
        'text' => 'We are checking your salary documents and will text you the result. You can keep shopping as usual meanwhile.'],
    'agreement' => ['pill' => 'pending', 'title' => 'Approved. One step left',
        'text' => 'Read and accept your Pay later agreement to switch it on. Until then Pay later cannot be used at checkout.'],
    'approved' => ['pill' => 'approved', 'title' => 'Pay later is active',
        'text' => 'Choose Pay in instalments at checkout when an order qualifies.'],
    'active' => ['pill' => 'active', 'title' => 'Pay later',
        'text' => 'You have a plan running. You can start another at checkout while you are within your limit.'],
    'declined' => ['pill' => 'failed', 'title' => 'Not approved this time',
        'text' => 'We could not approve Pay later from your last application. You can keep shopping with your wallet or card, or apply again.'],
    'expired' => ['pill' => 'pending', 'title' => 'Your salary details need renewing',
        'text' => 'Salary details are only trusted for a while. Send new ones to keep paying later.'],
    'ineligible' => ['pill' => 'failed', 'title' => 'Not available at your salary level',
        'text' => 'Your wallet and card still work as normal.'],
    'overdue' => ['pill' => 'failed', 'title' => 'Pay later is paused',
        'text' => 'New instalment plans are paused until your overdue payment is cleared. Your wallet and card still work.'],
];
$view = $copy[$state] ?? $copy['not_applied'];
$pillLabels = ['under_review' => 'Under review', 'agreement' => 'Accept to activate', 'approved' => 'Active', 'active' => 'Active', 'declined' => 'Not approved',
    'expired' => 'Renew', 'ineligible' => 'Not eligible', 'overdue' => 'Overdue'];
$applyLabels = ['not_applied' => 'Apply for Pay later', 'declined' => 'Apply again', 'expired' => 'Send new salary details'];
$showMoney = $state === 'approved' || $state === 'active';
$showDetail = $reason !== '' && in_array($state, ['declined', 'ineligible', 'overdue', 'not_applied'], true);
$compact = $variant === 'invite';
?>
<section class="card relative" aria-label="Pay later status" data-bnpl-state="<?php echo htmlspecialchars($state); ?>">
    <div class="flex items-start gap-3">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
            <i class="fas fa-calendar-check" aria-hidden="true"></i>
        </span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <p class="m-0 text-xs font-bold uppercase tracking-wide text-muted-foreground">Pay later</p>
                <?php if ($view['pill'] !== ''): ?>
                    <span class="pill <?php echo $view['pill']; ?>"><?php echo htmlspecialchars($pillLabels[$state] ?? ''); ?></span>
                <?php endif; ?>
            </div>
            <h2 class="mt-1 mb-1 text-lg font-extrabold text-primary"><?php echo htmlspecialchars($view['title']); ?></h2>
            <p class="m-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($view['text']); ?></p>
            <?php if ($showDetail): ?>
                <p class="mt-2 mb-0 text-sm text-foreground"><?php echo htmlspecialchars($reason); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($showMoney && isset($centre['available'])): ?>
        <dl class="mt-4 mb-0 grid grid-cols-2 gap-3 rounded-xl bg-muted p-3 text-sm">
            <div><dt class="text-xs text-muted-foreground">You can pay later for up to</dt><dd class="m-0 font-bold text-primary"><?php echo format_money((float) $centre['available']); ?></dd></div>
            <?php if (isset($centre['monthly'])): ?>
                <div><dt class="text-xs text-muted-foreground">Most a month</dt><dd class="m-0 font-bold text-primary"><?php echo format_money((float) $centre['monthly']); ?><?php echo !empty($centre['months']) ? ' <span class="font-normal text-muted-foreground">for up to ' . (int) $centre['months'] . ' payments</span>' : ''; ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($centre['next_due']['due_on'])): ?>
                <div class="col-span-2"><dt class="text-xs text-muted-foreground">Next payment</dt>
                    <dd class="m-0 font-bold text-primary"><?php echo format_money((float) $centre['next_due']['amount']); ?> on <?php echo htmlspecialchars(date('j M Y', strtotime($centre['next_due']['due_on']))); ?></dd></div>
            <?php endif; ?>
        </dl>
        <?php if (!empty($centre['starter'])): ?>
            <p class="mt-2 mb-0 text-xs text-muted-foreground">Your limit grows once you have repaid your first plan.</p>
        <?php endif; ?>
    <?php elseif ($state === 'overdue' && !empty($centre['next_due']['due_on'])): ?>
        <p class="mt-3 mb-0 text-sm font-bold text-primary">Next payment: <?php echo format_money((float) $centre['next_due']['amount']); ?> on <?php echo htmlspecialchars(date('j M Y', strtotime($centre['next_due']['due_on']))); ?></p>
    <?php endif; ?>

    <div class="mt-4 flex flex-wrap items-center gap-2">
        <?php if ($canApply && $needsVerify): ?>
            <a class="btn" href="<?php echo url('/verify'); ?>">Verify your phone to apply</a>
        <?php elseif ($canApply): ?>
            <a class="btn" href="<?php echo url('/bnpl/apply'); ?>"><?php echo htmlspecialchars($applyLabels[$state] ?? 'Apply for Pay later'); ?></a>
        <?php elseif ($state === 'agreement'): ?>
            <a class="btn" href="<?php echo url('/bnpl/agreement'); ?>">Review and accept</a>
        <?php elseif ($state === 'overdue' && $variant !== 'full'): ?>
            <a class="btn" href="<?php echo url('/bnpl'); ?>">Pay now</a>
        <?php endif; ?>

        <?php if ($compact): ?>
            <form method="post" action="<?php echo url('/bnpl/dismiss'); ?>" class="m-0">
                <?php csrf_field(); ?>
                <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>">
                <button class="btn btn-ghost" type="submit">Not now</button>
            </form>
            <a class="action-link ml-auto" href="<?php echo url('/bnpl'); ?>">Learn more</a>
        <?php endif; ?>
    </div>

</section>
