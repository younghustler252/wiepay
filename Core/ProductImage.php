<?php

function ProductImage_maxPerProduct()
{
        $config = load_config('uploads');
        return (int) ($config['max_product_images'] ?? 6);
    }

function ProductImage_findById(int $id)
{
        return db_fetch("SELECT * FROM product_images WHERE id = ?", [$id]);
    }

function ProductImage_expect(int $id)
{
        $image = ProductImage_findById($id);

        if ($image === null){
            throw new Exception("That image is not on record");
        }

        return $image;
    }

function ProductImage_forProduct(int $productId)
{
        return db_fetch_all(
            "SELECT * FROM product_images WHERE product_id = ? ORDER BY position ASC, id ASC",
            [$productId]
        );
    }

// A flagged image is never handed to the storefront.
function ProductImage_publicForProduct(int $productId)
{
        return db_fetch_all(
            "SELECT * FROM product_images WHERE product_id = ? AND status = ? ORDER BY position ASC, id ASC",
            [$productId, 'visible']
        );
    }

function ProductImage_countForProduct(int $productId)
{
        return db_count("SELECT * FROM product_images WHERE product_id = ?", [$productId]);
    }

function ProductImage_remaining(int $productId)
{
        $left = ProductImage_maxPerProduct() - ProductImage_countForProduct($productId);
        return $left < 0 ? 0 : $left;
    }

// The cap is enforced here rather than in a form, so it holds no matter which// route or module is doing the uploading.
function ProductImage_add(int $productId, array $file)
{
        if (Product_findById($productId) === null){
            throw new Exception("That product is not on record");
        }

        $maximum = ProductImage_maxPerProduct();
        $existing = ProductImage_countForProduct($productId);

        if ($existing >= $maximum){
            throw new Exception("A product can have at most {$maximum} images, and this one already has {$existing}");
        }

        $uploadConfig = load_config('uploads');
        $allowed = $uploadConfig['image_mimes'] ?? ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        $stored = Upload_store($file, 'products', $allowed, true);

        try {
            db_query(
                "INSERT INTO product_images (product_id, path, original_name, mime_type, size, position, status, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $productId,
                    $stored['path'],
                    $stored['original_name'],
                    $stored['mime_type'],
                    $stored['size'],
                    $existing,
                    'visible',
                    date('Y-m-d H:i:s'),
                ]
            );
        } catch (Exception $e) {
            Upload_delete($stored['path']);
            throw $e;
        }

        return (int) db_insert_id();
    }

function ProductImage_flag(int $id, int $adminId, FlagReason $reason)
{
        $image = ProductImage_expect($id);

        db_query(
            "UPDATE product_images SET status = ?, flag_reason = ?, flagged_by = ?, flagged_at = ? WHERE id = ?",
            ['flagged', $reason->value(), $adminId > 0 ? $adminId : null, date('Y-m-d H:i:s'), $id]
        );

        Moderation_log($adminId, 'product_image', $id, 'flagged', $reason->value());

        do_action(new ProductImageFlaggedHook($id, (int) $image['product_id'], $adminId, $reason->value()));

        return ProductImage_findById($id);
    }

function ProductImage_clearFlag(int $id, int $adminId)
{
        ProductImage_expect($id);

        db_query(
            "UPDATE product_images SET status = ?, flag_reason = ?, flagged_by = ?, flagged_at = ? WHERE id = ?",
            ['visible', '', null, null, $id]
        );

        Moderation_log($adminId, 'product_image', $id, 'flag_cleared', '');

        return ProductImage_findById($id);
    }

function ProductImage_delete(int $id)
{
        $image = ProductImage_expect($id);

        db_query("DELETE FROM product_images WHERE id = ?", [$id]);

        Upload_delete($image['path']);

        return true;
    }

function ProductImage_primaryForProduct(int $productId)
{
        return db_fetch(
            "SELECT * FROM product_images WHERE product_id = ? AND status = ? ORDER BY position ASC, id ASC LIMIT 1",
            [$productId, 'visible']
        );
    }

// One query for a whole grid of products, keyed by product id.
function ProductImage_primaryForProducts(array $productIds)
{
        $ids = array_values(array_filter(array_map('intval', $productIds)));
        if (empty($ids)){
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        $params[] = 'visible';

        $rows = db_fetch_all(
            "SELECT * FROM product_images WHERE product_id IN ({$placeholders}) AND status = ?"
            . " ORDER BY position ASC, id ASC",
            $params
        );

        $primary = [];
        foreach ($rows as $row){
            $productId = (int) $row['product_id'];
            if (!isset($primary[$productId])){
                $primary[$productId] = $row;
            }
        }

        return $primary;
    }

function ProductImage_queue(string $status = '', int $limit = 60)
{
        $limit = (int) $limit;
        $where = '';
        $params = [];

        if ($status !== ''){
            $where = " WHERE product_images.status = ?";
            $params[] = $status;
        }

        return db_fetch_all(
            "SELECT product_images.*, products.name AS product_name, products.slug AS product_slug,"
            . " merchants.business_name AS merchant_name"
            . " FROM product_images"
            . " INNER JOIN products ON products.id = product_images.product_id"
            . " LEFT JOIN merchants ON merchants.id = products.merchant_id"
            . $where
            . " ORDER BY product_images.id DESC LIMIT {$limit}",
            $params
        );
    }

function ProductImage_counts()
{
        return [
            'visible' => db_count("SELECT * FROM product_images WHERE status = ?", ['visible']),
            'flagged' => db_count("SELECT * FROM product_images WHERE status = ?", ['flagged']),
        ];
    }

