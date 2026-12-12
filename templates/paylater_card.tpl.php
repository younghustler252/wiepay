<?php $standing = PayLater_standing((int) $account['id']); ?>
<section class="card mb-6">
    <?php if ($standing['state'] == 'ok'): ?>
        <p class="m-0 text-sm text-muted-foreground">You can pay later for up to</p>
        <p class="price m-0 text-2xl"><?php echo format_money($standing['available']); ?></p>
        <p class="mt-1 mb-0 text-sm text-muted-foreground">
            No more than <?php echo format_money($standing['monthly']); ?> a month, over up to <?php echo (int) $standing['months']; ?> payments.
            <?php if ($standing['starter']): ?>Your limit grows once you have repaid your first plan.<?php endif; ?>
        </p>
    <?php else: ?>
        <h2 class="m-0 text-base font-bold">Pay later is for salary earners</h2>
        <p class="mt-1 mb-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($standing['reason']); ?></p>
    <?php endif; ?>
    <?php if (PayLater_canApply($standing['profile'])): ?>
        <a class="btn btn-accent mt-4" href="<?php echo url('/bnpl/apply'); ?>">Apply to pay later</a>
    <?php endif; ?>
</section>
