<?php
// The one wallet balance block. Account, wallet, withdraw and instalments all use
// it so the balance always looks the same. Actions are optional buttons:
// ['label' => '', 'href' => '', 'icon' => 'fa-plus', 'kind' => 'accent|ghost', 'class' => ''].
$label = (string) ($label ?? 'Wallet balance');
$balance = (float) ($balance ?? 0);
$linkLabel = (string) ($link_label ?? '');
$linkHref = (string) ($link_href ?? '');
$actions = $actions ?? [];
if (empty($actions) && $linkLabel !== '' && $linkHref !== '') {
    $actions = [['label' => $linkLabel, 'href' => $linkHref, 'icon' => 'fa-arrow-right', 'kind' => 'ghost', 'icon_after' => true]];
}
?>
<section class="brand-band relative overflow-hidden rounded-3xl p-5 shadow-pop sm:p-6" aria-label="<?php echo htmlspecialchars($label); ?>">
    <svg class="pointer-events-none absolute -bottom-12 -right-8 h-48 w-48 opacity-[.07]" viewBox="6 6 28 28" fill="none" aria-hidden="true">
        <path d="M10 15l5.2 12 4.8-8 4.8 8 5.2-12" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <p class="relative m-0 flex items-center gap-2 text-xs font-bold uppercase tracking-wider opacity-70">
        <i class="fas fa-wallet" aria-hidden="true"></i> <?php echo htmlspecialchars($label); ?>
    </p>
    <p class="amount relative mt-2 mb-0 text-4xl font-extrabold tracking-tight sm:text-5xl"><?php echo format_money($balance); ?></p>

    <?php if (!empty($actions)): ?>
        <div class="relative mt-6 grid gap-3 <?php echo count($actions) > 1 ? 'grid-cols-2' : 'grid-cols-1 sm:max-w-xs'; ?>">
            <?php foreach ($actions as $action): ?>
                <?php $accent = ($action['kind'] ?? 'ghost') === 'accent'; ?>
                <a class="btn min-h-12 <?php echo $accent
                        ? 'btn-accent'
                        : 'border-brand-deep-foreground/30 bg-brand-deep-foreground/10 text-brand-deep-foreground hover:bg-brand-deep-foreground/20'; ?> <?php echo htmlspecialchars($action['class'] ?? ''); ?>"
                   href="<?php echo htmlspecialchars($action['href']); ?>"<?php echo !empty($action['focus']) ? ' data-focus="' . htmlspecialchars($action['focus']) . '"' : ''; ?>>
                    <?php if (!empty($action['icon']) && empty($action['icon_after'])): ?><i class="fas <?php echo htmlspecialchars($action['icon']); ?> text-xs" aria-hidden="true"></i><?php endif; ?>
                    <?php echo htmlspecialchars($action['label']); ?>
                    <?php if (!empty($action['icon']) && !empty($action['icon_after'])): ?><i class="fas <?php echo htmlspecialchars($action['icon']); ?> text-xs" aria-hidden="true"></i><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
