<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

fe_start(['flash' => take_flash()]);

$appConfig = load_config('app');
$platform = $appConfig['name'] ?? 'WiePay';
$stats = [
    ['One', 'Shared marketplace'],
    ['Many', 'Independent sellers'],
    ['BNPL', 'Flexible payments'],
];
?>
<div class="mx-auto max-w-4xl py-4 sm:py-10">
    <p class="m-0 font-mono text-xs font-semibold uppercase tracking-widest text-secondary">About <?php echo htmlspecialchars($platform); ?></p>
    <h1 class="mt-3 text-3xl font-extrabold tracking-tighter text-foreground sm:text-5xl">
        Commerce that meets people where they are.
    </h1>
    <p class="mt-6 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg">
        <?php echo htmlspecialchars($platform); ?> brings independent merchants together under one marketplace.
        Every product carries its seller's name, so you know whose business you are buying from.
    </p>
    <p class="mt-4 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg">
        Browse tech, fashion, and home products, build one basket across sellers, and choose how to pay.
        Buy now, pay later is part of the shopping experience, not a separate destination.
    </p>

    <dl class="mt-10 grid gap-4 sm:grid-cols-3">
        <?php foreach ($stats as [$figure, $label]): ?>
            <div class="card flex flex-col">
                <dt class="order-2 mt-1 text-sm text-muted-foreground"><?php echo htmlspecialchars($label); ?></dt>
                <dd class="order-1 m-0 text-3xl font-extrabold tracking-tighter text-primary"><?php echo htmlspecialchars($figure); ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <div class="mt-10 flex flex-wrap gap-3">
        <a class="btn btn-accent" href="<?php echo url('/products'); ?>">Start shopping</a>
        <a class="btn btn-ghost" href="<?php echo url('/support'); ?>">Talk to support</a>
    </div>
</div>
<?php
fe_stop();
