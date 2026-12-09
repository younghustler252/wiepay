<p class="muted text-sm mb-4">
    Current:
    <span class="pill <?php echo htmlspecialchars($order['fulfillment_status']); ?>">
        <?php echo htmlspecialchars($order['fulfillment_label']); ?>
    </span>
</p>

<ol class="order-timeline m-0 p-0 list-none space-y-3">
    <?php foreach ($timeline as $step): ?>
        <li class="flex gap-3 items-start">
            <span class="order-timeline-dot <?php echo $step['done'] ? 'done' : ''; ?> <?php echo $step['current'] ? 'current' : ''; ?>"
                  aria-hidden="true"></span>
            <div class="min-w-0">
                <p class="m-0 text-sm font-medium <?php echo $step['done'] || $step['current'] ? 'text-gray-900' : 'muted'; ?>">
                    <?php echo htmlspecialchars($step['label']); ?>
                    <?php if ($step['current']): ?>
                        <span class="muted text-xs font-normal">· now</span>
                    <?php endif; ?>
                </p>
                <?php if (!empty($step['at'])): ?>
                    <p class="m-0 muted text-xs"><?php echo htmlspecialchars($step['at']); ?></p>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ol>
