<?php

function Merchant_statuses()
{
        return [
            'pending' => 'Awaiting review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'blacklisted' => 'Blacklisted',
        ];
    }

function Merchant_sellerTypes()
{
        return [
            'individual' => 'Individual',
            'business' => 'Registered business',
        ];
    }

// What has to be attached. A business also proves it is registered.
function Merchant_requiredDocuments(string $sellerType)
{
        $required = [Merchant_requiredDocumentType()];

        if ($sellerType == 'business'){
            $required[] = 'registration';
        }

        return $required;
    }

function Merchant_documentTypes()
{
        $config = load_config('kyc');
        return $config['document_types'] ?? ['id_card' => 'Government issued ID'];
    }

function Merchant_requiredDocumentType()
{
        $config = load_config('kyc');
        return $config['required_document'] ?? 'id_card';
    }

function Merchant_findById(int $id)
{
        return db_fetch(
            "SELECT merchants.*, users.name AS owner_name, COALESCE(users.email, users.phone) AS owner_email"
            . " FROM merchants INNER JOIN users ON users.id = merchants.user_id"
            . " WHERE merchants.id = ?",
            [$id]
        );
    }

function Merchant_findByUser(int $userId)
{
        return db_fetch("SELECT * FROM merchants WHERE user_id = ?", [$userId]);
    }

function Merchant_all(string $status = '', int $limit = 100)
{
        $limit = (int) $limit;
        $where = '';
        $params = [];

        if ($status !== ''){
            $where = " WHERE merchants.status = ?";
            $params[] = $status;
        }

        return db_fetch_all(
            "SELECT merchants.*, users.name AS owner_name, COALESCE(users.email, users.phone) AS owner_email,"
            . " (SELECT COUNT(*) FROM products WHERE products.merchant_id = merchants.id) AS product_count"
            . " FROM merchants INNER JOIN users ON users.id = merchants.user_id"
            . $where
            . " ORDER BY merchants.id DESC LIMIT {$limit}",
            $params
        );
    }

function Merchant_counts()
{
        $counts = [];
        foreach (array_keys(Merchant_statuses()) as $status){
            $counts[$status] = db_count("SELECT * FROM merchants WHERE status = ?", [$status]);
        }

        return $counts;
    }

function Merchant_documents(int $merchantId)
{
        return db_fetch_all(
            "SELECT * FROM merchant_documents WHERE merchant_id = ? ORDER BY id ASC",
            [$merchantId]
        );
    }

function Merchant_findDocument(int $id)
{
        return db_fetch("SELECT * FROM merchant_documents WHERE id = ?", [$id]);
    }

