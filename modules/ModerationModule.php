<?php

// Content moderation is its own module: it contributes its own permissions and
// its own back office sections, and the rest of the app does not know it exists.

function ModerationModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('products.moderate', 'Publish or hide any product', 'Moderation', ['moderator']);
        $permissionFilter->add('images.moderate', 'Flag an image as inappropriate', 'Moderation', ['moderator']);
    }

function ModerationModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Products', '/admin/products', 'products.moderate', 30);
        $adminMenuFilter->addItem('Images', '/admin/images', 'images.moderate', 40);
    }

function ModerationModule_products()
{
        if (!Access_gate('products.moderate', '/admin/products')){
            return;
        }

        $status = (string) (get_request_param('status') ?? '');
        $statuses = Product_statuses();

        if ($status !== '' && !isset($statuses[$status])){
            $status = '';
        }

        return [
            'products' => Product_adminList($status, 0, (string) (get_request_param('q') ?? '')),
            'statuses' => $statuses,
            'status' => $status,
            'search' => (string) (get_request_param('q') ?? ''),
            'flash' => take_flash(),
        ];
    }

function ModerationModule_setStatus()
{
        if (!Access_gate('products.moderate', '/admin/products')){
            return;
        }

        try {
            Product_setStatus(
                (int) (get_request_param('id') ?? 0),
                (string) (get_request_param('status') ?? ''),
                User_id(),
                (string) (get_request_param('note') ?? '')
            );
            set_flash('Product visibility updated', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/products');
    }

function ModerationModule_images()
{
        if (!Access_gate('images.moderate', '/admin/images')){
            return;
        }

        $status = (string) (get_request_param('status') ?? '');

        if (!in_array($status, ['visible', 'flagged'])){
            $status = '';
        }

        return [
            'images' => ProductImage_queue($status),
            'counts' => ProductImage_counts(),
            'status' => $status,
            'flash' => take_flash(),
        ];
    }

function ModerationModule_flag()
{
        if (!Access_gate('images.moderate', '/admin/images')){
            return;
        }

        try {
            ProductImage_flag(
                (int) (get_request_param('id') ?? 0),
                User_id(),
                new FlagReason((string) (get_request_param('reason') ?? ''))
            );
            set_flash('Image flagged. Customers can no longer see it.', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/images');
    }

function ModerationModule_clear()
{
        if (!Access_gate('images.moderate', '/admin/images')){
            return;
        }

        try {
            ProductImage_clearFlag((int) (get_request_param('id') ?? 0), User_id());
            set_flash('Flag cleared. The image is public again.', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/images');
    }

