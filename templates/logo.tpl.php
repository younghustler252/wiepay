<?php
$logoOn       = ($logo['on'] ?? 'light') === 'dark' ? 'dark' : 'light';
$logoSize     = (int) ($logo['size'] ?? 40);
$logoWordmark = $logo['wordmark'] ?? true;
$logoName     = (string) ($logo['name'] ?? ($platform ?? 'Store'));
$logoSrc      = $logo['src'] ?? null;

$logoFirst = $logoName;
$logoSecond = '';
if (preg_match('/^([A-Z][a-z0-9]+)([A-Z][A-Za-z0-9]+)$/', $logoName, $logoParts)) {
    $logoFirst  = $logoParts[1];
    $logoSecond = $logoParts[2];
}

$logoTile = $logoOn === 'dark'
    ? 'fill:rgba(255,255,255,.12);stroke:rgba(255,255,255,.24);stroke-width:1'
    : 'fill:var(--brand-deep)';
$logoText = $logoOn === 'dark' ? 'text-brand-deep-foreground' : 'text-primary';
?>
<span class="inline-flex items-center gap-2.5">
    <?php if ($logoSrc): ?>
        <img src="<?php echo htmlspecialchars($logoSrc); ?>" alt="<?php echo $logoWordmark ? '' : htmlspecialchars($logoName); ?>"
             width="<?php echo $logoSize; ?>" height="<?php echo $logoSize; ?>"
             style="width:<?php echo $logoSize; ?>px;height:<?php echo $logoSize; ?>px"
             class="shrink-0 rounded-full object-contain"
             onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
    <?php endif; ?>
    <svg width="<?php echo $logoSize; ?>" height="<?php echo $logoSize; ?>" viewBox="0 0 40 40" fill="none"
         xmlns="http://www.w3.org/2000/svg" aria-hidden="true" class="shrink-0"<?php echo $logoSrc ? ' hidden' : ''; ?>>
        <rect x=".5" y=".5" width="39" height="39" rx="12" style="<?php echo $logoTile; ?>"/>
        <path d="M10 15l5.2 12 4.8-8 4.8 8 5.2-12" stroke="#fff" stroke-width="3.4"
              stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="20" cy="10.5" r="2.7" style="fill:var(--brand-orange)"/>
    </svg>
    <?php if ($logoWordmark): ?>
        <span class="text-xl font-extrabold leading-none tracking-tighter <?php echo $logoText; ?>"><?php
            echo htmlspecialchars($logoFirst);
            if ($logoSecond !== '') {
                echo '<span class="text-brand-orange">' . htmlspecialchars($logoSecond) . '</span>';
            }
        ?></span>
    <?php endif; ?>
</span>