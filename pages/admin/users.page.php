<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BackOfficeModule_users();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$counts = [];
foreach ($people as $person) {
    $slug = $person['role_slug'] ?? 'customer';
    $counts[$slug] = ($counts[$slug] ?? 0) + 1;
}
$staff = count($people) - ($counts['customer'] ?? 0) - ($counts['merchant'] ?? 0);
$roleNames = [];
foreach ($roles as $role) { $roleNames[$role['slug']] = $role['name']; }
$adminEmails = array_map(function ($a) { return $a['email']; }, $administrators);
?>
<?php load_template('components/page_header', [
    'title' => 'People',
    'subtitle' => 'A role is the only thing that grants back office access, so change these carefully.',
], ''); ?>

<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-users', 'label' => 'Everyone', 'value' => (string) count($people)], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-user', 'label' => 'Customers', 'value' => (string) (int) ($counts['customer'] ?? 0), 'tone' => 'info'], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-store', 'label' => 'Merchants', 'value' => (string) (int) ($counts['merchant'] ?? 0), 'tone' => 'success'], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-user-shield', 'label' => 'Staff', 'value' => (string) max(0, $staff), 'note' => count($adminEmails) . ' administrator' . (count($adminEmails) === 1 ? '' : 's'), 'tone' => 'warning'], ''); ?>
</div>

<?php if (!empty($adminEmails)): ?>
    <p class="mb-5 flex items-start gap-2 rounded-xl bg-muted px-4 py-3 text-sm text-muted-foreground">
        <i class="fas fa-shield-halved mt-0.5 text-primary" aria-hidden="true"></i>
        <span>The platform runs with one administrator (<strong class="text-foreground"><?php echo htmlspecialchars(implode(', ', $adminEmails)); ?></strong>).
        A second one is an emergency action: tick the box and give a reason, and it goes in the audit log.</span>
    </p>
<?php endif; ?>

<?php if (!empty($canCreate)): ?>
    <details class="card-flush mb-5 group">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-4 sm:px-5 [&::-webkit-details-marker]:hidden">
            <span class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-brand-orange-soft text-brand-orange-foreground"><i class="fas fa-user-plus" aria-hidden="true"></i></span>
                <span>
                    <span class="block text-sm font-bold">Create an account</span>
                    <span class="block text-xs text-muted-foreground">Add a customer, merchant or team member</span>
                </span>
            </span>
            <i class="fas fa-chevron-down text-xs text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true"></i>
        </summary>
        <form class="grid gap-x-5 gap-y-4 border-t p-4 sm:grid-cols-2 sm:p-5" method="POST" action="<?php echo url('/admin/users/create'); ?>">
            <?php csrf_field(); ?>
            <div class="field mb-0"><label class="label" for="new_name">Name</label>
                <input class="input" id="new_name" type="text" name="name" value="" required></div>
            <div class="field mb-0"><label class="label" for="new_phone">Phone number</label>
                <input class="input" id="new_phone" type="tel" name="phone" value="" required></div>
            <div class="field mb-0"><label class="label" for="new_email">Email</label>
                <input class="input" id="new_email" type="email" name="email" value="" placeholder="Optional"></div>
            <div class="field mb-0"><label class="label" for="new_password">Password</label>
                <input class="input" id="new_password" type="password" name="password" value="" autocomplete="new-password" required></div>
            <div class="field mb-0"><label class="label" for="new_role">Role</label>
                <select class="input" id="new_role" name="role" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?php echo htmlspecialchars($role['slug']); ?>" <?php echo $role['slug'] == 'customer' ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['name']); ?></option>
                    <?php endforeach; ?>
                </select></div>
            <label class="flex cursor-pointer items-center gap-2 text-sm sm:col-span-2">
                <input type="checkbox" name="emergency" value="1"> This is an emergency second administrator
            </label>
            <div class="field mb-0 sm:col-span-2"><label class="label" for="new_reason">Reason, if it is an emergency</label>
                <input class="input" id="new_reason" type="text" name="reason" value="" placeholder="Why a second administrator is needed"></div>
            <div class="sm:col-span-2"><button class="btn btn-accent w-full sm:w-auto" type="submit">Create account</button></div>
        </form>
    </details>
