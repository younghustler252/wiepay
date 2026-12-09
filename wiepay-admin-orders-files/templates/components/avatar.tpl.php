<?php
// Initials in a soft coloured disc. The colour comes from the name, so the same
// person looks the same on every screen.
$name = trim((string) ($name ?? ''));
$size = (string) ($size ?? 'md');
$words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
$initials = $name === '' ? '?' : strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
$tones = [
    'bg-primary-soft text-primary',
    'bg-success-soft text-success',
    'bg-brand-orange-soft text-brand-orange-foreground',
    'bg-info-soft text-info',
    'bg-warning-soft text-warning-foreground',
];
$tone = $tones[abs(crc32(strtolower($name))) % count($tones)];
$sizes = ['sm' => 'size-7 text-[10px]', 'md' => 'size-10 text-sm', 'lg' => 'size-12 text-base'];
?>
<span class="inline-flex shrink-0 items-center justify-center rounded-full font-bold <?php echo $sizes[$size] ?? $sizes['md']; ?> <?php echo $tone; ?>"
      <?php echo $name !== '' ? 'title="' . htmlspecialchars($name) . '"' : ''; ?> aria-hidden="true"><?php echo htmlspecialchars($initials); ?></span>
