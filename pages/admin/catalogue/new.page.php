<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CatalogueModule_newProduct();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php load_template('components/page_header', [
    'title' => 'List a platform product',
    'subtitle' => 'It goes live as soon as you save. You can add up to six images on the next screen.',
    'back_href' => url('/admin/catalogue'),
    'back_label' => 'Platform catalogue',
], ''); ?>

<div class="max-w-3xl">
    <?php load_template('components/admin_product_form', ['action' => url('/admin/catalogue/create'), 'product' => null, 'categories' => $categories], ''); ?>
</div>

<?php
admin_stop();