// A KYC application always lands as pending. Nothing here can approve itself.
function Merchant_apply(int $userId,
        string $sellerType,
        BusinessName $businessName,
        BusinessAddress $businessAddress,
        Phone $businessPhone,
        array $files,
        BankCode $bankCode,
        BankAccountNumber $accountNumber,
        BankAccountName $accountName,
        string $registrationNumber = '')
{
        $account = User_findById($userId);

        if ($account === null){
            throw new Exception("Sign in before applying to sell");
        }

        if (!User_isSeller($account)){
            throw new Exception("Create a seller account before applying to sell");
        }

        if (!isset(Merchant_sellerTypes()[$sellerType])){
            throw new Exception("Say whether you sell as an individual or a registered business");
        }

        if (Merchant_findByUser($userId) !== null){
            throw new Exception("You have already applied to sell with this account");
        }

        // KYC starts with the address we already have. Reviewing documents from
        // an address nobody has answered is reviewing nothing.
        User_guardVerified($userId, 'apply to sell');

        // Only a business has a CAC number, so an individual's is not kept.
        $registrationNumber = $sellerType == 'business' ? trim($registrationNumber) : '';

        if ($sellerType == 'business' && $registrationNumber === ''){
            throw new Exception("Enter your CAC registration number");
        }

        $types = Merchant_documentTypes();
        foreach (Merchant_requiredDocuments($sellerType) as $required){
            if (!isset($files[$required]) || (int) ($files[$required]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK){
                throw new Exception("Attach your " . strtolower($types[$required] ?? $required));
            }
        }

        // Where earnings are paid out. Saved first: if the bank refuses it,
        // there is no half application to clean up.
        Wallet_savePayoutAccount($userId, $bankCode, $accountNumber, $accountName);

        $uploadConfig = load_config('uploads');
        $allowed = $uploadConfig['document_mimes'] ?? ['image/jpeg', 'image/png', 'application/pdf'];

        // Files are written first so a rejected upload never leaves a half application.
        $stored = [];
        try {
            foreach (Merchant_documentTypes() as $type => $label){
                if (!isset($files[$type]) || (int) ($files[$type]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE){
                    continue;
                }

                $stored[$type] = Upload_store($files[$type], 'kyc', $allowed, false);
            }
        } catch (Exception $e) {
            Merchant_discard($stored);
            throw $e;
        }

        $opened = db_begin_transaction();
        try {
            db_query(
                "INSERT INTO merchants (user_id, seller_type, business_name, registration_number, business_address, business_phone, status, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $userId,
                    $sellerType,
                    $businessName->value(),
                    $registrationNumber,
                    $businessAddress->value(),
                    $businessPhone->value(),
                    'pending',
                    date('Y-m-d H:i:s'),
                ]
            );

            $id = (int) db_insert_id();

            foreach ($stored as $type => $file){
                db_query(
                    "INSERT INTO merchant_documents (merchant_id, type, path, original_name, mime_type, size, created_at)"
                    . " VALUES (?, ?, ?, ?, ?, ?, ?)",
                    [$id, $type, $file['path'], $file['original_name'], $file['mime_type'], $file['size'], date('Y-m-d H:i:s')]
                );
            }

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            Merchant_discard($stored);
            throw $e;
        }

        Moderation_log($userId, 'merchant', $id, 'applied', $businessName->value());

        do_action(new MerchantAppliedHook($id, $userId, $businessName->value(), (string) $account['email']));

        return $id;
    }

function Merchant_discard(array $stored)
{
        foreach ($stored as $file){
            Upload_delete($file['path']);
        }
    }

function Merchant_approve(int $id, int $adminId, string $note = '')
{
        $merchant = Merchant_expect($id);

        if ($merchant['status'] == 'approved'){
            return $merchant;
        }

        Merchant_setStatus($id, 'approved', $adminId, $note);

        // Approval is what grants the ability to list products.
        $role = db_fetch("SELECT roles.slug FROM users LEFT JOIN roles ON roles.id = users.role_id WHERE users.id = ?", [(int) $merchant['user_id']]);
        $currentRole = $role === null ? null : $role['slug'];
        if ($currentRole === null || $currentRole == 'customer'){
            Access_assignRoleBySlug((int) $merchant['user_id'], 'merchant');
        }

        Moderation_log($adminId, 'merchant', $id, 'approved', $note);

        do_action(new MerchantApprovedHook($id, (int) $merchant['user_id'], $merchant['business_name'], $adminId));

        return Merchant_findById($id);
    }

function Merchant_reject(int $id, int $adminId, RejectReason $reason)
{
        $merchant = Merchant_expect($id);

        Merchant_setStatus($id, 'rejected', $adminId, $reason->value());

        Moderation_log($adminId, 'merchant', $id, 'rejected', $reason->value());

        do_action(new MerchantRejectedHook($id, (int) $merchant['user_id'], $merchant['business_name'], $adminId, $reason->value()));

        return Merchant_findById($id);
    }

// Blacklisting leaves every row in place. Visibility is decided when the// storefront reads products, so nothing has to be deleted or restored.
function Merchant_blacklist(int $id, int $adminId, BlacklistReason $reason)
{
        $merchant = Merchant_expect($id);

        Merchant_setStatus($id, 'blacklisted', $adminId, $reason->value());

        $hidden = db_count("SELECT * FROM products WHERE merchant_id = ?", [$id]);

        Moderation_log($adminId, 'merchant', $id, 'blacklisted', $reason->value());

        do_action(new MerchantBlacklistedHook(
            $id,
            (int) $merchant['user_id'],
            $merchant['business_name'],
            $adminId,
            $reason->value(),
            $hidden
        ));

        return Merchant_findById($id);
    }

function Merchant_reinstate(int $id, int $adminId, string $note = '')
{
        $merchant = Merchant_expect($id);

        if ($merchant['status'] != 'blacklisted'){
            throw new Exception("Only a blacklisted merchant can be reinstated");
        }

        Merchant_setStatus($id, 'approved', $adminId, $note);

        Moderation_log($adminId, 'merchant', $id, 'reinstated', $note);

        do_action(new MerchantReinstatedHook($id, (int) $merchant['user_id'], $merchant['business_name'], $adminId));

        return Merchant_findById($id);
    }

function Merchant_setStatus(int $id, string $status, int $adminId, string $note)
{
        if (!isset(Merchant_statuses()[$status])){
            throw new Exception("{$status} is not a merchant status");
        }

        db_query(
            "UPDATE merchants SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?",
            [$status, substr(trim($note), 0, 255), $adminId > 0 ? $adminId : null, date('Y-m-d H:i:s'), $id]
        );
    }

function Merchant_expect(int $id)
{
        $merchant = Merchant_findById($id);

        if ($merchant === null){
            throw new Exception("That merchant application is not on record");
        }

        return $merchant;
    }

function Merchant_canSell(int $userId)
{
        $merchant = Merchant_findByUser($userId);

        return $merchant !== null && $merchant['status'] == 'approved';
    }

// The single gate every merchant write goes through.
function Merchant_requireSellable(int $userId)
{
        $merchant = Merchant_findByUser($userId);

        if ($merchant === null){
            throw new Exception("Apply to sell before listing products");
        }

        if ($merchant['status'] == 'pending'){
            throw new Exception("Your KYC application is still being reviewed");
        }

        if ($merchant['status'] == 'rejected'){
            throw new Exception("Your KYC application was not approved, so you cannot list products");
        }

        if ($merchant['status'] == 'blacklisted'){
            throw new Exception("This merchant account is blacklisted and cannot list products");
        }

        return $merchant;
    }

// Merchant columns and the shopper's "sold by" filter live here. On the// public catalogue the KYC gate is written too — Product only marks published.
function Merchant_ProductCatalogueFilter(ProductCatalogueFilter $filter)
{
        Merchant_attachMerchant($filter);
        if ($filter->public){
            $filter->addWhere('(products.merchant_id IS NULL OR merchants.status = ?)', ['approved']);
        }
        if ($filter->merchant !== ''){
            $filter->addWhere('merchants.business_name LIKE ?', ['%' . $filter->merchant . '%']);
        }
    }

function Merchant_ProductLookupFilter(ProductLookupFilter $filter)
{
        Merchant_attachMerchant($filter);
    }

function Merchant_ProductAdminFilter(ProductAdminFilter $filter)
{
        Merchant_attachMerchant($filter);
        if ($filter->merchant !== ''){
            $filter->addWhere('merchants.business_name LIKE ?', ['%' . $filter->merchant . '%']);
        }
    }

function Merchant_attachMerchant($filter)
{
        $filter->addSelect('merchants.business_name AS merchant_name')
            ->addSelect('merchants.status AS merchant_status')
            ->addLeftJoin('merchants', 'merchants', 'merchants.id = products.merchant_id');
    }

