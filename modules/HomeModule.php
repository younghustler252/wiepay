<?php

// The storefront home page: the slides the back office manages, then a handful
// of products to walk into. Remove this file and '/' stops resolving, while the
// shop at /products carries on untouched.

function HomeModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('home', 'Home page', 'What sits under the slides.', 16);
        $settingFilter->add('home', 'home.featured_count', 'Products to feature', 'number', '6');
    }

function HomeModule_featuredCount()
{
        $config = load_config('home');
        $count = (int) ($config['featured_count'] ?? 6);

        return $count > 0 ? $count : 6;
    }

function HomeModule_index()
{
        return [
            'slides' => BannerSlide_visible(),
            'result' => Product_paginate([
                'sort' => 'latest',
                'page' => 1,
            ], HomeModule_featuredCount()),
            'categories' => Product_categories(),
            'sellers' => array_slice(Product_sellingMerchants(), 0, 8),
            'flash' => take_flash(),
        ];
    }

