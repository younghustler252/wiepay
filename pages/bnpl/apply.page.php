<?php

$method = get_request_method();

if ($method === 'POST') {
    PayLaterModule_apply();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = PayLaterModule_applyForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto max-w-xl">
    <?php load_template('components/page_header', [
        'title' => 'Apply to pay later',
        'subtitle' => 'For salary earners. An admin checks your documents before you can use it.',
        'back_href' => url('/bnpl'),
        'back_label' => 'Pay later',
    ], ''); ?>

    <form class="card" method="POST" action="<?php echo url('/bnpl/apply'); ?>" enctype="multipart/form-data">
        <?php csrf_field(); ?>
        <div class="field">
            <label class="label" for="employer">Where do you work?</label>
            <input class="input" id="employer" type="text" name="employer" required>
        </div>
        <div class="grid gap-x-4 sm:grid-cols-2">
            <div class="field">
                <label class="label" for="salary">Monthly take home pay (₦)</label>
                <input class="input" id="salary" type="text" name="salary" inputmode="numeric" required>
            </div>
            <div class="field">
                <label class="label" for="pay_day">Day of the month you are paid</label>
                <input class="input" id="pay_day" type="number" name="pay_day" min="1" max="31" required>
            </div>
        </div>
        <?php foreach ($documentTypes as $type => $label): ?>
            <div class="field">
                <label class="label" for="<?php echo htmlspecialchars($type); ?>"><?php echo htmlspecialchars($label); ?></label>
                <input class="input" id="<?php echo htmlspecialchars($type); ?>" type="file" name="<?php echo htmlspecialchars($type); ?>" accept="image/jpeg,image/png,application/pdf" required>
            </div>
        <?php endforeach; ?>
        <p class="muted mt-0 text-sm">We use these only to confirm your salary. Only you and our reviewers can open them.</p>
        <button class="btn btn-accent btn-block min-h-12" type="submit">Send application</button>
    </form>
</div>
<?php
fe_stop();
