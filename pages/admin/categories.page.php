<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CategoryModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php load_template('components/page_header', [
    'title' => 'Categories',
    'subtitle' => count($categories) . ' categor' . (count($categories) == 1 ? 'y' : 'ies') . '. Each carries one picture, shown on the home page and the shop filter.',
], ''); ?>

<details class="card-flush group mb-6">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-4 sm:px-5 [&::-webkit-details-marker]:hidden">
        <span class="flex items-center gap-3">
            <span class="grid size-10 place-items-center rounded-xl bg-brand-orange-soft text-brand-orange-foreground"><i class="fas fa-plus" aria-hidden="true"></i></span>
            <span>
                <span class="block text-sm font-bold">Add a category</span>
                <span class="block text-xs text-muted-foreground">A name and, if you have one, a picture</span>
            </span>
        </span>
        <i class="fas fa-chevron-down text-xs text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true"></i>
    </summary>
    <form class="grid gap-x-5 gap-y-4 border-t p-4 sm:grid-cols-2 sm:p-5" method="POST" action="<?php echo url('/admin/categories/create'); ?>" enctype="multipart/form-data">
        <?php csrf_field(); ?>
        <div class="field mb-0">
            <label class="label" for="new_name">Name</label>
            <input class="input" id="new_name" type="text" name="name" value="" required placeholder="Kitchen, Toys, Garden">
            <p class="muted mb-0 mt-1.5 text-xs">The web address is worked out from the name.</p>
        </div>
        <div class="field mb-0">
            <label class="label" for="new_image">Picture (optional)</label>
            <input class="input" id="new_image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
            <p class="muted mb-0 mt-1.5 text-xs">JPEG, PNG, WebP or GIF, up to <?php echo (int) round($maxSize / 1048576); ?>MB.</p>
        </div>
        <div class="sm:col-span-2"><button class="btn btn-accent w-full sm:w-auto" type="submit">Add category</button></div>
    </form>
</details>

<?php if (empty($categories)): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-shapes', 'title' => 'No categories yet', 'text' => 'Nothing can be listed for sale until one exists.'], ''); ?>
<?php else: ?>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($categories as $category): ?>
            <?php $id = (int) $category['id']; $count = (int) $category['product_count']; ?>
            <details class="card-flush group flex flex-col overflow-hidden">
                <summary class="cursor-pointer list-none [&::-webkit-details-marker]:hidden">
                    <?php if ($category['image_path'] !== ''): ?>
                        <img class="aspect-[16/9] w-full bg-muted object-cover" src="<?php echo url('/media/category-image?id=' . $id); ?>" alt="" loading="lazy">
                    <?php else: ?>
                        <div class="flex aspect-[16/9] w-full items-center justify-center bg-muted text-muted-foreground"><i class="fas fa-image text-2xl" aria-hidden="true"></i></div>
                    <?php endif; ?>
                    <div class="flex items-center justify-between gap-3 p-4">
                        <span class="min-w-0">
                            <span class="block truncate font-bold"><?php echo htmlspecialchars($category['name']); ?></span>
                            <span class="block truncate text-xs text-muted-foreground">/<?php echo htmlspecialchars($category['slug']); ?></span>
                        </span>
                        <span class="flex shrink-0 items-center gap-3">
                            <span class="pill"><?php echo $count; ?> product<?php echo $count == 1 ? '' : 's'; ?></span>
                            <i class="fas fa-pen text-xs text-muted-foreground" aria-hidden="true"></i>
                        </span>
                    </div>
                </summary>

                <div class="space-y-4 border-t bg-muted/40 p-4">
                    <form method="POST" action="<?php echo url('/admin/categories/update'); ?>" enctype="multipart/form-data">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <div class="field">
                            <label class="label" for="name-<?php echo $id; ?>">Name</label>
                            <input class="input" id="name-<?php echo $id; ?>" type="text" name="name" value="<?php echo htmlspecialchars($category['name']); ?>" required>
                        </div>
                        <div class="field">
                            <label class="label" for="image-<?php echo $id; ?>"><?php echo $category['image_path'] !== '' ? 'Replace the picture' : 'Add a picture'; ?></label>
                            <input class="input" id="image-<?php echo $id; ?>" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        </div>
                        <button class="btn btn-block" type="submit">Save category</button>
                    </form>

                    <div class="flex flex-wrap gap-2">
                        <?php if ($category['image_path'] !== ''): ?>
                            <form method="POST" action="<?php echo url('/admin/categories/image/delete'); ?>">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $id; ?>">
                                <button class="btn btn-sm btn-ghost" type="submit">Remove picture</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" action="<?php echo url('/admin/categories/delete'); ?>">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo $id; ?>">
                            <button class="btn btn-sm btn-danger" type="submit" <?php echo $count > 0 ? 'disabled title="Move its products elsewhere first"' : ''; ?>>Delete</button>
                        </form>
                    </div>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
admin_stop();
