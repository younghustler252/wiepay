<?php

if (get_request_method() !== 'GET') {
    throw new Exception("404");
}

$data = PayLaterModule_adminView();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);

$rows = [
    ['Phone', $application['customer_phone']],
    ['Employer', $application['employer']],
    ['Paid on day', (string) $application['pay_day']],
    ['Salary they entered', format_money((float) $application['declared_salary'])],
];
if ($application['verified_salary'] !== null) {
    $rows[] = ['Verified salary', format_money((float) $application['verified_salary'])];
}
if ($application['review_note'] !== '') {
    $rows[] = ['Note', $application['review_note']];
}

load_template('components/page_header', [
    'title' => $application['customer_name'],
    'subtitle' => $statuses[$application['status']] . ' · applied ' . date('j M Y', strtotime($application['created_at'])),
    'back_href' => url('/admin/paylater'),
    'back_label' => 'Applications',
], '');
?>
<div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
    <div class="space-y-5">
        <section class="card"><?php load_template('components/detail_list', ['rows' => $rows], ''); ?></section>
        <section class="card">
            <h2 class="mb-4 text-base font-bold">Documents</h2>
            <?php foreach ($documents as $document): ?>
                <a class="mb-2 block rounded-xl border p-3 text-sm" href="<?php echo url('/media/paylater-document?id=' . (int) $document['id']); ?>" data-no-soft target="_blank" rel="noopener">
                    <?php echo htmlspecialchars($documentTypes[$document['type']] ?? $document['type']); ?>
                </a>
            <?php endforeach; ?>
        </section>
    </div>
    <?php if ($application['status'] == 'pending' && $canDecide): ?>
        <section class="card">
            <form class="mb-5 border-b pb-5" method="POST" action="<?php echo url('/admin/paylater/approve'); ?>">
                <?php csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $application['id']; ?>">
                <div class="field">
                    <label class="label" for="salary">Monthly salary shown on the documents (₦)</label>
                    <input class="input" id="salary" type="text" name="salary" inputmode="numeric" required>
                </div>
                <div class="field">
                    <label class="label" for="note">Note (optional)</label>
                    <input class="input" id="note" type="text" name="note">
                </div>
                <button class="btn btn-accent btn-block" type="submit">Approve</button>
            </form>
            <form method="POST" action="<?php echo url('/admin/paylater/reject'); ?>">
                <?php csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $application['id']; ?>">
                <div class="field">
                    <label class="label" for="reason">Reason (the customer is sent this)</label>
                    <input class="input" id="reason" type="text" name="reason" required>
                </div>
                <button class="btn btn-ghost btn-block" type="submit">Reject</button>
            </form>
        </section>
    <?php endif; ?>
</div>
<?php
admin_stop();
