<?php

// Reviews are an extension: the shop worked without them and still would if this
// file were deleted. It owns both ends of the feature, the customer writing one
// and the back office taking one down, because they are the same subject.

function ReviewModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('reviews.moderate', 'Hide or restore a customer review', 'Moderation', ['moderator']);
    }

function ReviewModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Reviews', '/admin/reviews', 'reviews.moderate', 35);
    }

function ReviewModule_write()
{
        $product = ReviewModule_product();
        if ($product === null){
            return;
        }

        if (!ReviewModule_signedIn($product)){
            return;
        }

        try {
            Review_write(
                (int) $product['id'],
                User_id(),
                new StarRating((int) (get_request_param('rating') ?? 0)),
                new ReviewBody((string) (get_request_param('body') ?? ''), Review_maxLength())
            );

            set_flash('Thanks, your review is on the page', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect(ReviewModule_backTo($product));
    }

function ReviewModule_remove()
{
        $product = ReviewModule_product();
        if ($product === null){
            return;
        }

        if (!ReviewModule_signedIn($product)){
            return;
        }

        try {
            // Scoped to the signed-in author, so a posted review id belonging to
            // somebody else is not something this route can even express.
            Review_removeOwn((int) $product['id'], User_id());
            set_flash('Your review has been removed', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect(ReviewModule_backTo($product));
    }

function ReviewModule_index()
{
        if (!Access_gate('reviews.moderate', '/admin/reviews')){
            return;
        }

        $status = (string) (get_request_param('status') ?? '');

        if (!isset(Review_statuses()[$status])){
            $status = '';
        }

        return [
            'reviews' => Review_queue($status),
            'counts' => Review_counts(),
            'statuses' => Review_statuses(),
            'status' => $status,
            'flash' => take_flash(),
        ];
    }

function ReviewModule_setStatus()
{
        if (!Access_gate('reviews.moderate', '/admin/reviews')){
            return;
        }

        try {
            Review_setStatus(
                (int) (get_request_param('id') ?? 0),
                (string) (get_request_param('status') ?? ''),
                User_id(),
                (string) (get_request_param('note') ?? '')
            );
            set_flash('Review updated', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/reviews');
    }

// The product being reviewed, or null when the request has already been// answered. Reading it by id keeps the form honest about which product it// is talking about even if the name or the address has since changed.
function ReviewModule_product()
{
        $row = Product_findPublicById((int) (get_request_param('product_id') ?? 0));

        if ($row === null){
            throw new Exception("404");
        }

        return $row;
    }

function ReviewModule_signedIn(array $product)
{
        if (User_isLoggedIn()){
            return true;
        }

        set_flash('Sign in to review this product', 'error');
        redirect('/login?next=' . urlencode(ReviewModule_backTo($product)));

        return false;
    }

function ReviewModule_backTo(array $product)
{
        return '/product?slug=' . urlencode($product['slug']) . '#reviews';
    }

