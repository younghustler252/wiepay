<?php

function MerchantModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('products.create', 'List a new product', 'Selling', ['merchant']);
        $permissionFilter->add('products.manage_own', 'Manage own products', 'Selling', ['merchant']);
        $permissionFilter->add('images.manage_own', 'Upload and remove own product images', 'Selling', ['merchant']);
    }

function MerchantModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        $application = User_isLoggedIn() ? Merchant_findByUser(User_id()) : null;
        $config = load_config('app');
        $platform = $config['name'] ?? 'us';

        // Customers and guests get one way across to the seller side.
        if (!User_isLoggedIn() || !User_isSeller(User_current())){
            $navigationFilter->addLink('Sell on ' . $platform, '/sell', 30, 'GET', ['group' => 'primary']);
            return;
        }

        $navigationFilter->addLink('Dashboard', '/merchant', 30, 'GET', ['group' => 'primary']);
        $navigationFilter->addLink('Dashboard', '/merchant', 30);
    }

// The public pitch at /sell. Anyone can read it; only the button changes with who is looking.
function MerchantModule_landing()
{
        $application = User_isLoggedIn() ? Merchant_findByUser(User_id()) : null;
        $settlement = Settlement_settings();

        return [
            'isSeller' => User_isLoggedIn() && User_isSeller(User_current()),
            'commission' => (float) $settlement['commission_percent'],
            'application' => $application ?: null,
            'holdDays' => (float) ($settlement['hold_days'] ?? 1),
            'flash' => take_flash(),
        ];
    }

function MerchantModule_apply()
{
        if (!User_isLoggedIn()){
            set_flash('Sign in to your seller account to apply', 'error');
            redirect('/seller/login?next=/sell/apply');
            return;
        }

        if (!User_isVerified(User_id())){
            set_flash('Verify your phone number first', 'error');
            redirect('/verify');
            return;
        }

        $application = Merchant_findByUser(User_id());

        if ($application !== null){
            redirect('/merchant');
            return;
        }

        try {
            $banks = Paystack_banks();
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            $banks = [];
        }

        return [
            'banks' => $banks,
            'sellerTypes' => Merchant_sellerTypes(),
            'documentTypes' => Merchant_documentTypes(),
            'requiredDocument' => Merchant_requiredDocumentType(),
            'account' => User_current(),
            'flash' => take_flash(),
        ];
    }

function MerchantModule_submit()
{
        $account = User_current();

        if ($account === null){
            redirect('/seller/login?next=/sell');
            return;
        }

        $files = [];
        foreach (array_keys(Merchant_documentTypes()) as $type){
            $files[$type] = get_request_file($type);
        }

        try {
            Merchant_apply(
                (int) $account['id'],
                (string) (get_request_param('seller_type') ?? ''),
                new BusinessName((string) (get_request_param('business_name') ?? '')),
                new BusinessAddress((string) (get_request_param('business_address') ?? '')),
                new Phone((string) (get_request_param('business_phone') ?? '')),
                $files,
                new BankCode((string) (get_request_param('bank_code') ?? '')),
                new BankAccountNumber((string) (get_request_param('account_number') ?? '')),
                new BankAccountName((string) (get_request_param('account_name') ?? '')),
                (string) (get_request_param('registration_number') ?? '')
            );

            set_flash('Your KYC application is in. We will review it and let you know.', 'success');
            redirect('/merchant');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/sell/apply');
        }
    }

function MerchantModule_dashboard()
{
        $account = User_current();

        if ($account === null){
            redirect('/seller/login?next=/merchant');
            return;
        }

        $application = Merchant_findByUser((int) $account['id']);

        if ($application === null){
            redirect('/sell/apply');
            return;
        }

        // Everything but an approved application gets the status page, which is
        // also where a rejection reason is explained.
        if ($application['status'] != 'approved'){
            return [
                'application' => $application,
                'statuses' => Merchant_statuses(),
                'flash' => take_flash(),
            ];
        }

        return [
            'application' => $application,
            'products' => Product_forMerchant((int) $application['id']),
            'maxImages' => ProductImage_maxPerProduct(),
            'flash' => take_flash(),
        ];       
        
                $products = Product_forMerchant((int) $application['id']);
        $ids = [];
        foreach ($products as $row){
            $ids[] = (int) $row['id'];
        }

        return [
            'application' => $application,
            'products' => $products,
            'images' => ProductImage_primaryForProducts($ids),
            'maxImages' => ProductImage_maxPerProduct(),
            'flash' => take_flash(),
        ];
    }

function MerchantModule_newProduct()
{
        $context = MerchantModule_sellingContext('/merchant/products/new');
        if ($context === null){
            return;
        }

        return [
            'application' => $context['merchant'],
            'categories' => Product_allCategories(),
            'flash' => take_flash(),
        ];
    }

function MerchantModule_createProduct()
{
        $context = MerchantModule_sellingContext('/merchant/products/new');
        if ($context === null){
            return;
        }

        try {
            $id = Product_createForMerchant((int) $context['merchant']['id'], [
                'name' => (string) (get_request_param('name') ?? ''),
                'description' => (string) (get_request_param('description') ?? ''),
                'category_id' => (int) (get_request_param('category_id') ?? 0),
                'price' => (float) (get_request_param('price') ?? 0),
                'old_price' => (float) (get_request_param('old_price') ?? 0),
                'stock' => (int) (get_request_param('stock') ?? 0),
            ]);

            set_flash('Product listed. Add up to six images next.', 'success');
            redirect('/merchant/products/images?id=' . $id);
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/merchant/products/new');
        }
    }

