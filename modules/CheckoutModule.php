<?php

// The card option needs no account, which is what makes guest checkout work.
function CheckoutModule_PaymentMethodFilter(PaymentMethodFilter $paymentMethodFilter)
{
        $paymentMethodFilter->addMethod('paystack', 'Card or transfer', 'Pay with Paystack, no account needed');
    }

function CheckoutModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('checkout', 'Charges', 'Added to every order at checkout. Set any of them to zero to switch it off.', 40);
        $settingFilter->add('checkout', 'checkout.tax_percent', 'Tax', 'number', '7.5', [], 'Percent of the cart subtotal.');
        $settingFilter->add('checkout', 'checkout.service_percent', 'Service charge', 'number', '1.5', [], 'Percent of the cart subtotal.');
        $settingFilter->add('checkout', 'checkout.shipping_flat', 'Shipping', 'number', '1500', [], 'Flat amount per order.');
    }

// The only contributor to the order total. Percentages come off the subtotal// rather than the running total, so tax is never charged on shipping.
function CheckoutModule_OrderTotalFilter(OrderTotalFilter $orderTotalFilter)
{
        $config = load_config('checkout');
        $subtotal = $orderTotalFilter->total;

        if ($subtotal <= 0){
            return;
        }

        $tax = (float) ($config['tax_percent'] ?? 0);
        $service = (float) ($config['service_percent'] ?? 0);
        $shipping = (float) ($config['shipping_flat'] ?? 0);

        $orderTotalFilter->charge('Tax (' . $tax . '%)', round($subtotal * $tax / 100, 2));
        $orderTotalFilter->charge('Service charge (' . $service . '%)', round($subtotal * $service / 100, 2));
        $orderTotalFilter->charge('Shipping', round($shipping, 2));
    }

// Orders own the sales history. ProductCatalogueFilter is where that reaches// the shop floor: a left join of paid quantities, without Core/Product// knowing an order table exists.
function CheckoutModule_ProductCatalogueFilter(ProductCatalogueFilter $filter)
{
        $filter->addSelect('COALESCE(sales.units_sold, 0) AS units_sold');
        $filter->addLeftJoin(
            '(SELECT order_items.product_id AS product_id, SUM(order_items.quantity) AS units_sold'
            . ' FROM order_items'
            . ' INNER JOIN orders ON orders.id = order_items.order_id'
            . ' WHERE orders.status = ?'
            . ' GROUP BY order_items.product_id)',
            'sales',
            'sales.product_id = products.id',
            ['paid']
        );
    }

function CheckoutModule_index()
{
        // Summary, methods and account come from CheckoutViewFilter providers;
        // flash is taken only once we know this page will render.
        $view = apply_filter(new CheckoutViewFilter());

        if (empty($view->summary['items'])){
            set_flash('Add something to your cart before checking out', 'error');
            redirect('/products');
            return;
        }

        $view->setFlash(take_flash());

        return [
            'summary' => $view->summary,
            'methods' => $view->methods,
            'account' => $view->account,
            'flash' => $view->flash,
        ];
    }

function CheckoutModule_place()
{
        $account = User_current();

        $customer = [
            'name' => (string) (get_request_param('name') ?? ''),
            'email' => (string) (get_request_param('email') ?? ''),
            'phone' => (string) (get_request_param('phone') ?? ''),
            'address' => (string) (get_request_param('address') ?? ''),
            'user_id' => $account === null ? null : (int) $account['id'],
        ];

        $method = (string) (get_request_param('payment_method') ?? '');

        // Only what the chosen option actually asked for is read off the form,
        // so the checkout collects the answers without knowing what they mean.
        $options = [];
        foreach (Checkout_methods(Checkout_summary()['total'])->fields($method) as $name => $field){
            $options[$name] = (string) (get_request_param($name) ?? '');
        }

        try {
            $result = Checkout_process($customer, $method, $options);
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/checkout');
            return;
        }

        if ($result['status'] == 'redirect'){
            redirect($result['url']);
            return;
        }

        set_flash(
            isset($result['plan'])
                ? 'First instalment of ' . format_money($result['total'])
                    . ' paid. The rest are collected on the dates they fall due.'
                : 'Paid from your wallet. Thank you.',
            'success'
        );
        redirect('/order?reference=' . urlencode($result['reference']));
    }

function CheckoutModule_callback()
{
        $reference = (string) (get_request_param('reference') ?? get_request_param('trxref') ?? '');
        try {
            $referenceValue = new PaymentReference($reference);
            Checkout_complete($referenceValue);
            set_flash('Payment received. Thank you.', 'success');
            $reference = $referenceValue->value();
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/order?reference=' . urlencode($reference));
    }

function CheckoutModule_show()
{
        $reference = (string) (get_request_param('reference') ?? '');
        if ($reference === ''){
            throw new Exception("404");
        }

        $row = Order_findByReference(new PaymentReference($reference));

        if ($row === null){
            throw new Exception("404");
        }

        // A guest order is reachable by its reference alone, but an order that
        // belongs to an account stays with that account.
        if ($row['user_id'] !== null && User_id() != (int) $row['user_id']){
            throw new Exception("404");
        }

        // Annotated order, items, panels and status maps come from OrderViewFilter
        // providers; flash is taken only once we know this page will render.
        $view = apply_filter(new OrderViewFilter($row));
        $view->setFlash(take_flash());

        return [
            'order' => $view->order,
            'items' => $view->items,
            'panels' => $view->panels,
            'flash' => $view->flash,
        ];
    }

