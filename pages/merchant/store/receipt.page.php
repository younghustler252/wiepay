<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = StoreModule_receipt();
if (!is_array($data)) {
    return;
}
extract($data);
ob_start();

$walletMask = $walletCode === '' ? '' : '••••' . substr($walletCode, -4);

$line = function ($label, $value) {
    ?>
    <div class="flex justify-between gap-4 py-0.5">
        <span class="text-muted-foreground"><?php echo htmlspecialchars($label); ?></span>
        <span class="text-right"><?php echo htmlspecialchars($value); ?></span>
    </div>
    <?php
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt <?php echo htmlspecialchars($order['reference']); ?></title>
    <?php include 'templates/styles.tpl.php'; ?>
</head>
<body class="min-h-screen bg-muted px-4 py-6 print:bg-surface print:p-0">
    <?php if (!empty($flash)): ?>
        <div class="flash mx-auto max-w-sm <?php echo htmlspecialchars($flash['type']); ?> print:hidden">
            <?php echo htmlspecialchars($flash['message']); ?>
        </div>
    <?php endif; ?>

    <div class="mx-auto max-w-sm rounded-2xl border bg-surface p-5 font-mono text-[13px] text-foreground shadow-card print:max-w-none print:rounded-none print:border-0 print:p-0 print:shadow-none">
        <div class="text-center">
            <?php if ($order['status'] == 'paid'): ?>
                <span class="mx-auto mb-3 flex size-12 items-center justify-center rounded-full bg-success-soft text-success print:hidden">
                    <i class="fas fa-check text-lg" aria-hidden="true"></i>
                </span>
            <?php endif; ?>
            <h1 class="m-0 text-[15px] font-bold uppercase tracking-widest text-primary"><?php echo htmlspecialchars($application['business_name']); ?></h1>
            <p class="mt-1 mb-0 text-muted-foreground">
                <?php echo htmlspecialchars($application['business_address']); ?>
                <?php if (trim((string) $application['business_phone']) !== ''): ?>
                    <br><?php echo htmlspecialchars($application['business_phone']); ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="my-3 border-t border-dashed border-input"></div>

        <?php $line('Receipt', $order['reference']); ?>
        <?php $line('Date', $order['placed_at_label']); ?>
        <?php $line('Served to', $order['name']); ?>

        <div class="my-3 border-t border-dashed border-input"></div>

        <ul class="m-0 list-none space-y-2 p-0">
            <?php foreach ($items as $item): ?>
                <li class="flex justify-between gap-4">
                    <span class="min-w-0">
                        <?php echo htmlspecialchars($item['name']); ?><br>
                        <span class="text-muted-foreground">
                            <?php echo (int) $item['quantity']; ?> &times; <?php echo format_money((float) $item['price']); ?>
                        </span>
                    </span>
                    <span class="shrink-0 text-right"><?php echo format_money((float) $item['subtotal']); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="mt-3 flex justify-between gap-4 border-t pt-3 text-base font-bold text-primary">
            <span>Total</span>
            <span><?php echo format_money((float) $order['total']); ?></span>
        </div>

        <div class="my-3 border-t border-dashed border-input"></div>

        <?php $line('Paid by', 'Wallet'); ?>
        <?php if ($walletMask !== ''): ?>
            <?php $line('Wallet', $walletMask); ?>
        <?php endif; ?>
        <?php $line('Status', $order['status_label']); ?>

        <div class="my-3 border-t border-dashed border-input"></div>

        <p class="m-0 text-center text-muted-foreground">
            Thank you.<br>
            Sold through <?php echo htmlspecialchars($app['name'] ?? 'the platform'); ?>.<br>
            A copy is in the customer's order history.
        </p>
    </div>

    <div class="mx-auto mt-4 flex max-w-sm justify-center gap-2 print:hidden">
        <button class="btn" type="button" onclick="window.print()">
            <i class="fas fa-print" aria-hidden="true"></i> Print this receipt
        </button>
        <a class="btn btn-ghost" href="<?php echo url('/merchant/store'); ?>">Back to the counter</a>
    </div>
</body>
</html>

<?php
echo ob_get_clean();