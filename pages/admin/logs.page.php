<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = LogModule_admin();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$limits = [200, 500, 1000];
$tabs = [];
foreach ($limits as $l) { $tabs[] = ['label' => (string) $l, 'href' => url('/admin/logs?limit=' . $l), 'active' => (int) $log['limit'] === $l]; }
?>
<?php load_template('components/page_header', [
    'title' => 'Application logs',
    'subtitle' => 'Lines the app wrote to storage/logs/app.log, newest first. Verification codes appear here while mail is in log mode.',
], ''); ?>

<div class="card mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <p class="m-0 text-sm text-muted-foreground">
        <?php if (!$log['exists']): ?>
            No log file yet.
        <?php elseif (!$log['readable']): ?>
            The log file exists but cannot be read.
        <?php else: ?>
            Showing <strong class="text-foreground"><?php echo (int) $log['shown']; ?></strong> of <?php echo (int) $log['total']; ?> lines
            &middot; <?php echo number_format((int) $log['size']); ?> bytes
            <?php if ($log['modified_at'] !== null): ?>&middot; updated <?php echo htmlspecialchars($log['modified_at']); ?><?php endif; ?>
        <?php endif; ?>
    </p>
    <div class="flex items-center gap-2">
        <?php load_template('components/segmented', ['items' => $tabs, 'aria' => 'Lines to show'], ''); ?>
        <a class="btn btn-sm btn-ghost" href="<?php echo url('/admin/logs?limit=' . (int) $log['limit']); ?>"><i class="fas fa-rotate-right" aria-hidden="true"></i> Refresh</a>
    </div>
</div>

<?php if (empty($log['lines'])): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-scroll', 'title' => 'Nothing logged yet', 'text' => 'Lines appear here as the app runs.'], ''); ?>
<?php else: ?>
    <div class="overflow-hidden rounded-2xl border bg-brand-deep">
        <pre class="m-0 max-h-[70vh] overflow-auto p-4 font-mono text-xs leading-relaxed whitespace-pre-wrap break-words text-white/85 sm:p-5"><?php
            foreach ($log['lines'] as $line) {
                $tone = stripos($line, 'fail') !== false || stripos($line, 'error') !== false ? 'text-red-300' : (strpos($line, 'MAIL') !== false ? 'text-emerald-300' : '');
                echo '<span class="' . $tone . '">' . htmlspecialchars($line) . "</span>\n";
            }
        ?></pre>
    </div>
<?php endif; ?>

<?php
admin_stop();
