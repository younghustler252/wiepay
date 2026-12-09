<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CronModule_admin();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$dueCount = 0;
foreach ($jobs as $job) { if ($job['due']) { $dueCount++; } }
?>
<?php load_template('components/page_header', [
    'title' => 'Scheduled jobs',
    'subtitle' => 'Run php cron.php once a minute and each job decides whether its interval has come round.',
], ''); ?>

<div class="mb-5 grid grid-cols-2 gap-3 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-clock-rotate-left', 'label' => 'Jobs registered', 'value' => (string) count($jobs)], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-bolt', 'label' => 'Due now', 'value' => (string) $dueCount, 'tone' => $dueCount > 0 ? 'warning' : 'success', 'note' => $dueCount > 0 ? 'Waiting for the next cron tick' : 'Everything is up to date'], ''); ?>
</div>

<?php if (empty($jobs)): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-clock', 'title' => 'No scheduled jobs', 'text' => 'No module has registered one.'], ''); ?>
<?php else: ?>
    <div class="mb-8 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($jobs as $job): ?>
            <article class="card flex flex-col gap-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="m-0 text-base font-bold"><?php echo htmlspecialchars($job['label']); ?></h2>
                        <code class="text-xs text-muted-foreground"><?php echo htmlspecialchars($job['key']); ?></code>
                    </div>
                    <span class="pill <?php echo $job['due'] ? 'pending' : 'paid'; ?> shrink-0"><?php echo $job['due'] ? 'Due' : 'Waiting'; ?></span>
                </div>
                <?php if ($job['description'] !== ''): ?>
                    <p class="m-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($job['description']); ?></p>
                <?php endif; ?>
                <dl class="m-0 mt-auto grid grid-cols-2 gap-3 border-t pt-3 text-xs">
                    <div><dt class="text-muted-foreground">Runs</dt><dd class="m-0 font-semibold">every <?php echo (int) $job['every_minutes']; ?> min</dd></div>
                    <div><dt class="text-muted-foreground">Last attempt</dt>
                        <dd class="m-0 font-semibold">
                            <?php if ($job['last_attempt'] === null): ?>never<?php else: ?>
                                <?php echo htmlspecialchars(date('j M, g:ia', strtotime($job['last_attempt']['started_at']))); ?>
                                <span class="font-normal text-muted-foreground">&middot; <?php echo (int) $job['last_attempt']['processed']; ?> handled</span>
                            <?php endif; ?>
                        </dd></div>
                </dl>
                <?php if ($canRun): ?>
                    <form method="POST" action="<?php echo url('/admin/cron/run'); ?>">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="job" value="<?php echo htmlspecialchars($job['key']); ?>">
                        <button class="btn btn-sm btn-ghost btn-block" type="submit"><i class="fas fa-play text-[10px]" aria-hidden="true"></i> Run now</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php load_template('components/section_header', ['title' => 'Recent runs'], ''); ?>
<?php if (empty($runs)): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-list-check', 'title' => 'Nothing has run yet', 'text' => 'Runs are listed here once cron fires or you press Run now.'], ''); ?>
<?php else: ?>
    <ul class="card-flush m-0 list-none divide-y p-0">
        <?php foreach ($runs as $run): ?>
            <li class="flex items-start gap-3 px-4 py-3.5 sm:px-5">
                <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-muted text-muted-foreground"><i class="fas fa-gears text-sm" aria-hidden="true"></i></span>
                <div class="min-w-0 flex-1">
                    <p class="m-0 text-sm"><strong><?php echo htmlspecialchars($run['job']); ?></strong>
                        <span class="pill <?php echo htmlspecialchars($run['status']); ?> ml-1"><?php echo htmlspecialchars($run['status']); ?></span></p>
                    <?php if (!empty($run['message'])): ?><p class="mb-0 mt-0.5 text-sm text-muted-foreground"><?php echo htmlspecialchars($run['message']); ?></p><?php endif; ?>
                    <p class="mb-0 mt-0.5 text-xs text-muted-foreground"><?php echo (int) $run['processed']; ?> handled &middot; <?php echo htmlspecialchars(date('j M, g:ia', strtotime($run['started_at']))); ?></p>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php
admin_stop();
