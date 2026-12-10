<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BackOfficeModule_merchant();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$statusLabel = $statuses[$application['status']] ?? $application['status'];
$rows = [
    ['Owner', $application['owner_name']],
    ['Sells as', Merchant_sellerTypes()[$application['seller_type']] ?? $application['seller_type']],
    ['Payout account', Wallet_payoutAccountReady($payout) ? $payout['bank_name'] . ' · ' . $payout['account_number'] . ' · ' . $payout['account_name'] : 'Not saved'],
    ['Contact', $application['owner_email'], (strpos($application['owner_email'], '@') !== false ? 'mailto:' : 'tel:') . $application['owner_email']],
    ['Phone', (string) ($application['business_phone'] ?: '')],
    ['Registration', (string) ($application['registration_number'] ?: '')],
    ['Address', (string) $application['business_address']],
];
if ($application['review_note']) { $rows[] = ['Last note', $application['review_note']]; }
$fileIcons = ['pdf' => 'fa-file-pdf'];
?>
<?php load_template('components/page_header', [
    'title' => $application['business_name'],
    'subtitle' => 'Applied ' . date('j M Y', strtotime($application['created_at'])) . ($application['reviewed_at'] ? ' · reviewed ' . date('j M Y', strtotime($application['reviewed_at'])) : ''),
    'back_href' => url('/admin/merchants'),
    'back_label' => 'Applications',
], ''); ?>

<div class="-mt-2 mb-6 flex flex-wrap items-center gap-2">
    <span class="pill <?php echo htmlspecialchars($application['status']); ?>"><?php echo htmlspecialchars($statusLabel); ?></span>
    <span class="text-xs text-muted-foreground"><?php echo count($products); ?> product<?php echo count($products) === 1 ? '' : 's'; ?> &middot; <?php echo count($documents); ?> document<?php echo count($documents) === 1 ? '' : 's'; ?></span>
</div>

