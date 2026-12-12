<?php

// Uploads live outside the document root and are only ever handed out here, so
// withholding a flagged image is a decision this route makes on every request.

// Uploads are a shared concern: merchants and the platform both add product// images, and every one of them is handed back out through this module.
function MediaModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('uploads', 'Uploads', 'Limits applied to every image and document uploaded.', 60);
        $settingFilter->add('uploads', 'uploads.max_product_images', 'Images per product', 'number', '6');
        $settingFilter->add('uploads', 'uploads.max_size', 'Largest upload allowed', 'number', '8388608',
            [], 'In bytes. 8388608 is 8MB. PHP\'s own upload_max_filesize must allow it too.');
    }

function MediaModule_productImage()
{
        $image = ProductImage_findById((int) (get_request_param('id') ?? 0));

        if ($image === null){
            throw new Exception("404");
        }

        $row = Product_findByIdWithMerchant((int) $image['product_id']);

        if ($row === null){
            throw new Exception("404");
        }

        if (!MediaModule_servablePublicly($image, $row) && !MediaModule_maySeeHidden($row)){
            throw new Exception("404");
        }

        Upload_stream($image['path'], $image['mime_type']);
    }

// A flagged image is withheld, and so is a perfectly good image belonging to// a hidden product or a blacklisted merchant.
function MediaModule_servablePublicly(array $image, array $product)
{
        if ($image['status'] != 'visible'){
            return false;
        }

        if ($product['status'] != 'published'){
            return false;
        }

        return $product['merchant_id'] === null || $product['merchant_status'] == 'approved';
    }

function MediaModule_maySeeHidden(array $product)
{
        if (Access_can('images.moderate') || Access_can('products.moderate')){
            return true;
        }

        // Nothing owns a platform product but the platform, so whoever keeps its
        // catalogue is the owner for this purpose.
        if ($product['merchant_id'] === null){
            return Access_can('catalogue.manage');
        }

        if (!User_isLoggedIn()){
            return false;
        }

        $application = Merchant_findByUser(User_id());

        return $application !== null && (int) $application['id'] === (int) $product['merchant_id'];
    }

function MediaModule_kycDocument()
{
        $document = Merchant_findDocument((int) (get_request_param('id') ?? 0));

        if ($document === null){
            throw new Exception("404");
        }

        $application = Merchant_findById((int) $document['merchant_id']);
        if ($application === null){
            throw new Exception("404");
        }

        $isOwner = User_isLoggedIn() && (int) $application['user_id'] === User_id();

        // KYC paperwork is only for the applicant and the reviewers.
        if (!$isOwner && !Access_can('merchants.view')){
            throw new Exception("404");
        }

        Upload_stream($document['path'], $document['mime_type'], $document['original_name'], true);
    }


// Bank statements and payslips: the customer's own, or a reviewer's to read.
function MediaModule_paylaterDocument()
{
        $document = PayLater_findDocument((int) (get_request_param('id') ?? 0));
        $profile = $document === null ? null : PayLater_findById((int) $document['profile_id']);

        if ($profile === null){
            throw new Exception("404");
        }

        $isOwner = User_isLoggedIn() && (int) $profile['user_id'] === User_id();

        if (!$isOwner && !Access_can('paylater.view')){
            throw new Exception("404");
        }

        Upload_stream($document['path'], $document['mime_type'], $document['original_name'], true);
    }
