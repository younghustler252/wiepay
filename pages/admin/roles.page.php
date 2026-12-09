<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BackOfficeModule_roles();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$byArea = [];
foreach ($permissions as $permission) { $byArea[$permission['area']][] = $permission; }
$total = count($permissions);
?>
<?php load_template('components/page_header', [
    'title' => 'Roles and permissions',
    'subtitle' => 'Each module declares the permissions it owns, so this list grows as features are installed.',
], ''); ?>

<?php if (!$canManage): ?>
    <div class="flash info">Your role can see these permissions but not change them.</div>
<?php endif; ?>

<nav class="-mx-4 mb-5 flex gap-2 overflow-x-auto no-scrollbar px-4 sm:mx-0 sm:px-0" aria-label="Roles" id="role-tabs">
    <?php foreach ($roles as $i => $role): ?>
        <a class="settings-tab" href="#role-<?php echo htmlspecialchars($role['slug']); ?>" data-no-soft data-role="<?php echo htmlspecialchars($role['slug']); ?>"
           aria-current="<?php echo $i === 0 ? 'page' : 'false'; ?>">
            <?php echo htmlspecialchars($role['name']); ?>
            <span class="rounded-full bg-muted px-1.5 py-0.5 text-[11px] leading-none text-muted-foreground"><?php echo (int) $role['permission_count']; ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php foreach ($roles as $i => $role): ?>
    <?php $count = (int) $role['permission_count']; ?>
    <section class="role-panel space-y-5 <?php echo $i === 0 ? '' : 'hidden'; ?>" data-role-panel="<?php echo htmlspecialchars($role['slug']); ?>">
        <div class="card flex items-center gap-4">
            <?php load_template('components/avatar', ['name' => $role['name'], 'size' => 'lg'], ''); ?>
            <div class="min-w-0 flex-1">
                <h2 class="m-0 text-base font-bold"><?php echo htmlspecialchars($role['name']); ?></h2>
                <p class="mb-0 mt-0.5 text-sm text-muted-foreground"><?php echo htmlspecialchars($role['description']); ?></p>
                <span class="mt-3 block h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                    <span class="block h-full rounded-full bg-secondary" style="width: <?php echo $total > 0 ? (int) round($count / $total * 100) : 0; ?>%"></span>
                </span>
                <span class="mt-1 block text-xs text-muted-foreground"><?php echo $count; ?> of <?php echo $total; ?> permissions granted</span>
            </div>
        </div>

        <?php foreach ($byArea as $area => $items): ?>
            <div class="card-flush">
                <h3 class="m-0 px-4 pb-2 pt-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground sm:px-5"><?php echo htmlspecialchars($area); ?></h3>
                <ul class="m-0 list-none divide-y border-t p-0">
                    <?php foreach ($items as $permission): ?>
                        <?php $has = in_array($permission['slug'], $granted[(int) $role['id']]); ?>
                        <li class="flex items-center justify-between gap-4 px-4 py-3 sm:px-5">
                            <span class="min-w-0">
                                <span class="block text-sm font-semibold"><?php echo htmlspecialchars($permission['name']); ?></span>
                                <code class="text-xs text-muted-foreground"><?php echo htmlspecialchars($permission['slug']); ?></code>
                            </span>
                            <?php if ($canManage): ?>
                                <form method="POST" action="<?php echo url('/admin/roles/permissions'); ?>" class="shrink-0">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="role_id" value="<?php echo (int) $role['id']; ?>">
                                    <input type="hidden" name="permission" value="<?php echo htmlspecialchars($permission['slug']); ?>">
                                    <input type="hidden" name="action" value="<?php echo $has ? 'revoke' : 'grant'; ?>">
                                    <button class="relative inline-flex h-6 w-11 cursor-pointer rounded-full border-0 p-0 transition-colors <?php echo $has ? 'bg-secondary' : 'bg-input'; ?>"
                                            type="submit" role="switch" aria-checked="<?php echo $has ? 'true' : 'false'; ?>"
                                            aria-label="<?php echo ($has ? 'Revoke ' : 'Grant ') . htmlspecialchars($permission['name']); ?>"
                                            title="<?php echo $has ? 'Revoke' : 'Grant'; ?>">
                                        <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition-transform <?php echo $has ? 'translate-x-5' : ''; ?>"></span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="pill <?php echo $has ? 'approved' : ''; ?>"><?php echo $has ? 'Granted' : 'Not granted'; ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>

<script>
    // All roles are in the page; the tabs only choose which one shows. The choice
    // is kept for the session, so toggling a permission returns to the same role.
    (function () {
        var tabs = document.querySelectorAll('#role-tabs [data-role]');
        var panels = document.querySelectorAll('[data-role-panel]');
        function show(slug) {
            var found = false;
            panels.forEach(function (p) { var on = p.getAttribute('data-role-panel') === slug; p.classList.toggle('hidden', !on); found = found || on; });
            if (!found) { return show(tabs[0].getAttribute('data-role')); }
            tabs.forEach(function (t) { t.setAttribute('aria-current', t.getAttribute('data-role') === slug ? 'page' : 'false'); });
            try { sessionStorage.setItem('role-tab', slug); } catch (e) {}
        }
        tabs.forEach(function (t) { t.addEventListener('click', function (e) { e.preventDefault(); show(t.getAttribute('data-role')); }); });
        var start = location.hash.replace('#role-', '');
        try { start = start || sessionStorage.getItem('role-tab') || ''; } catch (e) {}
        if (start) { show(start); }
    })();
</script>

<?php
admin_stop();
