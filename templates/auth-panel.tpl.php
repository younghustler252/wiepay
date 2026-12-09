<?php
    $authPanel = $authPanel ?? [];
    $authPoints = $authPanel['points'] ?? [];
?>
<!-- auth page layout  -->

<aside class="brand-band relative hidden flex-col justify-between overflow-hidden rounded-3xl p-10 lg:flex">
    <svg class="pointer-events-none absolute -bottom-20 -right-16 h-96 w-96 opacity-[.08]" viewBox="6 6 28 28" fill="none" aria-hidden="true">
        <path d="M10 15l5.2 12 4.8-8 4.8 8 5.2-12" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <div class="relative">
        <h2 class="font-display text-4xl font-extrabold leading-tight tracking-tight text-white"><?php echo htmlspecialchars($authPanel['title'] ?? ''); ?></h2>
        <p class="mt-4 max-w-sm text-base leading-relaxed text-white/70"><?php echo htmlspecialchars($authPanel['text'] ?? ''); ?></p>
    </div>
    <ul class="relative mt-12 space-y-4">
        <?php foreach ($authPoints as $point): ?>
            <li class="flex items-center gap-3.5 text-sm font-semibold text-white/85">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white/10">
                    <i class="fas <?php echo htmlspecialchars($point[0]); ?> text-brand-orange" aria-hidden="true"></i>
                </span>
                <?php echo htmlspecialchars($point[1]); ?>
            </li>
        <?php endforeach; ?>
    </ul>
</aside>