<?php

// The merchant's own shop floor. A customer walks in, the seller rings up what
// they are carrying, scans the QR code on the customer's wallet page, and the
// sale is taken from that wallet. Delete this file and the platform is simply
// online only again.

function StoreModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('store.sell', 'Take payment at the counter', 'Selling', ['merchant']);
    }

function StoreModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('store', 'Walk-in counter',
            'Sales rung up in a merchant\'s own shop and paid from the customer\'s wallet.', 45);
        $settingFilter->add('store', 'store.max_sale', 'Largest counter sale', 'number', '200000',
            [], 'The most a single scan of a wallet code can be charged. Zero removes the ceiling.');
    }

function StoreModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        if (!User_isLoggedIn()){
            return;
        }

        $application = Merchant_findByUser(User_id());

        if ($application === null || $application['status'] != 'approved'){
            return;
        }

        if (!Access_can('store.sell')){
            return;
        }

        $navigationFilter->addLink('POS', '/merchant/store', 40, 'GET', ['group' => 'primary']);
        $navigationFilter->addLink('Counter', '/merchant/store', 31);
    }
function StoreModule_counter()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        $merchant = $context['merchant'];
        $shelf = [];
        foreach (Product_forMerchant((int) $merchant['id']) as $row){
            if ($row['status'] == 'published'){
                $shelf[] = $row;
            }
        }

        $ids = [];
        foreach ($shelf as $row){
            $ids[] = (int) $row['id'];
        }

        return [
            'application' => $merchant,
            'shelf' => $shelf,
            'images' => ProductImage_primaryForProducts($ids),
            'items' => Store_items((int) $merchant['id']),
            'total' => Store_total((int) $merchant['id']),
            'settings' => Store_settings(),
            'pending' => Store_pending((int) $merchant['id']),
            'codeLength' => Verification_settings()['length'],
            'sales' => Order_forMerchant((int) $merchant['id'], 10),
            'takings' => (float) Order_takings((int) $merchant['id']),
            'flash' => take_flash(),
        ];
    }

function StoreModule_add()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        try {
            Store_add(
                (int) $context['merchant']['id'],
                (int) (get_request_param('product_id') ?? 0),
                (int) (get_request_param('quantity') ?? 1)
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/merchant/store');
    }

function StoreModule_remove()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        Store_remove((int) (get_request_param('product_id') ?? 0));

        redirect('/merchant/store');
    }

function StoreModule_clear()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        Store_clear();

        set_flash('Basket cleared', 'success');
        redirect('/merchant/store');
    }

function StoreModule_charge()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        try {
            $sale = Store_charge(
                $context['merchant'],
                new VerificationCode((string) (get_request_param('code') ?? ''))
            );

            set_flash(
                'Paid. ' . format_money($sale['total']) . ' taken from ' . $sale['customer']['name'] . "'s wallet.",
                'success'
            );
            redirect('/merchant/store/receipt?reference=' . urlencode($sale['reference']));
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/merchant/store');
        }
    }

// Step one of a payment: the seller scans the wallet and the customer is
// texted a code for this sale.
function StoreModule_request()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        try {
            $request = Store_requestApproval(
                $context['merchant'],
                new WalletCode((string) (get_request_param('wallet_code') ?? ''))
            );
            set_flash('We texted ' . $request['customer']['name'] . ' a code. Enter it to take the payment.', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/merchant/store');
    }

function StoreModule_cancel()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        Store_cancelApproval();
        redirect('/merchant/store');
    }

// Printed on the spot, and reachable afterwards from the counter's list of// sales. Rendered without the site layout so what comes out of the printer// is the receipt and nothing else.
function StoreModule_receipt()
{
        $context = StoreModule_countertop();
        if ($context === null){
            return;
        }

        $sale = Store_sale(
            (int) $context['merchant']['id'],
            new PaymentReference((string) (get_request_param('reference') ?? ''))
        );

        $customer = $sale['order']['user_id'] === null ? null : User_findById((int) $sale['order']['user_id']);

        $view = apply_filter(new OrderViewFilter($sale['order']));
        $order = $view->order;
        $order['placed_at_label'] = date('d M Y g:ia', strtotime($sale['order']['created_at']));
        $order['status_label'] = strtoupper($sale['order']['status']);

        return [
            'application' => $context['merchant'],
            'order' => $order,
            'items' => $sale['items'],
            'walletCode' => $customer === null ? '' : Wallet_code((int) $customer['id']),
            'app' => load_config('app'),
            'flash' => take_flash(),
        ];
    }

// Signed in, approved to sell, and holding the counter permission. Returns// null when a redirect has already been sent.
function StoreModule_countertop()
{
        if (!User_isLoggedIn()){
            set_flash('Sign in to open your counter', 'error');
            redirect('/seller/login?next=' . urlencode('/merchant/store'));
            return null;
        }

        try {
            $application = Merchant_requireSellable(User_id());
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect(Merchant_findByUser(User_id()) === null ? '/sell' : '/merchant');
            return null;
        }

        Access_guard('store.sell');

        return ['merchant' => $application];
    }

