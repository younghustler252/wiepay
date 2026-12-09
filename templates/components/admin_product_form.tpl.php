<?php
// The platform product form, shared by "list" and "edit". $product is null for a new one.
$product = $product ?? null;
$editing = $product !== null;
$val = function (string $k, $default = '') use ($product) { return htmlspecialchars((string) ($product[$k] ?? $default)); };
?>
<form class="card-flush" method="POST" action="<?php echo htmlspecialchars($action); ?>">
    <?php csrf_field(); ?>
    <?php if ($editing): ?><input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>"><?php endif; ?>

    <div class="space-y-4 p-4 sm:p-6">
        <h2 class="m-0 text-base font-bold">Basics</h2>
        <div class="field mb-0">
            <label class="label" for="name">Name</label>
            <input class="input" id="name" type="text" name="name" value="<?php echo $val('name'); ?>" required>
            <?php if ($editing): ?>
                <p class="muted mb-0 mt-1.5 text-xs">Web address: <span class="font-mono">/product?slug=<?php echo $val('slug'); ?></span>. It only changes if the name does.</p>
            <?php endif; ?>
        </div>
        <div class="field mb-0">
            <label class="label" for="category_id">Category</label>
            <select class="input" id="category_id" name="category_id" required>
                <?php if (!$editing): ?><option value="">Choose a category</option><?php endif; ?>
                <?php foreach ($categories as $category): ?>
                    <option value="<?php echo (int) $category['id']; ?>" <?php echo $editing && (int) $product['category_id'] == (int) $category['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($category['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field mb-0">
            <label class="label" for="description">Description</label>
            <textarea class="input" id="description" name="description" rows="5" required><?php echo $val('description'); ?></textarea>
        </div>
    </div>

    <div class="space-y-4 border-t p-4 sm:p-6">
        <h2 class="m-0 text-base font-bold">Price and stock</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="field mb-0">
                <label class="label" for="price">Price</label>
                <input class="input" id="price" type="number" name="price" step="0.01" min="0.01" inputmode="decimal" value="<?php echo $val('price'); ?>" required>
            </div>
            <div class="field mb-0">
                <label class="label" for="old_price">Previous price</label>
                <input class="input" id="old_price" type="number" name="old_price" step="0.01" min="0" inputmode="decimal"
                       value="<?php echo $editing && (float) $product['old_price'] > 0 ? $val('old_price') : ''; ?>">
            </div>
            <div class="field mb-0">
                <label class="label" for="stock">Stock</label>
                <input class="input" id="stock" type="number" name="stock" step="1" min="0" inputmode="numeric" value="<?php echo $editing ? (int) $product['stock'] : 0; ?>" required>
            </div>
        </div>
        <p class="muted mb-0 text-xs">
            <?php if ($editing && (float) $product['old_price'] > 0): ?>
                On sale at <?php echo (int) Product_saving($product)['percent']; ?>% off. Empty the previous price to take it off sale.
            <?php else: ?>
                Previous price is optional. Set what it used to cost and the shop shows the saving. It has to be above the price.
            <?php endif; ?>
        </p>
    </div>

    <div class="flex items-center justify-end gap-3 border-t bg-muted/40 px-4 py-3 sm:px-6">
        <a class="btn btn-ghost" href="<?php echo url('/admin/catalogue'); ?>">Cancel</a>
        <button class="btn btn-accent" type="submit"><?php echo $editing ? 'Save changes' : 'List product'; ?></button>
    </div>
</form>