function MerchantModule_importForm()
{
        $context = MerchantModule_sellingContext('/merchant/products/import');
        if ($context === null){
            return;
        }

        return [
            'application' => $context['merchant'],
            'headers' => Product_csvHeaders(),
            'maxRows' => Product_maxCsvRows(),
            'categories' => Product_allCategories(),
            'flash' => take_flash(),
        ];
    }

function MerchantModule_importTemplate()
{
        $context = MerchantModule_sellingContext('/merchant/products/import');
        if ($context === null){
            return;
        }

        $csv = Product_csvTemplate();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="product-import-template.csv"');
        header('Content-Length: ' . strlen($csv));
        echo $csv;
    }

function MerchantModule_importUpload()
{
        $context = MerchantModule_sellingContext('/merchant/products/import');
        if ($context === null){
            return;
        }

        try {
            $result = Product_importForMerchant((int) $context['merchant']['id'], get_request_file('csv'));
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/merchant/products/import');
            return;
        }

        set_flash(MerchantModule_importFlash($result), $result['failed_count'] > 0 ? 'error' : 'success');
        redirect($result['created_count'] > 0 ? '/merchant' : '/merchant/products/import');
    }

function MerchantModule_importFlash(array $result)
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

// Correcting a listing is a different permission from making one: a seller// can be trusted with the products they already have without being able to// add more, and until now nothing in the app checked products.manage_own.
function MerchantModule_editProduct()
{
        $context = MerchantModule_sellingContext('/merchant', 'products.manage_own');
        if ($context === null){
            return;
        }

        $row = MerchantModule_ownedProduct($context['merchant'], (int) (get_request_param('id') ?? 0));
        return [
            'application' => $context['merchant'],
            'product' => $row,
            'categories' => Product_allCategories(),
            'statuses' => Product_statuses(),
            'imageCount' => count(ProductImage_forProduct((int) $row['id'])),
            'flash' => take_flash(),
        ];
    }

function MerchantModule_updateProduct()
{
        $context = MerchantModule_sellingContext('/merchant', 'products.manage_own');
        if ($context === null){
            return;
        }

        // Ownership is proved before anything is read from the form, so a posted
        // id belonging to somebody else is a 404 rather than a validation error.
        $row = MerchantModule_ownedProduct($context['merchant'], (int) (get_request_param('id') ?? 0));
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

        redirect('/merchant/products/edit?id=' . (int) $row['id']);
    }

function MerchantModule_images()
{
        $context = MerchantModule_sellingContext('/merchant');
        if ($context === null){
            return;
        }

        $product = MerchantModule_ownedProduct($context['merchant'], (int) (get_request_param('id') ?? 0));
        return [
            'application' => $context['merchant'],
            'product' => $product,
            'images' => ProductImage_forProduct((int) $product['id']),
            'maxImages' => ProductImage_maxPerProduct(),
            'remaining' => ProductImage_remaining((int) $product['id']),
            'flash' => take_flash(),
        ];
    }

function MerchantModule_uploadImage()
{
        $context = MerchantModule_sellingContext('/merchant');
        if ($context === null){
            return;
        }

        $productId = (int) (get_request_param('product_id') ?? 0);
        $product = MerchantModule_ownedProduct($context['merchant'], $productId);

        try {
            ProductImage_add((int) $product['id'], get_request_file('image'));
            set_flash('Image added', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/merchant/products/images?id=' . (int) $product['id']);
    }

function MerchantModule_deleteImage()
{
        $context = MerchantModule_sellingContext('/merchant');
        if ($context === null){
            return;
        }

        $image = ProductImage_findById((int) (get_request_param('id') ?? 0));

        if ($image === null){
            throw new Exception("404");
        }

        $product = MerchantModule_ownedProduct($context['merchant'], (int) $image['product_id']);

        try {
            ProductImage_delete((int) $image['id']);
            set_flash('Image removed', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/merchant/products/images?id=' . (int) $product['id']);
    }

// Signed in, has an approved KYC record, and holds the selling permission.// Returns null when a redirect has already been sent.//// KYC status is read before the permission so an applicant who is still// waiting is told so, rather than being shown a bare refusal. Both checks// have to pass either way.
function MerchantModule_sellingContext(string $next, string $permission = 'products.create')
{
        if (!User_isLoggedIn()){
            set_flash('Sign in to continue', 'error');
            redirect('/seller/login?next=' . urlencode($next));
            return null;
        }

        $application = null;

        try {
            $application = Merchant_requireSellable(User_id());
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect(Merchant_findByUser(User_id()) === null ? '/sell' : '/merchant');
            return null;
        }

        Access_guard($permission);

        return ['merchant' => $application];
    }

function MerchantModule_ownedProduct(array $application, int $productId)
{
        $row = Product_findById($productId);

        if ($row === null || (int) $row['merchant_id'] !== (int) $application['id']){
            throw new Exception("404");
        }

        return $row;
    }

