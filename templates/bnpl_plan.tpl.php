<?php // The instalment plan as it appears beside the order it paid for. ?>
<p class="mb-3 flex flex-wrap items-center gap-2">
    <span class="pill <?php echo htmlspecialchars($plan['status']); ?>">
        <?php echo htmlspecialchars($statuses[$plan['status']] ?? $plan['status']); ?>
    </span>
    <span class="muted text-sm">
        <?php echo (int) $plan['intervals']; ?> payments, <?php echo (int) $plan['interval_days']; ?> days apart
    </span>
</p>

<?php foreach ($installments as $installment): ?>
    <div class="flex justify-between items-baseline text-sm mb-2 gap-3">
        <span>
            <?php echo (int) $installment['position']; ?>.
            <span class="muted"><?php echo htmlspecialchars(substr($installment['due_at'], 0, 10)); ?></span>
        </span>
        <span class="flex items-center gap-2 whitespace-nowrap">
            <?php echo format_money((float) $installment['amount']); ?>
            <span class="pill <?php echo htmlspecialchars($installment['status']); ?>">
                <?php echo htmlspecialchars($installment['status'] == 'pending' ? 'due' : $installment['status']); ?>
            </span>
        </span>
    </div>
<?php endforeach; ?>

<hr class="my-3 border-gray-200">

<div class="flex justify-between text-sm font-semibold">
    <span>Left to pay</span>
    <span class="price"><?php echo format_money((float) $outstanding); ?></span>
</div>

<p class="muted text-sm mt-3 mb-0">
    <a class="text-primary hover:underline" href="<?php echo url('/bnpl'); ?>">Manage instalments</a>
</p>
