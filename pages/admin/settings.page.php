<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = SettingsModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$groupIcons = ['general' => 'fa-sliders', 'wallet' => 'fa-wallet', 'mail' => 'fa-envelope', 'email' => 'fa-envelope',
               'paystack' => 'fa-credit-card', 'payments' => 'fa-credit-card', 'bnpl' => 'fa-calendar-check',
               'orders' => 'fa-bag-shopping', 'catalogue' => 'fa-box', 'merchants' => 'fa-store', 'security' => 'fa-shield-halved'];
$fieldId = function (string $f) { return 'set-' . htmlspecialchars($f); };
?>
<?php load_template('components/page_header', [
    'title' => 'Settings',
    'subtitle' => 'Saved values override config.php straight away. Each group belongs to the module that owns it.',
], ''); ?>

<?php if (empty($groups)): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-sliders', 'title' => 'Nothing to set yet', 'text' => 'No module has declared a setting.'], ''); ?>
<?php else: ?>

<div class="grid items-start gap-5 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-8">

    <!-- Every tab is a plain link, so the page works with scripting off: the server picks the panel. -->
    <nav class="-mx-4 flex gap-2 overflow-x-auto no-scrollbar px-4 lg:sticky lg:top-24 lg:mx-0 lg:flex-col lg:gap-1 lg:overflow-visible lg:px-0" aria-label="Settings groups">
        <?php foreach ($groups as $group): ?>
            <?php $current = $group['key'] === $active; ?>
            <a class="settings-tab"
               href="<?php echo url('/admin/settings?tab=' . urlencode($group['key'])); ?>"
               data-tab="<?php echo htmlspecialchars($group['key']); ?>" data-no-soft
               aria-current="<?php echo $current ? 'page' : 'false'; ?>">
                <i class="fas <?php echo $groupIcons[$group['key']] ?? 'fa-gear'; ?> w-4 text-center text-[13px]" aria-hidden="true"></i>
                <?php echo htmlspecialchars($group['label']); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="min-w-0">
    <?php foreach ($groups as $group): ?>
        <section class="settings-panel<?php echo $group['key'] === $active ? '' : ' hidden'; ?>"
                 id="settings-<?php echo htmlspecialchars($group['key']); ?>"
                 data-panel="<?php echo htmlspecialchars($group['key']); ?>">

            <form class="card-flush" method="POST" action="<?php echo url('/admin/settings/save'); ?>">
                <?php csrf_field(); ?>
                <!-- Saving is per group, otherwise other tabs' unticked boxes would read as switched off. -->
                <input type="hidden" name="group" value="<?php echo htmlspecialchars($group['key']); ?>">

                <div class="p-4 sm:p-6">
                    <h2 class="m-0 text-lg font-bold"><?php echo htmlspecialchars($group['label']); ?></h2>
                    <?php if ($group['description'] !== ''): ?>
                        <p class="muted mb-0 mt-1 text-sm"><?php echo htmlspecialchars($group['description']); ?></p>
                    <?php endif; ?>
                </div>

                <?php if (empty($group['settings'])): ?>
                    <p class="muted m-0 border-t px-4 py-5 text-sm sm:px-6">This group has no settings of its own.</p>
                <?php else: ?>
                    <div class="grid gap-x-6 gap-y-5 border-t p-4 sm:grid-cols-2 sm:p-6">
                    <?php foreach ($group['settings'] as $setting): ?>
                        <?php $stored = $values[$setting['name']] ?? $setting['default']; ?>
                        <?php $id = $fieldId($setting['field']); $wide = in_array($setting['type'], ['checkbox', 'textarea'], true); ?>

                        <?php if ($setting['type'] == 'checkbox'): ?>
                            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border p-4 sm:col-span-2" for="<?php echo $id; ?>">
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold"><?php echo htmlspecialchars($setting['label']); ?></span>
                                    <?php if ($setting['help'] !== ''): ?>
                                        <span class="mt-0.5 block text-xs text-muted-foreground"><?php echo htmlspecialchars($setting['help']); ?></span>
                                    <?php endif; ?>
                                </span>
                                <span class="relative inline-flex shrink-0">
                                    <input class="peer sr-only" id="<?php echo $id; ?>" type="checkbox"
                                           name="<?php echo htmlspecialchars($setting['field']); ?>" value="1" <?php echo empty($stored) ? '' : 'checked'; ?>>
                                    <span class="h-6 w-11 rounded-full bg-input transition-colors peer-checked:bg-secondary peer-focus-visible:ring-4 peer-focus-visible:ring-secondary/25"></span>
                                    <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5"></span>
                                </span>
                            </label>

                        <?php else: ?>
                            <div class="field mb-0 <?php echo $wide ? 'sm:col-span-2' : ''; ?>">
                                <label class="label" for="<?php echo $id; ?>"><?php echo htmlspecialchars($setting['label']); ?></label>

                                <?php if ($setting['type'] == 'select'): ?>
                                    <select class="input" id="<?php echo $id; ?>" name="<?php echo htmlspecialchars($setting['field']); ?>">
                                        <?php foreach ($setting['options'] as $value => $label): ?>
                                            <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $stored == $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                <?php elseif ($setting['type'] == 'textarea'): ?>
                                    <textarea class="input" id="<?php echo $id; ?>" name="<?php echo htmlspecialchars($setting['field']); ?>" rows="3"><?php echo htmlspecialchars($stored); ?></textarea>

                                <?php elseif ($setting['type'] == 'password'): ?>
                                    <!-- A stored secret is never sent back to the browser. -->
                                    <input class="input" id="<?php echo $id; ?>" type="password" name="<?php echo htmlspecialchars($setting['field']); ?>" value=""
                                           autocomplete="new-password" placeholder="<?php echo $stored === '' ? 'Not set' : 'Stored, leave blank to keep'; ?>">

                                <?php elseif ($setting['type'] == 'number'): ?>
                                    <input class="input" id="<?php echo $id; ?>" type="number" step="0.01" min="0" inputmode="decimal"
                                           name="<?php echo htmlspecialchars($setting['field']); ?>" value="<?php echo htmlspecialchars($stored); ?>">

                                <?php else: ?>
                                    <input class="input" id="<?php echo $id; ?>" type="<?php echo $setting['type'] == 'email' ? 'email' : 'text'; ?>"
                                           name="<?php echo htmlspecialchars($setting['field']); ?>" value="<?php echo htmlspecialchars($stored); ?>">
                                <?php endif; ?>

                                <?php if ($setting['help'] !== ''): ?>
                                    <p class="muted mb-0 mt-1.5 text-xs"><?php echo htmlspecialchars($setting['help']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </div>

                    <div class="sticky bottom-0 flex items-center justify-end gap-3 border-t bg-card/95 px-4 py-3 backdrop-blur sm:px-6">
                        <button class="btn btn-accent w-full sm:w-auto" type="submit">Save <?php echo htmlspecialchars(strtolower($group['label'])); ?></button>
                    </div>
                <?php endif; ?>
            </form>

            <?php foreach ($group['actions'] as $action): ?>
                <form method="POST" action="<?php echo url($action['uri']); ?>" class="card mt-5">
                    <?php csrf_field(); ?>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <?php if ($action['field'] !== ''): ?>
                            <div class="field mb-0 flex-1">
                                <label class="label" for="act-<?php echo htmlspecialchars($action['field']); ?>"><?php echo htmlspecialchars($action['field_label']); ?></label>
                                <input class="input" id="act-<?php echo htmlspecialchars($action['field']); ?>" type="text" name="<?php echo htmlspecialchars($action['field']); ?>" value="">
                            </div>
                        <?php endif; ?>
                        <button class="btn btn-ghost" type="submit"><?php echo htmlspecialchars($action['label']); ?></button>
                    </div>
                    <?php if ($action['help'] !== ''): ?>
                        <p class="muted mb-0 mt-2 text-xs"><?php echo htmlspecialchars($action['help']); ?></p>
                    <?php endif; ?>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
    </div>
</div>

<script>
    // Every panel is already in the page, so switching tabs only changes which one is shown.
    (function () {
        var tabs = document.querySelectorAll('.settings-tab');
        var panels = document.querySelectorAll('.settings-panel');
        // On a phone the pills scroll sideways; bring the current one into view.
        var current = document.querySelector('.settings-tab[aria-current="page"]');
        if (current && current.parentElement.scrollWidth > current.parentElement.clientWidth) {
            current.parentElement.scrollLeft = current.offsetLeft - 16;
        }
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function (event) {
                event.preventDefault();
                var key = tab.getAttribute('data-tab');
                panels.forEach(function (panel) { panel.classList.toggle('hidden', panel.getAttribute('data-panel') !== key); });
                tabs.forEach(function (other) { other.setAttribute('aria-current', other === tab ? 'page' : 'false'); });
                history.replaceState({}, '', tab.getAttribute('href'));
            });
        });
    })();
</script>
<?php endif; ?>

<?php
admin_stop();
