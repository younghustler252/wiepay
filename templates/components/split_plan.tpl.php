<?php
// The payment plan for a price, drawn as one segment per payment with today's filled.
// compact: a line for a product card. full: the plan spelled out on the product page.
$total = (float) ($total ?? 0);
$variant = (string) ($variant ?? 'compact');

$plan = null;
if (function_exists('Bnpl_previews') && $total > 0) {
    try {
        $previews = Bnpl_previews($total);
        if (!empty($previews)) {
            $choice = function_exists('Bnpl_defaultChoice') ? (int) Bnpl_defaultChoice() : 0;
            $preview = $previews[$choice] ?? reset($previews);
            if ((int) $preview['count'] > 1) {
                $plan = $preview;
            }
        }
    } catch (Exception $e) {
        $plan = null;
    }
}
if ($plan === null) {
    return;
}

$count = (int) $plan['count'];
$first = (float) $plan['first'];
$later = (float) $plan['later'];
$even = abs($first - $later) < 0.01;
$days = 0;
if (function_exists('Bnpl_settings')) {
    $settings = Bnpl_settings();
    $days = (int) ($settings['interval_days'] ?? 0);
}
?>
<?php if ($variant === 'full'): ?>
    <div class="rounded-2xl bg-primary-soft p-4">
        <p class="m-0 text-sm font-bold text-primary">
            Pay <span class="amount"><?php echo format_money($first); ?></span> today
        </p>
        <div class="split split-lg mt-3" aria-hidden="true">
            <?php for ($i = 0; $i < $count; $i++): ?><i></i><?php endfor; ?>
        </div>
        <p class="mt-3 mb-0 text-xs text-muted-foreground">
            <?php if ($even): ?>
                <?php echo $count; ?> equal payments of <span class="amount font-semibold text-foreground"><?php echo format_money($first); ?></span><?php echo $days > 0 ? ', ' . $days . ' days apart' : ''; ?>.
            <?php else: ?>
                Then <span class="amount font-semibold text-foreground"><?php echo format_money($later); ?></span> &times; <?php echo $count - 1; ?><?php echo $days > 0 ? ', ' . $days . ' days apart' : ''; ?>.
            <?php endif; ?>
            <a class="font-semibold text-primary underline-offset-2 hover:underline" href="<?php echo url('/bnpl'); ?>">How it works</a>
        </p>
    </div>
<?php else: ?>
    <div class="mt-2.5">
        <div class="split" aria-hidden="true">
            <?php for ($i = 0; $i < $count; $i++): ?><i></i><?php endfor; ?>
        </div>
        <p class="m-0 mt-1.5 text-xs text-muted-foreground">
            <span class="amount font-semibold text-foreground"><?php echo format_money($first); ?></span> today
            <span aria-hidden="true">&middot;</span> <?php echo $count; ?> payments
        </p>
    </div>
<?php endif; ?>
