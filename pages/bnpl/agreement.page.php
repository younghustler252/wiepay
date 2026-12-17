<?php

$method = get_request_method();

if ($method === 'POST') {
    PayLaterModule_accept();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = PayLaterModule_agreement();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto max-w-xl">
    <?php load_template('components/page_header', [
        'title' => 'Pay later agreement',
        'subtitle' => 'Read this, then accept to switch Pay later on.',
        'back_href' => url('/bnpl'),
        'back_label' => 'Pay later',
    ], ''); ?>

    <form class="card" method="POST" action="<?php echo url('/bnpl/agreement'); ?>">
        <?php csrf_field(); ?>
        <h2 class="mt-0 text-lg font-bold">What you are approved for</h2>
        <dl class="grid grid-cols-2 gap-3 rounded-xl bg-muted p-3 text-sm">
            <div><dt class="text-xs text-muted-foreground">Up to, in total</dt><dd class="m-0 font-bold text-primary"><?php echo format_money((float) $standing['available']); ?></dd></div>
            <div><dt class="text-xs text-muted-foreground">Most a month</dt><dd class="m-0 font-bold text-primary"><?php echo format_money((float) $standing['monthly']); ?></dd></div>
            <div class="col-span-2"><dt class="text-xs text-muted-foreground">Longest plan</dt><dd class="m-0 font-bold text-primary"><?php echo (int) $standing['months']; ?> payments</dd></div>
        </dl>

        <h2 class="text-lg font-bold">The terms</h2>
        <ol class="mb-4 grid gap-2 pl-5 text-sm text-muted-foreground">
            <li>Pay later lets you split an eligible order into instalments. It is optional, and wallet and card payments are not affected.</li>
            <li>The most you can owe, the most you can pay in a month and the longest plan are the figures above. They are set by the salary we verified and can change.</li>
            <?php if (!empty($standing['starter'])): ?>
                <li>Your limit is smaller until you have repaid your first plan in full.</li>
            <?php endif; ?>
            <li>The first part is paid at checkout. The rest falls due on your pay day, and you agree to pay each instalment by its due date.</li>
            <li>If an instalment is more than a day late, you cannot start a new plan until it is cleared.</li>
            <li>Your salary stays verified for <?php echo (int) $validMonths; ?> months. After that you will need to send new details before you can start a new plan.</li>
            <li>The documents you sent must be genuine. We may stop Pay later on your account if they are not.</li>
        </ol>
        <p class="text-xs text-muted-foreground">Agreement version <?php echo htmlspecialchars($version); ?></p>

        <label class="mb-4 flex items-start gap-3 text-sm font-semibold">
            <input class="mt-1 size-5" type="checkbox" name="agree" value="1" required>
            <span>I have read the terms above and I accept them.</span>
        </label>
        <button class="btn w-full" type="submit">Accept and activate Pay later</button>
    </form>
</div>
<?php fe_stop(); ?>
