<?php

function CartModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        $count = Cart_count();
        $label = $count > 0 ? 'Cart (' . $count . ')' : 'Cart';

        $navigationFilter->addLink($label, '/cart', 20, 'GET', [
            'group' => 'cart',
            'icon' => 'fa-shopping-cart',
            'badge' => $count > 0 ? (string) $count : '',
        ]);
    }

function CartModule_index()
{
        $summary = Checkout_summary();
        $ids = array_map(function ($item) {
            return (int) $item['product_id'];
        }, $summary['items']);

        return [
            'summary' => $summary,
            'images' => ProductImage_primaryForProducts($ids),
            'flash' => take_flash(),
        ];
    }

function CartModule_add()
{
        $productId = (int) (get_request_param('product_id') ?? 0);
        $quantity = (int) (get_request_param('quantity') ?? 1);
        $ajax = CartModule_wantsJson();

        try {
            Cart_add($productId, $quantity);
            $message = 'Added to your cart';
            $ok = true;
        } catch (Exception $e) {
            $message = $e->getMessage();
            $ok = false;
        }

        // AJAX add-to-cart stays on the page: the badge and toast update from
        // this payload. A normal form submit still lands on /cart.
        if ($ajax){
            CartModule_json([
                'ok' => $ok,
                'message' => $message,
                'count' => Cart_count(),
            ]);
            return;
        }

        set_flash($message, $ok ? 'success' : 'error');
        redirect('/cart');
    }

function CartModule_update()
{
        Cart_update(
            (int) (get_request_param('product_id') ?? 0),
            (int) (get_request_param('quantity') ?? 0)
        );

        set_flash('Cart updated', 'success');
        redirect('/cart');
    }

function CartModule_remove()
{
        Cart_remove((int) (get_request_param('product_id') ?? 0));

        set_flash('Item removed', 'success');
        redirect('/cart');
    }

function CartModule_clear()
{
        Cart_clear();

        set_flash('Your cart is empty again', 'success');
        redirect('/cart');
    }

function CartModule_wantsJson()
{
        $requested = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($requested === 'xmlhttprequest'){
            return true;
        }

        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');

        return stripos($accept, 'application/json') !== false;
    }

function CartModule_json(array $payload)
{
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
    }

