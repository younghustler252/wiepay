<?php

// Delete this file and every flow above still works. It only listens.

function NotificationModule_UserRegisteredHook(UserRegisteredHook $userRegisteredHook)
{
        error_log("Welcome {$userRegisteredHook->name} <{$userRegisteredHook->email}> (user {$userRegisteredHook->id})");
    }

function NotificationModule_WalletToppedUpHook(WalletToppedUpHook $walletToppedUpHook)
{
        error_log(
            "Wallet for user {$walletToppedUpHook->userId} credited with {$walletToppedUpHook->amount}"
            . " on {$walletToppedUpHook->reference}, balance {$walletToppedUpHook->balance}"
        );
    }

function NotificationModule_WalletCodeIssuedHook(WalletCodeIssuedHook $walletCodeIssuedHook)
{
        error_log("Wallet for user {$walletCodeIssuedHook->userId} answers to {$walletCodeIssuedHook->code}");
    }

function NotificationModule_WalletRedeemedHook(WalletRedeemedHook $walletRedeemedHook)
{
        error_log(
            "Wallet for user {$walletRedeemedHook->userId} redeemed {$walletRedeemedHook->amount}"
            . " on {$walletRedeemedHook->reference} to {$walletRedeemedHook->bankName}"
            . " {$walletRedeemedHook->accountNumber}, balance {$walletRedeemedHook->balance}"
        );
    }

// The code itself is deliberately left out. A log everyone can read is not// the place for something that opens an account.
function NotificationModule_VerificationCodeIssuedHook(VerificationCodeIssuedHook $verificationCodeIssuedHook)
{
        error_log(
            "A code for {$verificationCodeIssuedHook->purpose} was issued to user"
            . " {$verificationCodeIssuedHook->userId}, good until {$verificationCodeIssuedHook->expiresAt}"
        );
    }

function NotificationModule_AccountVerifiedHook(AccountVerifiedHook $accountVerifiedHook)
{
        error_log("User {$accountVerifiedHook->userId} verified <{$accountVerifiedHook->email}>");
    }

function NotificationModule_StoreSaleCompletedHook(StoreSaleCompletedHook $storeSaleCompletedHook)
{
        error_log(
            "Counter sale {$storeSaleCompletedHook->reference} at merchant {$storeSaleCompletedHook->merchantId}:"
            . " {$storeSaleCompletedHook->total} taken from the wallet of user {$storeSaleCompletedHook->userId}"
        );
    }

function NotificationModule_OrderPlacedHook(OrderPlacedHook $orderPlacedHook)
{
        error_log(
            "Order {$orderPlacedHook->id} placed by {$orderPlacedHook->email}"
            . " for {$orderPlacedHook->total} via {$orderPlacedHook->paymentMethod}"
        );
    }

function NotificationModule_OrderPaidHook(OrderPaidHook $orderPaidHook)
{
        error_log("Order {$orderPaidHook->id} paid on {$orderPaidHook->reference}, receipt to {$orderPaidHook->email}");
    }

function NotificationModule_OrderAssignedHook(OrderAssignedHook $orderAssignedHook)
{
        error_log(
            "Order {$orderAssignedHook->orderId} ({$orderAssignedHook->reference}) assigned"
            . " agent=" . ($orderAssignedHook->agentId === null ? 'none' : $orderAssignedHook->agentId)
            . " dispatcher=" . ($orderAssignedHook->dispatcherId === null ? 'none' : $orderAssignedHook->dispatcherId)
            . " by {$orderAssignedHook->assignedBy}"
        );
    }

function NotificationModule_OrderFulfillmentUpdatedHook(OrderFulfillmentUpdatedHook $orderFulfillmentUpdatedHook)
{
        error_log(
            "Order {$orderFulfillmentUpdatedHook->orderId} ({$orderFulfillmentUpdatedHook->reference})"
            . " fulfilment {$orderFulfillmentUpdatedHook->fromStatus} → {$orderFulfillmentUpdatedHook->toStatus}"
            . " by {$orderFulfillmentUpdatedHook->updatedBy}"
        );
    }

function NotificationModule_MerchantAppliedHook(MerchantAppliedHook $merchantAppliedHook)
{
        error_log(
            "KYC application {$merchantAppliedHook->id} from {$merchantAppliedHook->businessName}"
            . " <{$merchantAppliedHook->email}> is waiting for review"
        );
    }

function NotificationModule_MerchantApprovedHook(MerchantApprovedHook $merchantApprovedHook)
{
        error_log(
            "Merchant {$merchantApprovedHook->id} ({$merchantApprovedHook->businessName})"
            . " approved by admin {$merchantApprovedHook->adminId} and may now list products"
        );
    }

function NotificationModule_MerchantRejectedHook(MerchantRejectedHook $merchantRejectedHook)
{
        error_log(
            "Merchant {$merchantRejectedHook->id} ({$merchantRejectedHook->businessName})"
            . " rejected by admin {$merchantRejectedHook->adminId}: {$merchantRejectedHook->reason}"
        );
    }

function NotificationModule_MerchantBlacklistedHook(MerchantBlacklistedHook $merchantBlacklistedHook)
{
        error_log(
            "Merchant {$merchantBlacklistedHook->id} ({$merchantBlacklistedHook->businessName}) blacklisted by"
            . " admin {$merchantBlacklistedHook->adminId}: {$merchantBlacklistedHook->reason}."
            . " {$merchantBlacklistedHook->hiddenProducts} product(s) pulled from the storefront"
        );
    }

