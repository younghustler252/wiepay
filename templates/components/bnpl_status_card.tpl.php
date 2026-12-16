<?php
// Renders the customer's Pay later status from the BnplModule_centre() view-model.
// It never decides eligibility and never invents a limit: every figure shown comes
// from $centre. variant "invite" is the optional dashboard invitation (adds "Not now").
$centre = $centre ?? ['state' => 'not_applied', 'applications_open' => false];
$variant = (string) ($variant ?? 'full');
$next = (string) ($next ?? '/account');
$state = (string) ($centre['state'] ?? 'not_applied');
$applyHref = url('/bnpl/apply');
$open = !empty($centre['applications_open']);
$reason = trim((string) ($centre['reason'] ?? ''));

$copy = [
    'not_applied' => ['pill' => '', 'title' => 'Spread the cost of bigger purchases',
        'text' => 'Pay later is for approved customers. Applying is optional and never affects normal shopping, your wallet or card payments.'],
    'draft' => ['pill' => 'pending', 'title' => 'Finish your application',
        'text' => 'You started applying for Pay later. Pick up where you left off.'],
    'submitted' => ['pill' => 'pending', 'title' => 'Application received',
        'text' => 'We have your Pay later application and will review it soon.'],
    'under_review' => ['pill' => 'pending', 'title' => 'Application under review',
        'text' => 'We are reviewing your application. You can keep shopping as usual meanwhile.'],
    'needs_info' => ['pill' => 'pending', 'title' => 'We need a little more from you',
        'text' => 'Your application cannot move forward until you add the details we asked for.'],
    'approved' => ['pill' => 'approved', 'title' => 'You are approved for Pay later',
        'text' => 'Choose Pay later at checkout when an order qualifies.'],
    'active' => ['pill' => 'active', 'title' => 'Pay later',
        'text' => 'Your credit is active. Choose Pay later at checkout when an order qualifies.'],
    'declined' => ['pill' => 'failed', 'title' => 'Not approved this time',
        'text' => 'We could not approve Pay later right now. You can keep shopping with your wallet or card.'],
    'suspended' => ['pill' => 'failed', 'title' => 'Pay later is paused',
        'text' => 'Pay later is paused on your account. Your wallet and card still work as normal.'],
];
$view = $copy[$state] ?? $copy['not_applied'];
$pillLabels = ['draft' => 'In progress', 'submitted' => 'Submitted', 'under_review' => 'Under review', 'needs_info' => 'Action needed',
    'approved' => 'Approved', 'active' => 'Active', 'declined' => 'Not approved', 'suspended' => 'Paused'];
$actionable = in_array($state, ['draft', 'needs_info'], true) || $state === 'not_applied';
$showMoney = in_array($state, ['approved', 'active'], true) && isset($centre['limit']) && $centre['limit'] !== null;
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
            <?php if ($reason !== '' && in_array($state, ['declined', 'needs_info', 'suspended'], true)): ?>
                <p class="mt-2 mb-0 text-sm text-foreground"><?php echo htmlspecialchars($reason); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($showMoney): ?>
        <dl class="mt-4 mb-0 grid grid-cols-2 gap-3 rounded-xl bg-muted p-3 text-sm">
            <div><dt class="text-xs text-muted-foreground">Credit limit</dt><dd class="m-0 font-bold text-primary"><?php echo format_money((float) $centre['limit']); ?></dd></div>
            <?php if (isset($centre['available']) && $centre['available'] !== null): ?>
                <div><dt class="text-xs text-muted-foreground">Available</dt><dd class="m-0 font-bold text-primary"><?php echo format_money((float) $centre['available']); ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($centre['next_due']['due_on'])): ?>
                <div class="col-span-2"><dt class="text-xs text-muted-foreground">Next payment</dt>
                    <dd class="m-0 font-bold text-primary"><?php echo format_money((float) $centre['next_due']['amount']); ?> on <?php echo htmlspecialchars(date('j M Y', strtotime($centre['next_due']['due_on']))); ?></dd></div>
            <?php endif; ?>
        </dl>
    <?php endif; ?>

    <div class="mt-4 flex flex-wrap items-center gap-2">
        <?php if ($actionable && $open): ?>
            <a class="btn" href="<?php echo $applyHref; ?>"><?php echo $state === 'not_applied' ? 'Apply for Pay later' : 'Continue application'; ?></a>
        <?php elseif ($state === 'not_applied'): ?>
            <button class="btn" type="button" disabled aria-disabled="true">Apply for Pay later</button>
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

    <?php if ($state === 'not_applied' && !$open): ?>
        <p class="mt-3 mb-0 text-xs text-muted-foreground">Applications are not open yet. Nothing changes for your shopping in the meantime.</p>
    <?php endif; ?>
</section>