<div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] lg:gap-6">

    <div class="space-y-5">
        <section class="card">
            <h2 class="mb-4 flex items-center gap-3 text-base font-bold">
                <?php load_template('components/avatar', ['name' => $application['business_name'], 'size' => 'md'], ''); ?>
                Business details
            </h2>
            <?php load_template('components/detail_list', ['rows' => $rows], ''); ?>
        </section>

        <section class="card">
            <h2 class="mb-4 text-base font-bold">KYC documents</h2>
            <?php if (empty($documents)): ?>
                <p class="muted m-0 text-sm">No documents attached.</p>
            <?php else: ?>
                <ul class="m-0 grid list-none gap-2.5 p-0">
                    <?php foreach ($documents as $document): ?>
                        <li>
                            <a class="flex items-center gap-3 rounded-xl border p-3 text-foreground transition-colors hover:bg-accent hover:no-underline"
                               href="<?php echo url('/media/kyc-document?id=' . (int) $document['id']); ?>" data-no-soft target="_blank" rel="noopener">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-soft text-primary"><i class="fas fa-file-lines" aria-hidden="true"></i></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold"><?php echo htmlspecialchars($documentTypes[$document['type']] ?? $document['type']); ?></span>
                                    <span class="block truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($document['original_name']); ?> &middot; <?php echo round(((int) $document['size']) / 1024); ?> KB</span>
                                </span>
                                <i class="fas fa-arrow-up-right-from-square text-xs text-muted-foreground" aria-hidden="true"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="card-flush">
            <h2 class="m-0 px-4 pb-1 pt-4 text-base font-bold sm:px-5">Their products</h2>
            <?php if (empty($products)): ?>
                <p class="muted m-0 px-4 pb-4 pt-2 text-sm sm:px-5">Nothing listed by this merchant.</p>
            <?php else: ?>
                <ul class="m-0 mt-2 list-none divide-y border-t p-0">
                    <?php foreach ($products as $product): ?>
                        <?php $visible = $product['status'] == 'published' && $application['status'] == 'approved'; ?>
                        <li class="flex items-center justify-between gap-3 px-4 py-3 sm:px-5">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold"><?php echo htmlspecialchars($product['name']); ?></span>
                                <span class="text-xs text-muted-foreground"><?php echo format_money((float) $product['price']); ?> &middot; <?php echo (int) $product['stock']; ?> in stock</span>
                            </span>
                            <span class="pill <?php echo $visible ? 'approved' : 'blacklisted'; ?> shrink-0"><?php echo $visible ? 'Visible' : 'Hidden'; ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <div class="space-y-5 lg:sticky lg:top-24">
        <section class="card">
            <h2 class="mb-4 text-base font-bold">Decision</h2>
        <?php if ($application['status'] != 'approved' && can('merchants.approve')): ?>
            <form method="POST" action="<?php echo url('/admin/merchants/approve'); ?>" class="mb-5 border-b pb-5 last:mb-0 last:border-0 last:pb-0">
                <?php csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $application['id']; ?>">
                <div class="field">
                    <label class="label" for="approve_note">Note (optional)</label>
                    <input class="input" id="approve_note" type="text" name="note" placeholder="Documents checked">
                </div>
                <button class="btn btn-accent btn-block" type="submit">Approve and let them sell</button>
            </form>
        <?php endif; ?>

        <?php if ($application['status'] == 'pending' && can('merchants.reject')): ?>
            <form method="POST" action="<?php echo url('/admin/merchants/reject'); ?>" class="mb-5 border-b pb-5 last:mb-0 last:border-0 last:pb-0">
                <?php csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $application['id']; ?>">
                <div class="field">
                    <label class="label" for="reject_reason">Reason (required)</label>
                    <input class="input" id="reject_reason" type="text" name="reason"
                           placeholder="ID document was unreadable" required>
                </div>
                <button class="btn btn-ghost btn-block" type="submit">Reject application</button>
            </form>
        <?php endif; ?>

        <?php if ($application['status'] == 'approved' && can('merchants.blacklist')): ?>
            <form method="POST" action="<?php echo url('/admin/merchants/blacklist'); ?>">
                <?php csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $application['id']; ?>">
                <div class="field">
                    <label class="label" for="blacklist_reason">Reason (required)</label>
                    <input class="input" id="blacklist_reason" type="text" name="reason"
                           placeholder="Selling counterfeit goods" required>
                </div>
                <button class="btn btn-danger btn-block" type="submit">Blacklist merchant</button>
                <p class="muted text-xs mt-3 mb-0">
                    Their products stop showing to customers straight away. Nothing is deleted.
                </p>
            </form>
        <?php endif; ?>

        <?php if ($application['status'] == 'blacklisted' && can('merchants.blacklist')): ?>
            <form method="POST" action="<?php echo url('/admin/merchants/reinstate'); ?>">
                <?php csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo (int) $application['id']; ?>">
                <div class="field">
                    <label class="label" for="reinstate_note">Note (optional)</label>
                    <input class="input" id="reinstate_note" type="text" name="note" placeholder="Appeal upheld">
                </div>
                <button class="btn btn-accent btn-block" type="submit">Reinstate merchant</button>
            </form>
        <?php endif; ?>


            <?php if (!can('merchants.approve') && !can('merchants.reject') && !can('merchants.blacklist')): ?>
                <p class="muted m-0 text-sm">Your role can view applications but not decide on them.</p>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2 class="mb-4 text-base font-bold">History</h2>
            <?php if (empty($log)): ?>
                <p class="muted m-0 text-sm">No decisions recorded yet.</p>
            <?php else: ?>
                <ol class="m-0 list-none space-y-4 p-0">
                    <?php foreach ($log as $entry): ?>
                        <li class="flex gap-3">
                            <?php load_template('components/avatar', ['name' => $entry['admin_name'] ?? 'System', 'size' => 'sm'], ''); ?>
                            <span class="min-w-0 text-sm">
                                <span class="block"><strong><?php echo htmlspecialchars($entry['admin_name'] ?? 'System'); ?></strong>
                                    <span class="pill ml-1"><?php echo htmlspecialchars($entry['action']); ?></span></span>
                                <?php if (!empty($entry['note'])): ?><span class="mt-0.5 block text-muted-foreground"><?php echo htmlspecialchars($entry['note']); ?></span><?php endif; ?>
                                <span class="block text-xs text-muted-foreground"><?php echo htmlspecialchars(date('j M Y, g:ia', strtotime($entry['created_at']))); ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php
admin_stop();
