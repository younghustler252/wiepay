<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

fe_start(['flash' => take_flash()]);
?>
<?php $appConfig = load_config('app'); ?>
<?php $platform = $appConfig['name'] ?? 'the store'; ?>
<?php
$supportEmail = trim((string) ($appConfig['support_email'] ?? ''));
$bnpl = Bnpl_settings();
$faq = [
    ['How do I pay?', 'At the checkout you can pay by card or bank transfer. When you are signed in you can also pay from your wallet, or split eligible orders into instalments.'],
    ['How do instalments work?', 'You pick how many payments at the checkout (' . implode(', ', $bnpl['choices']) . '). The first is taken today and the rest are collected ' . (int) $bnpl['interval_days'] . ' days apart, from your wallet when it covers the amount and from your saved card when it does not. You can pay any instalment early from the Pay later page.'],
    ['Where is my order?', 'Open your account and choose the order. Its page shows the payment status and delivery tracking.'],
    ['My verification code did not arrive', 'Codes expire after 15 minutes. Check your spam folder, then ask for a new code on the verification page.'],
    ['How do I top up my wallet?', 'Open your wallet and choose top up. Your email address has to be verified first.'],
    ['How do I start selling?', 'Create an account, then apply from the Sell page with your business details and identity documents. You can list products once the application is approved.'],
];
?>
<div class="mx-auto max-w-3xl">
    <?php load_template('components/page_header', [
        'title' => 'Support',
        'subtitle' => 'Answers to the questions we hear most',
    ], ''); ?>

    <div class="card-flush mb-6 divide-y">
        <?php foreach ($faq as $item): ?>
            <details class="group">
                <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-3 px-4 text-sm font-semibold text-foreground [&::-webkit-details-marker]:hidden">
                    <?php echo htmlspecialchars($item[0]); ?>
                    <i class="fas fa-chevron-down shrink-0 text-xs text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true"></i>
                </summary>
                <p class="m-0 px-4 pb-4 text-sm leading-relaxed text-muted-foreground"><?php echo htmlspecialchars($item[1]); ?></p>
            </details>
        <?php endforeach; ?>
    </div>

    <?php if ($supportEmail !== ''): ?>
        <section class="card flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                    <i class="fas fa-envelope" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <h2 class="m-0 text-base font-bold text-primary">Still need help?</h2>
                    <p class="m-0 text-sm text-muted-foreground">Write to us and mention your order reference if you have one.</p>
                </div>
            </div>
            <a class="btn" href="mailto:<?php echo htmlspecialchars($supportEmail); ?>"><?php echo htmlspecialchars($supportEmail); ?></a>
        </section>
    <?php endif; ?>
</div>

<?php
fe_stop();
