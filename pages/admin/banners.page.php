<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BannerModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
// The same text fields serve "add" and "edit", so they are drawn once.
$fields = function (string $prefix, array $values, bool $isNew) use ($statuses) {
    $v = function ($k) use ($values) { return htmlspecialchars((string) ($values[$k] ?? '')); };
    ?>
    <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
        <div class="field mb-0 sm:col-span-2"><label class="label" for="<?php echo $prefix; ?>title">Title</label>
            <input class="input" id="<?php echo $prefix; ?>title" type="text" name="title" value="<?php echo $v('title'); ?>" required></div>
        <div class="field mb-0 sm:col-span-2"><label class="label" for="<?php echo $prefix; ?>subtitle">Subtitle</label>
            <input class="input" id="<?php echo $prefix; ?>subtitle" type="text" name="subtitle" value="<?php echo $v('subtitle'); ?>"></div>
        <div class="field mb-0"><label class="label" for="<?php echo $prefix; ?>link">Link</label>
            <input class="input" id="<?php echo $prefix; ?>link" type="text" name="link_url" value="<?php echo $v('link_url'); ?>" placeholder="/products?category=phones"></div>
        <div class="field mb-0"><label class="label" for="<?php echo $prefix; ?>link_label">Button label</label>
            <input class="input" id="<?php echo $prefix; ?>link_label" type="text" name="link_label" value="<?php echo $v('link_label'); ?>" placeholder="Shop now"></div>
        <div class="field mb-0"><label class="label" for="<?php echo $prefix; ?>status">Status</label>
            <select class="input" id="<?php echo $prefix; ?>status" name="status">
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?php echo htmlspecialchars($value); ?>" <?php echo ($values['status'] ?? '') == $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="field mb-0"><label class="label" for="<?php echo $prefix; ?>image"><?php echo $isNew ? 'Image' : 'Replace the image (optional)'; ?></label>
            <input class="input" id="<?php echo $prefix; ?>image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" <?php echo $isNew ? 'required' : ''; ?>></div>
    </div>
    <?php
};
?>
<?php load_template('components/page_header', [
    'title' => 'Home page slides',
    'subtitle' => (int) $counts['visible'] . ' live, ' . (int) $counts['hidden'] . ' hidden. Slides show in the order below. Hiding one takes its image off the internet too.',
], ''); ?>

<details class="card-flush group mb-6">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-4 sm:px-5 [&::-webkit-details-marker]:hidden">
        <span class="flex items-center gap-3">
            <span class="grid size-10 place-items-center rounded-xl bg-brand-orange-soft text-brand-orange-foreground"><i class="fas fa-plus" aria-hidden="true"></i></span>
            <span><span class="block text-sm font-bold">Add a slide</span><span class="block text-xs text-muted-foreground">An image, a headline and a button</span></span>
        </span>
        <i class="fas fa-chevron-down text-xs text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true"></i>
    </summary>
    <form class="border-t p-4 sm:p-5" method="POST" action="<?php echo url('/admin/banners/create'); ?>" enctype="multipart/form-data">
        <?php csrf_field(); ?>
        <?php $fields('new_', [], true); ?>
        <button class="btn btn-accent mt-5 w-full sm:w-auto" type="submit">Add slide</button>
    </form>
</details>

<?php if (empty($slides)): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-images', 'title' => 'No slides yet', 'text' => 'The home page opens straight onto the products.'], ''); ?>
<?php else: ?>
    <?php $last = count($slides) - 1; ?>
    <div class="space-y-4">
    <?php foreach ($slides as $index => $slide): ?>
        <?php $id = (int) $slide['id']; $live = $slide['status'] == 'visible'; ?>
        <details class="card-flush group overflow-hidden">
            <summary class="flex cursor-pointer list-none flex-col sm:flex-row [&::-webkit-details-marker]:hidden">
                <img class="aspect-[16/7] w-full bg-muted object-cover sm:aspect-auto sm:h-32 sm:w-56 sm:shrink-0 <?php echo $live ? '' : 'opacity-50'; ?>"
                     src="<?php echo url('/media/banner-slide?id=' . $id); ?>" alt="" loading="lazy">
                <div class="flex flex-1 items-center justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <p class="m-0 flex items-center gap-2 text-xs text-muted-foreground">
                            <span class="grid size-5 place-items-center rounded-full bg-muted text-[10px] font-bold"><?php echo $index + 1; ?></span>
                            <span class="pill <?php echo htmlspecialchars($slide['status']); ?>"><?php echo htmlspecialchars($statuses[$slide['status']] ?? $slide['status']); ?></span>
                        </p>
                        <p class="mb-0 mt-1.5 truncate font-bold"><?php echo htmlspecialchars($slide['title']); ?></p>
                        <?php if ($slide['subtitle'] !== ''): ?><p class="m-0 truncate text-sm text-muted-foreground"><?php echo htmlspecialchars($slide['subtitle']); ?></p><?php endif; ?>
                    </div>
                    <i class="fas fa-chevron-down text-xs text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true"></i>
                </div>
            </summary>

            <div class="space-y-5 border-t bg-muted/40 p-4 sm:p-5">
                <div class="flex flex-wrap gap-2">
                    <?php foreach ([['up', 'fa-arrow-up', 'Move up', $index > 0], ['down', 'fa-arrow-down', 'Move down', $index < $last]] as [$dir, $icon, $label, $show]): ?>
                        <?php if ($show): ?>
                            <form method="POST" action="<?php echo url('/admin/banners/move'); ?>">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <input type="hidden" name="direction" value="<?php echo $dir; ?>">
                                <button class="btn btn-sm btn-ghost" type="submit"><i class="fas <?php echo $icon; ?> text-xs" aria-hidden="true"></i> <?php echo $label; ?></button>
                            </form>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <form method="POST" action="<?php echo url('/admin/banners/status'); ?>">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <input type="hidden" name="status" value="<?php echo $live ? 'hidden' : 'visible'; ?>">
                        <button class="btn btn-sm btn-ghost" type="submit"><?php echo $live ? 'Hide' : 'Show'; ?></button>
                    </form>
                    <form method="POST" action="<?php echo url('/admin/banners/delete'); ?>" class="ml-auto">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                    </form>
                </div>

                <form method="POST" action="<?php echo url('/admin/banners/update'); ?>" enctype="multipart/form-data">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <?php $fields('s' . $id . '_', $slide, false); ?>
                    <button class="btn mt-5 w-full sm:w-auto" type="submit">Save slide</button>
                </form>
            </div>
        </details>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
admin_stop();
