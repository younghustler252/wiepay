<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = MerchantModule_newProduct();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto max-w-3xl">
    <?php load_template('components/page_header', [
        'title' => 'List a new product',
        'subtitle' => 'Add the details now. You add images on the next step.',
        'back_href' => url('/merchant'),
        'back_label' => 'Back to your products',
    ], ''); ?>

    <?php load_template('components/steps', ['steps' => ['Details', 'Images'], 'current' => 0], ''); ?>

    <form class="space-y-4" method="POST" action="<?php echo url('/merchant/products'); ?>">
        <?php csrf_field(); ?>

        <section class="card">
            <?php load_template('components/card_title', [
                'icon' => 'fa-box-open',
                'title' => 'About the product',
                'subtitle' => 'What customers see on the product page',
            ], ''); ?>

            <div class="field">
                <label class="label" for="name">Product name</label>
                <input class="input" id="name" type="text" name="name" required>
            </div>

            <div class="field">
                <label class="label" for="description">Description</label>
                <textarea class="input" id="description" name="description" rows="4" required></textarea>
            </div>

            <div class="field mb-0">
                <label class="label" for="category_id">Category</label>
                <select class="input" id="category_id" name="category_id" required>
                    <option value="">Choose one</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?php echo (int) $category['id']; ?>">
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
                    <input class="input" id="price" type="number" name="price" step="0.01" min="0.01" inputmode="decimal" required>
                </div>
                <div class="field">
                    <label class="label" for="stock">Stock</label>
                    <input class="input" id="stock" type="number" name="stock" min="0" value="1" inputmode="numeric" required>
                </div>
            </div>

            <div class="field mb-0">
                <label class="label" for="old_price">Previous price</label>
                <input class="input" id="old_price" type="number" name="old_price" step="0.01" min="0" value="" inputmode="decimal">
                <p class="mt-1 mb-0 text-xs text-muted-foreground">
                    Optional. Set what the product used to cost and the shop shows the saving.
                    It has to be above the price you are selling at.
                </p>
            </div>
        </section>

        <button class="btn btn-block min-h-12 sm:w-auto sm:px-8" type="submit">
            List product <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
        </button>
    </form>
</div>

<?php
fe_stop();