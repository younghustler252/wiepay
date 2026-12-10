<?php

function ShopModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        $navigationFilter->addLink('Marketplace', '/products', 10, 'GET', [
            'group' => 'primary',
            'match' => ['/products', '/product'],
        ]);

        // The header search belongs to whoever owns the listing, so the layout does
        // not have to know that /products is where a search goes.
        $navigationFilter->addSearch(
            '/products',
            'q',
            'Search products...',
            (string) (get_request_param('q') ?? '')
        );

        // Categories sit beside the brand the way the theme shows them, but a shop
        // that keeps adding them would push the search box and the account links
        // off the row. Only the busiest few get a place of their own; the rest fold
        // into one menu, so the header is the same width at four categories as at
        // forty. Empty ones are left out of both.
        $categories = [];
        foreach (Product_categories() as $category){
            if ((int) $category['product_count'] > 0){
                $categories[] = $category;
            }
        }

        if (empty($categories)){
            return;
        }

        // Every category lives in the menu, which is the one thing on the row whose
        // width does not depend on how many there are. What sits beside it is a
        // shortcut to the busiest few, and a shortcut is droppable: a narrow window
        // hides them rather than shrinking the header into slivers, and nothing
        // becomes unreachable when it does.
        $items = [];
        foreach ($categories as $category){
            $items[] = [
                'label' => $category['name'],
                'uri' => ShopModule_categoryUri($category),
                'note' => (string) (int) $category['product_count'],
            ];
        }

        $navigationFilter->addMenu('Categories', '/products', $items, 11);

        foreach (ShopModule_busiest($categories) as $at => $category){
            $navigationFilter->addLink(
                $category['name'],
                ShopModule_categoryUri($category),
                12 + $at,
                'GET',
                ['shortcut' => true]
            );
        }
    }

function ShopModule_categoryUri(array $category)
{
        return '/products?category=' . urlencode($category['slug']);
    }

// The busiest categories earn the shortcuts, so what a shopper is most likely// to want is what they can reach in one click. Sorted here rather than in the// query, because the menu and the storefront both want them by name.
function ShopModule_busiest(array $categories)
{
        $config = load_config('shop');
        $room = (int) ($config['header_categories'] ?? 3);

        if ($room < 1){
            return [];
        }

        usort($categories, function ($first, $second) {
            $difference = (int) $second['product_count'] - (int) $first['product_count'];
            return $difference !== 0 ? $difference : strcasecmp($first['name'], $second['name']);
        });

        return array_slice($categories, 0, $room);
    }

function ShopModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('shop', 'Shop', 'How the product listing behaves.', 15);
        $settingFilter->add('shop', 'shop.per_page', 'Products per page', 'number', '9');
        $settingFilter->add('shop', 'shop.header_categories', 'Categories named in the header', 'number', '3');
        $settingFilter->add('shop', 'shop.related_count', 'Related products on the detail page', 'number', '4');
    }

function ShopModule_perPage()
{
        $config = load_config('shop');
        $perPage = (int) ($config['per_page'] ?? 9);

        return $perPage > 0 ? $perPage : 9;
    }

function ShopModule_relatedCount()
{
        $config = load_config('shop');
        $count = (int) ($config['related_count'] ?? 4);

        return $count > 0 ? $count : 4;
    }

function ShopModule_index()
{
        $request = get_request_data();
        $category = (string) ($request['category'] ?? '');

        // Slugs from header links become ids here so the builder and the
        // Category contributor both see a numeric category_id.
        $request['category_id'] = ShopModule_categoryId($category);
        $request['min_price'] = ShopModule_price($request['min_price'] ?? null);
        $request['max_price'] = ShopModule_price($request['max_price'] ?? null);

        // Sidebar and filter-form data come from ProductsViewFilter providers;
        // the listing itself stays intentional here.
        $view = apply_filter(new ProductsViewFilter($request));
        $result = Product_paginate($request, ShopModule_perPage());

        return [
            'result' => $result,
            'categories' => $view->categories,
            'illustratedCategories' => $view->illustratedCategories,
            'merchants' => $view->merchants,
            'priceRange' => $view->priceRange,
            'sortOptions' => $view->sortOptions,
            'listingSummary' => Product_listingSummary($result),
            'category' => $category,
            'flash' => take_flash(),
        ];
    }

function ShopModule_price($value)
{
        $value = trim((string) ($value ?? ''));
        if ($value === '' || !is_numeric($value)){
            return 0.0;
        }

        $amount = (float) $value;

        return $amount > 0 ? $amount : 0.0;
    }

function ShopModule_show()
{
        $slug = (string) (get_request_param('slug') ?? '');
        if ($slug === ''){
            throw new Exception("404");
        }

        $row = Product_findBySlug($slug);

        if ($row === null){
            throw new Exception("404");
        }

        $viewer = User_id();

        return [
            'product' => $row,
            'images' => ProductImage_publicForProduct((int) $row['id']),
            'reviews' => Review_publicForProduct((int) $row['id'], $viewer),
            'summary' => Review_summaryForProduct((int) $row['id']),
            'ratings' => Review_ratings(),
            // The customer's own review, so the form offers to change it rather
            // than pretending they can write a second one.
            'mine' => Review_findByCustomer((int) $row['id'], $viewer),
            'viewer' => $viewer,
            'related' => Product_relatedInCategory(
                (int) $row['category_id'],
                (int) $row['id'],
                ShopModule_relatedCount()
            ),
            'flash' => take_flash(),
        ];
    }

// A category arrives as an id from the filter form, or as a slug from a link.
function ShopModule_categoryId(string $category)
{
        if ($category === ''){
            return 0;
        }

        if (ctype_digit($category)){
            return (int) $category;
        }

        $row = Product_categoryBySlug($category);

        return $row === null ? 0 : (int) $row['id'];
    }