function NotificationModule_MerchantReinstatedHook(MerchantReinstatedHook $merchantReinstatedHook)
{
        error_log(
            "Merchant {$merchantReinstatedHook->id} ({$merchantReinstatedHook->businessName})"
            . " reinstated by admin {$merchantReinstatedHook->adminId}"
        );
    }

function NotificationModule_CategorySavedHook(CategorySavedHook $categorySavedHook)
{
        error_log(
            "Category {$categorySavedHook->id} ({$categorySavedHook->name}) {$categorySavedHook->action}"
            . " by admin {$categorySavedHook->adminId}, "
            . ($categorySavedHook->hasImage ? "carrying a picture" : "with no picture")
        );
    }

function NotificationModule_CategoryDeletedHook(CategoryDeletedHook $categoryDeletedHook)
{
        error_log(
            "Category {$categoryDeletedHook->id} ({$categoryDeletedHook->name})"
            . " deleted by admin {$categoryDeletedHook->adminId}"
        );
    }

function NotificationModule_ProductCreatedHook(ProductCreatedHook $productCreatedHook)
{
        error_log(
            "Product {$productCreatedHook->id} '{$productCreatedHook->name}' listed by"
            . " merchant {$productCreatedHook->merchantId} at {$productCreatedHook->price}"
        );
    }

function NotificationModule_ProductUpdatedHook(ProductUpdatedHook $productUpdatedHook)
{
        error_log(
            "Product {$productUpdatedHook->id} '{$productUpdatedHook->name}' edited by"
            . " merchant {$productUpdatedHook->merchantId}: "
            . (empty($productUpdatedHook->changed) ? 'nothing changed' : implode(', ', $productUpdatedHook->changed))
        );
    }

function NotificationModule_ReviewPostedHook(ReviewPostedHook $reviewPostedHook)
{
        error_log(
            "User {$reviewPostedHook->userId} {$reviewPostedHook->action} review {$reviewPostedHook->id}"
            . " on product {$reviewPostedHook->productId} at {$reviewPostedHook->rating} stars"
        );
    }

function NotificationModule_ReviewDeletedHook(ReviewDeletedHook $reviewDeletedHook)
{
        error_log(
            "User {$reviewDeletedHook->userId} removed review {$reviewDeletedHook->id}"
            . " from product {$reviewDeletedHook->productId}"
        );
    }

function NotificationModule_ReviewModeratedHook(ReviewModeratedHook $reviewModeratedHook)
{
        error_log(
            "Review {$reviewModeratedHook->id} on product {$reviewModeratedHook->productId}"
            . " set to {$reviewModeratedHook->status} by admin {$reviewModeratedHook->adminId}"
        );
    }

function NotificationModule_ProductImageFlaggedHook(ProductImageFlaggedHook $productImageFlaggedHook)
{
        error_log(
            "Image {$productImageFlaggedHook->id} on product {$productImageFlaggedHook->productId}"
            . " flagged by admin {$productImageFlaggedHook->adminId}: {$productImageFlaggedHook->reason}"
        );
    }

function NotificationModule_BnplPlanStartedHook(BnplPlanStartedHook $bnplPlanStartedHook)
{
        error_log(
            "Instalment plan {$bnplPlanStartedHook->reference} opened on order {$bnplPlanStartedHook->orderId}"
            . " for user {$bnplPlanStartedHook->userId}: {$bnplPlanStartedHook->total}"
            . " over {$bnplPlanStartedHook->intervals} payments"
        );
    }

function NotificationModule_BnplInstallmentPaidHook(BnplInstallmentPaidHook $bnplInstallmentPaidHook)
{
        error_log(
            "Instalment {$bnplInstallmentPaidHook->position} of plan {$bnplInstallmentPaidHook->planId}"
            . " collected by {$bnplInstallmentPaidHook->channel}: {$bnplInstallmentPaidHook->amount}"
            . " on {$bnplInstallmentPaidHook->reference}"
        );
    }

function NotificationModule_BnplInstallmentFailedHook(BnplInstallmentFailedHook $bnplInstallmentFailedHook)
{
        error_log(
            "Instalment {$bnplInstallmentFailedHook->position} of plan {$bnplInstallmentFailedHook->planId}"
            . " could not be collected on attempt {$bnplInstallmentFailedHook->attempts}:"
            . " {$bnplInstallmentFailedHook->reason}"
        );
    }

function NotificationModule_BnplPlanSettledHook(BnplPlanSettledHook $bnplPlanSettledHook)
{
        error_log(
            "Instalment plan {$bnplPlanSettledHook->reference} is settled in full"
            . " ({$bnplPlanSettledHook->total}) for user {$bnplPlanSettledHook->userId}"
        );
    }

function NotificationModule_BnplPlanDefaultedHook(BnplPlanDefaultedHook $bnplPlanDefaultedHook)
{
        error_log(
            "Instalment plan {$bnplPlanDefaultedHook->reference} defaulted with"
            . " {$bnplPlanDefaultedHook->outstanding} outstanding: {$bnplPlanDefaultedHook->reason}"
        );
    }

function NotificationModule_CronJobRanHook(CronJobRanHook $cronJobRanHook)
{
        error_log(
            "Cron {$cronJobRanHook->job} finished {$cronJobRanHook->status} in {$cronJobRanHook->seconds}s,"
            . " {$cronJobRanHook->processed} handled: {$cronJobRanHook->message}"
        );
    }

