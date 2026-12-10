<?php

// Products the platform sells itself, with no merchant behind them. They follow
// exactly the same rules as a merchant's products, including the image cap and
// moderation, but they have no KYC record to be blacklisted, so they stay
// visible as long as they are published.

function CatalogueModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('catalogue.manage', 'List and photograph the platform\'s own products', 'Catalogue');
    }

function CatalogueModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Platform catalogue', '/admin/catalogue', 'catalogue.manage', 25);
    }

function CatalogueModule_index()
{
        if (!CatalogueModule_allowed('/admin/catalogue')){
            return;
        }

        return [
            'products' => Product_forPlatform(),
            'maxImages' => ProductImage_maxPerProduct(),
            'flash' => take_flash(),
        ];
    }

function CatalogueModule_newProduct()
{
        if (!CatalogueModule_allowed('/admin/catalogue/new')){
            return;
        }

        return [
            'categories' => Product_allCategories(),
            'flash' => take_flash(),
        ];
    }

function CatalogueModule_create()
{
        if (!CatalogueModule_allowed('/admin/catalogue/new')){
            return;
        }

        try {
            $id = Product_createForPlatform([
                'name' => (string) (get_request_param('name') ?? ''),
                'description' => (string) (get_request_param('description') ?? ''),
                'category_id' => (int) (get_request_param('category_id') ?? 0),
                'price' => (float) (get_request_param('price') ?? 0),
                'old_price' => (float) (get_request_param('old_price') ?? 0),
                'stock' => (int) (get_request_param('stock') ?? 0),
            ]);

            Moderation_log(User_id(), 'product', $id, 'listed', 'Listed by the platform');

            set_flash('Listed under the platform. Add up to six images next.', 'success');
            redirect('/admin/catalogue/images?id=' . $id);
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/admin/catalogue/new');
        }
    }

function CatalogueModule_importForm()
{
        if (!CatalogueModule_allowed('/admin/catalogue/import')){
            return;
        }

        return [
            'headers' => Product_csvHeaders(),
            'maxRows' => Product_maxCsvRows(),
            'categories' => Product_allCategories(),
            'flash' => take_flash(),
        ];
    }

function CatalogueModule_importTemplate()
{
        if (!CatalogueModule_allowed('/admin/catalogue/import')){
            return;
        }

        $csv = Product_csvTemplate();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="product-import-template.csv"');
        header('Content-Length: ' . strlen($csv));
        echo $csv;
    }

function CatalogueModule_importUpload()
{
        if (!CatalogueModule_allowed('/admin/catalogue/import')){
            return;
        }

        try {
            $result = Product_importForPlatform(get_request_file('csv'));
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/admin/catalogue/import');
            return;
        }

        if ($result['created_count'] > 0){
            foreach ($result['created'] as $id){
                Moderation_log(User_id(), 'product', (int) $id, 'listed', 'Bulk listed by the platform');
            }
        }

        set_flash(CatalogueModule_importFlash($result), $result['failed_count'] > 0 ? 'error' : 'success');
        redirect('/admin/catalogue/import');
    }

function CatalogueModule_importFlash(array $result)
{
        $message = $result['created_count'] . ' product'
            . ($result['created_count'] == 1 ? '' : 's') . ' listed from the CSV';

        if ($result['failed_count'] < 1){
            return $message;
        }

        $parts = [];
        foreach (array_slice($result['errors'], 0, 5) as $error){
            $parts[] = 'line ' . $error['line'] . ': ' . $error['message'];
        }

        $message .= '. ' . $result['failed_count'] . ' row'
            . ($result['failed_count'] == 1 ? '' : 's') . ' failed';
        if (!empty($parts)){
            $message .= ' — ' . implode('; ', $parts);
        }

        return $message;
    }

function CatalogueModule_edit()
{
        if (!CatalogueModule_allowed('/admin/catalogue')){
            return;
        }

        $row = CatalogueModule_platformProduct((int) (get_request_param('id') ?? 0));
        return [
            'product' => $row,
            'categories' => Product_allCategories(),
            'statuses' => Product_statuses(),
            'imageCount' => count(ProductImage_forProduct((int) $row['id'])),
            'flash' => take_flash(),
        ];
    }

function CatalogueModule_update()
{
        if (!CatalogueModule_allowed('/admin/catalogue')){
            return;
        }

        // platformProduct() 404s on anything with a merchant_id, so this route
        // cannot be turned on somebody else's listing by editing the id.
        $row = CatalogueModule_platformProduct((int) (get_request_param('id') ?? 0));
        try {
            Product_update((int) $row['id'], [
                'name' => (string) (get_request_param('name') ?? ''),
                'description' => (string) (get_request_param('description') ?? ''),
                'category_id' => (int) (get_request_param('category_id') ?? 0),
                'price' => (float) (get_request_param('price') ?? 0),
                'old_price' => (float) (get_request_param('old_price') ?? 0),
                'stock' => (int) (get_request_param('stock') ?? 0),
            ], User_id());

            set_flash('Product updated', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/catalogue/edit?id=' . (int) $row['id']);
    }

function CatalogueModule_images()
{
        if (!CatalogueModule_allowed('/admin/catalogue')){
            return;
        }

        $row = CatalogueModule_platformProduct((int) (get_request_param('id') ?? 0));
        return [
            'product' => $row,
            'images' => ProductImage_forProduct((int) $row['id']),
            'maxImages' => ProductImage_maxPerProduct(),
            'remaining' => ProductImage_remaining((int) $row['id']),
            'flash' => take_flash(),
        ];
    }

function CatalogueModule_uploadImage()
{
        if (!CatalogueModule_allowed('/admin/catalogue')){
            return;
        }

        $row = CatalogueModule_platformProduct((int) (get_request_param('product_id') ?? 0));
        try {
            ProductImage_add((int) $row['id'], get_request_file('image'));
            set_flash('Image added', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/catalogue/images?id=' . (int) $row['id']);
    }

function CatalogueModule_deleteImage()
{
        if (!CatalogueModule_allowed('/admin/catalogue')){
            return;
        }

        $image = ProductImage_findById((int) (get_request_param('id') ?? 0));

        if ($image === null){
            throw new Exception("404");
        }

        // Confirms the image hangs off a platform product before removing it, so
        // this route can never reach a merchant's gallery.
        $row = CatalogueModule_platformProduct((int) $image['product_id']);

        try {
            ProductImage_delete((int) $image['id']);
            set_flash('Image removed', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/catalogue/images?id=' . (int) $row['id']);
    }

function CatalogueModule_allowed(string $next)
{
        return Access_gate('catalogue.manage', $next);
    }

function CatalogueModule_platformProduct(int $id)
{
        $row = Product_findPlatformById($id);

        if ($row === null){
            throw new Exception("404");
        }

        return $row;
    }

