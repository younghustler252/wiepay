<?php 

// What customers say about a product. One review per customer per product: a
// second one replaces the first, so a page cannot be filled by the same voice
// twice and nobody has to hunt for which of their reviews is the current one.
//
// Whether a reviewer actually bought the product is answered from their paid
// orders every time it is asked, rather than stored beside the review, because a
// stored copy would be a second version of the truth that nothing keeps in step.

function Review_statuses()
{
        return [
            'published' => 'Published',
            'hidden' => 'Hidden by moderation',
        ];
    }

function Review_ratings()
{
        return [5 => 'Excellent', 4 => 'Good', 3 => 'Fair', 2 => 'Poor', 1 => 'Terrible'];
    }

function Review_maxLength()
{
        return 2000;
    }

function Review_findById(int $id)
{
        return db_fetch("SELECT * FROM product_reviews WHERE id = ?", [$id]);
    }

function Review_expect(int $id)
{
        $review = Review_findById($id);

        if ($review === null){
            throw new Exception("That review is not on record");
        }

        return $review;
    }

function Review_findByCustomer(int $productId, int $userId)
{
        if ($userId < 1){
            return null;
        }

        return db_fetch(
            "SELECT * FROM product_reviews WHERE product_id = ? AND user_id = ?",
            [$productId, $userId]
        );
    }

// The reviewer's name comes from the account, and the verified marker from// their orders, so neither can be typed into the form.
function Review_selectFrom()
{
        return "SELECT product_reviews.*, users.name AS author_name,"
            . " (SELECT COUNT(*) FROM order_items"
            . " INNER JOIN orders ON orders.id = order_items.order_id"
            . " WHERE order_items.product_id = product_reviews.product_id"
            . " AND orders.user_id = product_reviews.user_id"
            . " AND orders.status = 'paid') AS purchases"
            . " FROM product_reviews"
            . " LEFT JOIN users ON users.id = product_reviews.user_id";
    }

// A hidden review is never handed to the storefront, but its author still// sees their own, or they would write it again wondering where it went.
function Review_publicForProduct(int $productId, int $viewerId = 0, int $limit = 50)
{
        $limit = (int) $limit;

        return db_fetch_all(
            Review_selectFrom()
            . " WHERE product_reviews.product_id = ?"
            . " AND (product_reviews.status = ? OR product_reviews.user_id = ?)"
            . " ORDER BY product_reviews.id DESC LIMIT {$limit}",
            [$productId, 'published', $viewerId > 0 ? $viewerId : 0]
        );
    }

function Review_summaryForProduct(int $productId)
{
        $row = db_fetch(
            "SELECT COUNT(*) AS reviews, AVG(rating) AS average"
            . " FROM product_reviews WHERE product_id = ? AND status = ?",
            [$productId, 'published']
        );

        return Review_summaryFrom($row);
    }

