<?php 

// Categories were read-only until somebody had to run them: they arrived with
// the seed and nothing could add, rename or illustrate one. This owns that side
// of them. Storefront joins and category filters on product queries are
// contributed here via the product purpose filters, so Product never writes the
// categories table into its own query.
//
// A category carries at most one picture, and that is a column rather than a
// table, so a second upload has nowhere to go but over the first.

function Category_all()
{
        return db_fetch_all("SELECT * FROM categories ORDER BY name ASC");
    }

// The list the back office works from: every category, with how many// products would be orphaned by deleting it.
function Category_withCounts()
{
        return db_fetch_all(
            "SELECT categories.*, ("
            . " SELECT COUNT(*) FROM products WHERE products.category_id = categories.id"
            . ") AS product_count FROM categories ORDER BY categories.name ASC"
        );
    }

function Category_findById(int $id)
{
        return db_fetch("SELECT * FROM categories WHERE id = ?", [$id]);
    }

function Category_findBySlug(string $slug)
{
        return db_fetch("SELECT * FROM categories WHERE slug = ?", [trim($slug)]);
    }

function Category_expect(int $id)
{
        $category = Category_findById($id);

        if ($category === null){
            throw new Exception("That category is not on record");
        }

        return $category;
    }

function Category_allowedMimes()
{
        $config = load_config('uploads');
        return $config['image_mimes'] ?? ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    }

// Slugs are what a category is called in a URL, so they have to stay unique// whatever anybody types. The category being renamed is left out of the// comparison, or saving a name unchanged would collide with itself.
function Category_slugFor(string $name, int $ignoreId = 0)
{
        $base = trim(preg_replace('/-+/', '-', preg_replace('/[^a-z0-9]+/', '-', strtolower($name))), '-');

        if ($base === ''){
            $base = 'category';
        }

        $base = substr($base, 0, 130);
        $slug = $base;
        $suffix = 2;

        while (db_fetch("SELECT id FROM categories WHERE slug = ? AND id <> ?", [$slug, $ignoreId]) !== null){
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

function Category_create(CategoryName $name, array $file = [], int $adminId = 0)
{
        $name = $name->value();

        if (db_fetch("SELECT id FROM categories WHERE name = ?", [$name]) !== null){
            throw new Exception("There is already a category called {$name}");
        }

        $stored = Category_storeImage($file);

        try {
            db_query(
                "INSERT INTO categories (name, slug, image_path, image_mime) VALUES (?, ?, ?, ?)",
                [$name, Category_slugFor($name), $stored['path'], $stored['mime']]
            );
        } catch (Exception $e) {
            Category_discard($stored);
            throw $e;
        }

        $id = (int) db_insert_id();

        Category_announce($id, 'created', $adminId);

        return $id;
    }

function Category_rename(int $id, CategoryName $name, int $adminId = 0)
{
        $category = Category_expect($id);
        $name = $name->value();

        if (db_fetch("SELECT id FROM categories WHERE name = ? AND id <> ?", [$name, $id]) !== null){
            throw new Exception("There is already a category called {$name}");
        }

        db_query(
            "UPDATE categories SET name = ?, slug = ? WHERE id = ?",
            [$name, Category_slugFor($name, $id), $id]
        );

        if ($category['name'] !== $name){
            Category_announce($id, 'renamed', $adminId);
        }

        return Category_findById($id);
    }

// One image per category is the whole rule, so this replaces rather than// adds, and the picture it replaced does not stay on the disk.
function Category_setImage(int $id, array $file, int $adminId = 0)
{
        $category = Category_expect($id);
        $stored = Category_storeImage($file);

        if ($stored['path'] === ''){
            throw new Exception("Choose an image to upload");
        }

        try {
            db_query(
                "UPDATE categories SET image_path = ?, image_mime = ? WHERE id = ?",
                [$stored['path'], $stored['mime'], $id]
            );
        } catch (Exception $e) {
            Category_discard($stored);
            throw $e;
        }

        Category_forget($category['image_path']);

        Category_announce($id, 'image added', $adminId);

        return Category_findById($id);
    }

function Category_removeImage(int $id, int $adminId = 0)
{
        $category = Category_expect($id);

        if ($category['image_path'] === ''){
            throw new Exception("That category has no image to remove");
        }

        db_query("UPDATE categories SET image_path = ?, image_mime = ? WHERE id = ?", ['', '', $id]);

        Category_forget($category['image_path']);

        Category_announce($id, 'image removed', $adminId);

        return Category_findById($id);
    }

// products.category_id has no null to fall back to, so a category holding// products cannot be deleted without leaving them pointing at nothing.
function Category_delete(int $id, int $adminId = 0)
{
        $category = Category_expect($id);
        $holding = db_count("SELECT * FROM products WHERE category_id = ?", [$id]);

        if ($holding > 0){
            throw new Exception(
                "{$category['name']} still holds {$holding} product" . ($holding == 1 ? '' : 's')
                . ". Move them to another category first."
            );
        }

        db_query("DELETE FROM categories WHERE id = ?", [$id]);

        Category_forget($category['image_path']);

        Moderation_log($adminId, 'category', $id, 'deleted', $category['name']);

        do_action(new CategoryDeletedHook($id, $category['name'], $adminId));

        return true;
    }

// An empty file field is not an error anywhere a picture is optional, so it// reads back as nothing stored rather than as a refusal.
function Category_storeImage(array $file)
{
        if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE){
            return ['path' => '', 'mime' => ''];
        }

        $stored = Upload_store($file, 'categories', Category_allowedMimes(), true);

        return ['path' => $stored['path'], 'mime' => $stored['mime_type']];
    }

function Category_discard(array $stored)
{
        Category_forget($stored['path']);
    }

function Category_forget(string $path)
{
        if (trim($path) === ''){
            return;
        }

        Upload_delete($path);
    }

function Category_announce(int $id, string $action, int $adminId)
{
        $category = Category_findById($id);

        Moderation_log($adminId, 'category', $id, $action, $category['name']);

        do_action(new CategorySavedHook(
            $id,
            $category['name'],
            $category['slug'],
            $action,
            $category['image_path'] !== '',
            $adminId
        ));
    }

// The catalogue asks for category columns and, when the shopper named one,// the matching where — Product never has to know the categories table.
function Category_ProductCatalogueFilter(ProductCatalogueFilter $filter)
{
        Category_attachCategory($filter);
        if ($filter->categoryId > 0){
            $filter->addWhere('products.category_id = ?', [$filter->categoryId]);
        }
    }

function Category_ProductLookupFilter(ProductLookupFilter $filter)
{
        Category_attachCategory($filter);
    }

function Category_ProductAdminFilter(ProductAdminFilter $filter)
{
        Category_attachCategory($filter);
        if ($filter->categoryId > 0){
            $filter->addWhere('products.category_id = ?', [$filter->categoryId]);
        }
    }

function Category_attachCategory(mixed $filter)
{
        $filter->addSelect('categories.name AS category_name')
            ->addSelect('categories.slug AS category_slug')
            ->addLeftJoin('categories', 'categories', 'categories.id = products.category_id');
    }

