<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = MerchantModule_editProduct();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto max-w-3xl">
    <?php load_template('components/page_header', [
        'title' => 'Edit ' . $product['name'],
        'subtitle' => $product['status'] == 'published'
            ? 'Live in the shop. Saving changes what customers see straight away.'
            : '',
        'back_href' => url('/merchant'),
        'back_label' => 'Back to your products',
    ], ''); ?>

    <?php if ($product['status'] != 'published'): ?>
        <div class="flash info flex items-start gap-3">
            <i class="fas fa-circle-info mt-0.5" aria-hidden="true"></i>
            <span>
                <span class="pill <?php echo htmlspecialchars($product['status']); ?> mr-1">
                    <?php echo htmlspecialchars($statuses[$product['status']] ?? $product['status']); ?>
                </span>
                Editing it does not put it back on sale &mdash; only a moderator can do that.
            </span>
        </div>
    <?php endif; ?>

    <form class="space-y-4" method="POST" action="<?php echo url('/merchant/products/update'); ?>">
        <?php csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>">

        <section class="card">
            <?php load_template('components/card_title', [
                'icon' => 'fa-box-open',
                'title' => 'About the product',
                'subtitle' => 'What customers see on the product page',
            ], ''); ?>

            <div class="field">
                <label class="label" for="name">Product name</label>
                <input class="input" id="name" type="text" name="name"
                       value="<?php echo htmlspecialchars($product['name']); ?>" required>
                <p class="mt-1 mb-0 break-all text-xs text-muted-foreground">
                    Its web address is <span class="font-mono">/product?slug=<?php echo htmlspecialchars($product['slug']); ?></span>,
                    which only changes if the name does.
                </p>
            </div>

            <div class="field">
                <label class="label" for="description">Description</label>
                <textarea class="input" id="description" name="description" rows="4" required><?php echo htmlspecialchars($product['description']); ?></textarea>
            </div>

            <div class="field mb-0">
                <label class="label" for="category_id">Category</label>
                <select class="input" id="category_id" name="category_id" required>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['id']; ?>"
                            <?php echo (int) $product['category_id'] == (int) $category['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($category['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </section>

        <section class="card">
            <?php load_template('components/card_title', [
                'icon' => 'fa-tag',
                'title' => 'Pricing and stock',
                'subtitle' => 'What it costs and how many you have',
            ], ''); ?>

            <div class="grid grid-cols-1 gap-x-4 sm:grid-cols-2">
                <div class="field">
                    <label class="label" for="price">Price</label>
                    <input class="input" id="price" type="number" name="price" step="0.01" min="0.01" inputmode="decimal"
                           value="<?php echo htmlspecialchars($product['price']); ?>" required>
                </div>
                <div class="field">
                    <label class="label" for="stock">Stock</label>
                    <input class="input" id="stock" type="number" name="stock" min="0" inputmode="numeric"
                           value="<?php echo (int) $product['stock']; ?>" required>
                </div>
            </div>

            <div class="field mb-0">
                <label class="label" for="old_price">Previous price</label>
                <input class="input" id="old_price" type="number" name="old_price" step="0.01" min="0" inputmode="decimal"
                       value="<?php echo (float) $product['old_price'] > 0 ? htmlspecialchars($product['old_price']) : ''; ?>">
                <p class="mt-1 mb-0 text-xs text-muted-foreground">
                    <?php if ((float) $product['old_price'] > 0): ?>
                        On sale at <?php echo (int) Product_saving($product)['percent']; ?>% off. Empty this field to take it off sale.
                    <?php else: ?>
                        Optional. Set what the product used to cost and the shop shows the saving.
                    <?php endif; ?>
                </p>
            </div>
        </section>

        <button class="btn btn-block min-h-12 sm:w-auto sm:px-8" type="submit">
            <i class="fas fa-check" aria-hidden="true"></i> Save changes
        </button>
    </form>

    <section class="card mt-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                <i class="fas fa-images" aria-hidden="true"></i>
            </span>
            <div class="min-w-0">
                <h2 class="m-0 text-base font-bold text-primary">Product images</h2>
                <p class="m-0 text-sm text-muted-foreground"><?php echo (int) $imageCount; ?> uploaded so far</p>
            </div>
        </div>
        <a class="btn btn-ghost" href="<?php echo url('/merchant/products/images?id=' . (int) $product['id']); ?>">
            Manage images <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
        </a>
    </section>
</div>

<?php
fe_stop();