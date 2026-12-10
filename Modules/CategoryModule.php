<?php

// Back office management of the categories the storefront browses by, plus the
// route that hands out their pictures. Categories themselves are older than this
// module and are read all over the app; only running them lives here.

function CategoryModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('categories.manage', 'Add, rename and illustrate categories', 'Catalogue');
    }

function CategoryModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Categories', '/admin/categories', 'categories.manage', 45);
    }

function CategoryModule_index()
{
        if (!CategoryModule_allowed()){
            return;
        }

        $uploads = load_config('uploads');

        return [
            'categories' => Category_withCounts(),
            'maxSize' => (int) ($uploads['max_size'] ?? 0),
            'flash' => take_flash(),
        ];
    }

function CategoryModule_create()
{
        if (!CategoryModule_allowed()){
            return;
        }

        try {
            Category_create(
                new CategoryName((string) (get_request_param('name') ?? '')),
                get_request_file('image'),
                User_id()
            );
            set_flash('Category added', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/categories');
    }

// The name and the picture are saved by one form, because that is how they// are edited. An empty file field means the picture stays as it is.
function CategoryModule_update()
{
        if (!CategoryModule_allowed()){
            return;
        }

        $id = (int) (get_request_param('id') ?? 0);
        $file = get_request_file('image');

        try {
            Category_rename($id, new CategoryName((string) (get_request_param('name') ?? '')), User_id());

            if (isset($file['error']) && (int) $file['error'] !== UPLOAD_ERR_NO_FILE){
                Category_setImage($id, $file, User_id());
                set_flash('Category saved, and its image with it', 'success');
            } else {
                set_flash('Category saved', 'success');
            }
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/categories');
    }

function CategoryModule_removeImage()
{
        if (!CategoryModule_allowed()){
            return;
        }

        try {
            Category_removeImage((int) (get_request_param('id') ?? 0), User_id());
            set_flash('Image removed', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/categories');
    }

function CategoryModule_delete()
{
        if (!CategoryModule_allowed()){
            return;
        }

        try {
            Category_delete((int) (get_request_param('id') ?? 0), User_id());
            set_flash('Category deleted', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/categories');
    }

// Category pictures are shop signage, so anyone browsing may see one. The// file is still served through here rather than from a public folder, which// is what keeps every upload in one place with one set of rules.
function CategoryModule_image()
{
        $row = Category_findById((int) (get_request_param('id') ?? 0));

        if ($row === null || $row['image_path'] === ''){
            throw new Exception("404");
        }

        Upload_stream($row['image_path'], $row['image_mime']);
    }

function CategoryModule_allowed()
{
        return Access_gate('categories.manage', '/admin/categories');
    }