<?php endif; ?>

<section class="card-flush">
    <div class="p-4 sm:p-5">
        <div class="relative">
            <i class="fas fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
            <input class="input pl-11" type="search" id="people-filter" placeholder="Filter by name, email or role" aria-label="Filter people">
        </div>
    </div>
    <ul class="m-0 list-none divide-y border-t p-0" id="people-list">
        <?php foreach ($people as $person): ?>
            <?php $slug = $person['role_slug'] ?? 'customer'; ?>
            <li data-search="<?php echo htmlspecialchars(strtolower($person['name'] . ' ' . $person['email'] . ' ' . ($roleNames[$slug] ?? $slug))); ?>">
                <details class="group">
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-3.5 transition-colors hover:bg-accent sm:px-5 [&::-webkit-details-marker]:hidden">
                        <?php load_template('components/avatar', ['name' => $person['name'], 'size' => 'md'], ''); ?>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold"><?php echo htmlspecialchars($person['name']); ?></span>
                            <span class="block truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($person['email']); ?><?php echo $person['account_type'] == 'seller' ? ' &middot; Seller account' : ''; ?></span>
                        </span>
                        <span class="hidden text-xs text-muted-foreground sm:block">Joined <?php echo htmlspecialchars(date('j M Y', strtotime($person['created_at']))); ?></span>
                        <span class="pill <?php echo $slug === 'administrator' ? 'active' : ''; ?>"><?php echo htmlspecialchars($roleNames[$slug] ?? $slug); ?></span>
                        <i class="fas fa-chevron-down text-xs text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true"></i>
                    </summary>

                    <div class="grid gap-5 border-t bg-muted/40 p-4 sm:p-5 lg:grid-cols-2">
                        <form method="POST" action="<?php echo url('/admin/users/role'); ?>">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="user_id" value="<?php echo (int) $person['id']; ?>">
                            <p class="mb-2 mt-0 text-sm font-bold">Role</p>
                            <div class="flex gap-2">
                                <select class="input" name="role" aria-label="Role for <?php echo htmlspecialchars($person['name']); ?>">
                                    <?php foreach ($roles as $role): ?>
                                        <option value="<?php echo htmlspecialchars($role['slug']); ?>" <?php echo $slug == $role['slug'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($role['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-ghost" type="submit">Save</button>
                            </div>
                            <label class="mt-3 flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                                <input type="checkbox" name="emergency" value="1"> Emergency administrator
                            </label>
                            <input class="input mt-2 text-sm" type="text" name="reason" value="" placeholder="Reason (needed for an emergency)">
                        </form>

                        <?php if (!empty($canSetPassword)): ?>
                            <form method="POST" action="<?php echo url('/admin/users/password'); ?>">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="user_id" value="<?php echo (int) $person['id']; ?>">
                                <p class="mb-2 mt-0 text-sm font-bold">Set a new password</p>
                                <div class="flex gap-2">
                                    <input class="input" type="password" name="password" value="" autocomplete="new-password" placeholder="New password" aria-label="New password">
                                    <button class="btn btn-ghost" type="submit">Set</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </details>
            </li>
        <?php endforeach; ?>
    </ul>
    <p id="people-empty" class="m-0 hidden border-t px-5 py-6 text-center text-sm text-muted-foreground">Nobody matches that.</p>
</section>

<script>
    (function () {
        var input = document.getElementById('people-filter');
        var rows = document.querySelectorAll('#people-list > li');
        var empty = document.getElementById('people-empty');
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            var shown = 0;
            rows.forEach(function (row) {
                var hit = q === '' || row.getAttribute('data-search').indexOf(q) !== -1;
                row.classList.toggle('hidden', !hit);
                if (hit) { shown++; }
            });
            empty.classList.toggle('hidden', shown > 0);
        });
    })();
</script>

<?php
admin_stop();
