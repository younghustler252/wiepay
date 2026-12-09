<?php
// A headline number with an icon tile. tone: default | success | warning | info | danger.
// Pass href to make the whole card a link, progress (0-100) for a thin bar.
$icon = (string) ($icon ?? 'fa-chart-simple');
$label = (string) ($label ?? '');
$value = (string) ($value ?? '');
$note = (string) ($note ?? '');
$tone = (string) ($tone ?? 'default');
$href = (string) ($href ?? '');
$progress = isset($progress) ? max(0, min(100, (int) $progress)) : null;
$tiles = [
    'default' => ['bg-primary-soft text-primary', 'bg-primary'],
    'success' => ['bg-success-soft text-success', 'bg-success'],
    'warning' => ['bg-brand-orange-soft text-brand-orange-foreground', 'bg-brand-orange'],
    'info' => ['bg-info-soft text-info', 'bg-info'],
    'danger' => ['bg-destructive/10 text-destructive', 'bg-destructive'],
];
[$tile, $bar] = $tiles[$tone] ?? $tiles['default'];
$tag = $href !== '' ? 'a' : 'div';
?>
<<?php echo $tag; ?> class="card group relative flex flex-col gap-3 overflow-hidden p-4 sm:p-5 <?php echo $href !== '' ? 'transition-shadow hover:no-underline hover:shadow-md' : ''; ?>"
    <?php echo $href !== '' ? 'href="' . htmlspecialchars($href) . '"' : ''; ?>>
    <div class="flex items-start justify-between gap-3">
        <p class="m-0 text-sm font-medium text-muted-foreground"><?php echo htmlspecialchars($label); ?></p>
        <span class="grid size-9 shrink-0 place-items-center rounded-xl text-sm <?php echo $tile; ?>">
            <i class="fas <?php echo htmlspecialchars($icon); ?>" aria-hidden="true"></i>
        </span>
    </div>
    <p class="m-0 font-display text-2xl font-extrabold leading-none sm:text-3xl tracking-tight text-foreground amount"><?php echo htmlspecialchars($value); ?></p>
    <?php if ($progress !== null): ?>
        <span class="block h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
            <span class="block h-full rounded-full <?php echo $bar; ?>" style="width: <?php echo $progress; ?>%"></span>
        </span>
    <?php endif; ?>
    <?php if ($note !== ''): ?>
        <p class="m-0 text-xs font-medium text-muted-foreground"><?php echo htmlspecialchars($note); ?></p>
    <?php endif; ?>
</<?php echo $tag; ?>>
