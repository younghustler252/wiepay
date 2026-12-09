<?php

function Cart_raw()
{
        $cart = get_session('cart');
        return is_array($cart) ? $cart : [];
    }

function Cart_save(array $cart)
{
        set_session('cart', $cart);
    }

function Cart_add(int $productId, int $quantity = 1)
{
        $row = Product_findPublicById($productId);

        if ($row === null){
            throw new Exception("That product is no longer available");
        }

        if ((int) $row['stock'] < 1){
            throw new Exception($row['name'] . " is out of stock");
        }

        $quantity = $quantity < 1 ? 1 : $quantity;
        $cart = Cart_raw();
        $current = isset($cart[$productId]) ? (int) $cart[$productId] : 0;
        $wanted = $current + $quantity;

        if ($wanted > (int) $row['stock']){
            $wanted = (int) $row['stock'];
        }

        $cart[$productId] = $wanted;
        Cart_save($cart);

        return $wanted;
    }

function Cart_update(int $productId, int $quantity)
{
        if ($quantity < 1){
            return Cart_remove($productId);
        }

        $row = Product_findPublicById($productId);

        if ($row === null){
            return Cart_remove($productId);
        }

        if ($quantity > (int) $row['stock']){
            $quantity = (int) $row['stock'];
        }

        $cart = Cart_raw();
        if ($quantity < 1){
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $quantity;
        }
        Cart_save($cart);

        return $quantity;
    }

function Cart_remove(int $productId)
{
        $cart = Cart_raw();
        unset($cart[$productId]);
        Cart_save($cart);

        return 0;
    }

function Cart_clear()
{
        Cart_save([]);
    }

function Cart_items()
{
        $cart = Cart_raw();
        if (empty($cart)){
            return [];
        }

        // A product pulled from the storefront after it was added simply drops
        // out of the cart, rather than sitting there unbuyable.
        $rows = Product_findManyPublic(array_keys($cart));

        $items = [];
        foreach ($rows as $row){
            $id = (int) $row['id'];
            $quantity = (int) $cart[$id];
            if ($quantity < 1){
                continue;
            }

            $price = (float) $row['price'];
            $items[] = [
                'product_id' => $id,
                'name' => $row['name'],
                'slug' => $row['slug'],
                'price' => $price,
                'quantity' => $quantity,
                'subtotal' => $price * $quantity,
            ];
        }

        return $items;
    }

function Cart_total()
{
        $total = 0.0;
        foreach (Cart_items() as $item){
            $total = $total + $item['subtotal'];
        }

        return $total;
    }

function Cart_count()
{
        $count = 0;
        foreach (Cart_raw() as $quantity){
            $count = $count + (int) $quantity;
        }

        return $count;
    }

