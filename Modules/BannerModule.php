<?php

// Back office management of the home page slides, plus the route that hands out
// their images. Slide images live outside the document root like every other
// upload, so a hidden slide's artwork is not reachable by guessing a filename.

function BannerModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('banners.manage', 'Manage the home page slides', 'Home page');
    }

function BannerModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Home page slides', '/admin/banners', 'banners.manage', 50);
    }

function BannerModule_index()
{
        if (!BannerModule_allowed()){
            return;
        }

        return [
            'slides' => BannerSlide_all(),
            'statuses' => BannerSlide_statuses(),
            'counts' => BannerSlide_counts(),
            'flash' => take_flash(),
        ];
    }

function BannerModule_create()
{
        if (!BannerModule_allowed()){
            return;
        }

        try {
            BannerSlide_create(BannerModule_details(), get_request_file('image'), User_id());
            set_flash('Slide added to the home page', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/banners');
    }

function BannerModule_update()
{
        if (!BannerModule_allowed()){
            return;
        }

        try {
            BannerSlide_update(
                (int) (get_request_param('id') ?? 0),
                BannerModule_details(),
                get_request_file('image'),
                User_id()
            );
            set_flash('Slide updated', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/banners');
    }

function BannerModule_setStatus()
{
        if (!BannerModule_allowed()){
            return;
        }

        try {
            $updated = BannerSlide_setStatus(
                (int) (get_request_param('id') ?? 0),
                (string) (get_request_param('status') ?? ''),
                User_id()
            );
            set_flash(
                $updated['status'] == 'visible' ? 'Slide is live on the home page' : 'Slide is hidden',
                'success'
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/banners');
    }

function BannerModule_move()
{
        if (!BannerModule_allowed()){
            return;
        }

        $direction = (string) (get_request_param('direction') ?? '') == 'up' ? 'up' : 'down';

        try {
            BannerSlide_move((int) (get_request_param('id') ?? 0), $direction);
            set_flash('Order updated', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/banners');
    }

function BannerModule_delete()
{
        if (!BannerModule_allowed()){
            return;
        }

        try {
            BannerSlide_delete((int) (get_request_param('id') ?? 0), User_id());
            set_flash('Slide deleted', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/banners');
    }

// A hidden slide's image is only served to whoever manages the slides, so// hiding one really does take it off the internet.
function BannerModule_image()
{
        $row = BannerSlide_findById((int) (get_request_param('id') ?? 0));

        if ($row === null || $row['image_path'] === ''){
            throw new Exception("404");
        }

        if ($row['status'] != 'visible' && !can('banners.manage')){
            throw new Exception("404");
        }

        Upload_stream($row['image_path'], $row['image_mime']);
    }

function BannerModule_details()
{
        return [
            'title' => (string) (get_request_param('title') ?? ''),
            'subtitle' => (string) (get_request_param('subtitle') ?? ''),
            'link_url' => (string) (get_request_param('link_url') ?? ''),
            'link_label' => (string) (get_request_param('link_label') ?? ''),
            'status' => (string) (get_request_param('status') ?? 'visible'),
        ];
    }

function BannerModule_allowed()
{
        return Access_gate('banners.manage', '/admin/banners');
    }