// One query for a whole grid of products, keyed by product id, the way// ProductImage hands a page of pictures back.
function Review_summaryForProducts(array $productIds)
{
        $ids = array_values(array_filter(array_map('intval', $productIds)));
        if (empty($ids)){
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        $params[] = 'published';

        $rows = db_fetch_all(
            "SELECT product_id, COUNT(*) AS reviews, AVG(rating) AS average"
            . " FROM product_reviews WHERE product_id IN ({$placeholders}) AND status = ?"
            . " GROUP BY product_id",
            $params
        );

        $summaries = [];
        foreach ($rows as $row){
            $summaries[(int) $row['product_id']] = Review_summaryFrom($row);
        }

        return $summaries;
    }

function Review_summaryFrom($row)
{
        $reviews = (int) ($row['reviews'] ?? 0);

        return [
            'reviews' => $reviews,
            // One decimal place, because an average of 4.33 recurring is a
            // number nobody asked for.
            'average' => $reviews > 0 ? round((float) $row['average'], 1) : 0.0,
        ];
    }

// Writing one. The same call covers a first review and a change of mind,// because the schema only allows one per customer per product and asking the// caller to know which it is would only invite them to get it wrong.
function Review_write(int $productId, int $userId, StarRating $rating, ReviewBody $body)
{
        if ($userId < 1){
            throw new Exception("Sign in to review this product");
        }

        $row = Product_findPublicById($productId);

        if ($row === null){
            throw new Exception("That product is not on sale");
        }

        Review_refuseSelfReview($row, $userId);

        $rating = $rating->value();
        $body = $body->value();
        $existing = Review_findByCustomer($productId, $userId);
        $now = date('Y-m-d H:i:s');

        if ($existing === null){
            db_query(
                "INSERT INTO product_reviews (product_id, user_id, rating, body, status, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?)",
                [$productId, $userId, $rating, $body, 'published', $now]
            );

            $id = (int) db_insert_id();
            $action = 'posted';
        } else {
            // Editing does not un-hide a review a moderator took down, for the
            // same reason editing a product does not put it back on the shelf.
            db_query(
                "UPDATE product_reviews SET rating = ?, body = ?, updated_at = ? WHERE id = ?",
                [$rating, $body, $now, (int) $existing['id']]
            );

            $id = (int) $existing['id'];
            $action = 'updated';
        }

        do_action(new ReviewPostedHook($id, $productId, $userId, $rating, $action));

        return Review_findById($id);
    }

// A merchant reviewing their own shelf is not a customer review, and the// platform's own products are the back office's, not any one account's.
function Review_refuseSelfReview(array $product, int $userId)
{
        if ($product['merchant_id'] === null){
            return;
        }

        $own = Merchant_findByUser($userId);

        if ($own !== null && (int) $own['id'] === (int) $product['merchant_id']){
            throw new Exception("You cannot review your own product");
        }
    }

function Review_removeOwn(int $productId, int $userId)
{
        $review = Review_findByCustomer($productId, $userId);

        if ($review === null){
            throw new Exception("You have not reviewed this product");
        }

        db_query("DELETE FROM product_reviews WHERE id = ?", [(int) $review['id']]);

        do_action(new ReviewDeletedHook((int) $review['id'], $productId, $userId));

        return true;
    }

function Review_setStatus(int $id, string $status, int $adminId, string $note = '')
{
        if (!isset(Review_statuses()[$status])){
            throw new Exception("{$status} is not a review status");
        }

        $review = Review_expect($id);

        db_query("UPDATE product_reviews SET status = ? WHERE id = ?", [$status, $id]);

        Moderation_log($adminId, 'review', $id, $status == 'published' ? 'published' : 'hidden', $note);

        do_action(new ReviewModeratedHook($id, (int) $review['product_id'], $status, $adminId));

        return Review_findById($id);
    }

// The back office sees everything, hidden included, newest first.
function Review_queue(string $status = '', int $limit = 60)
{
        $limit = (int) $limit;
        $conditions = [];
        $params = [];

        if ($status !== ''){
            $conditions[] = "product_reviews.status = ?";
            $params[] = $status;
        }

        $where = empty($conditions) ? '' : " WHERE " . implode(" AND ", $conditions);

        return db_fetch_all(
            "SELECT product_reviews.*, users.name AS author_name, COALESCE(users.email, users.phone) AS author_email,"
            . " products.name AS product_name, products.slug AS product_slug"
            . " FROM product_reviews"
            . " LEFT JOIN users ON users.id = product_reviews.user_id"
            . " INNER JOIN products ON products.id = product_reviews.product_id"
            . $where
            . " ORDER BY product_reviews.id DESC LIMIT {$limit}",
            $params
        );
    }

function Review_counts()
{
        return [
            'published' => db_count("SELECT * FROM product_reviews WHERE status = ?", ['published']),
            'hidden' => db_count("SELECT * FROM product_reviews WHERE status = ?", ['hidden']),
        ];
    }

