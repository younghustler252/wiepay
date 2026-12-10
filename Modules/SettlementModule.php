<?php

// Holds money for merchants after delivery (or after a counter sale), then pays
// it into their wallet once the configurable hold has passed.

function SettlementModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup(
            'settlement',
            'Merchant settlements',
            'After goods are handed over, the merchant\'s share waits until delivery plus a hold,'
            . ' then is paid into their wallet. A counter sale counts as delivered at payment.',
            48
        );
        $settingFilter->add(
            'settlement',
            'settlement.hold_days',
            'Hold after delivery (days)',
            'number',
            '1',
            [],
            'One day is 24 hours. Zero pays the merchant as soon as the release job runs after delivery.'
        );
        $settingFilter->add(
            'settlement',
            'settlement.commission_percent',
            'Commission on each sale (%)',
            'number',
            '0',
            [],
            'Kept by the platform from the seller\'s share, 0 to 100. Applies to settlements scheduled after the change.'
        );
    }

function SettlementModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('settlement.view', 'View merchant settlements', 'Payments', ['compliance', 'moderator']);
        $permissionFilter->add('settlement.release', 'Release due settlements now', 'Payments', ['compliance']);
    }

function SettlementModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Settlements', '/admin/settlements', 'settlement.view', 35);
    }

function SettlementModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        if (!User_isLoggedIn()){
            return;
        }

        $application = Merchant_findByUser(User_id());

        if ($application === null || $application['status'] != 'approved'){
            return;
        }

        $navigationFilter->addLink('Earnings', '/merchant/settlements', 45, 'GET', ['group' => 'primary']);
        $navigationFilter->addLink('Settlements', '/merchant/settlements', 32);
    }

function SettlementModule_CronFilter(CronFilter $cronFilter)
{
        $cronFilter->addJob(
            'settlement.release',
            'Release due merchant settlements',
            'SettlementModule_releaseDue',
            60,
            'Credits each merchant wallet whose settlement hold (delivery plus hold_days) has ended.'
        );
    }

// Counter sales are already in the customer's hands, so payment schedules the// settlement. Online orders wait for markDelivered.
function SettlementModule_OrderPaidHook(OrderPaidHook $orderPaidHook)
{
        $row = Order_findById($orderPaidHook->id);

        if ($row === null || ($row['channel'] ?? '') != 'store'){
            return;
        }

        try {
            Settlement_scheduleFromPaidOrder($row);
        } catch (Exception $e) {
            error_log("Store settlement for order {$orderPaidHook->id} failed: " . $e->getMessage());
        }
    }

function SettlementModule_releaseDue()
{
        return Settlement_releaseDue();
    }

function SettlementModule_index()
{
        $context = SettlementModule_merchantContext('/merchant/settlements');
        if ($context === null){
            return;
        }

        $merchant = $context['merchant'];
        return [
            'application' => $merchant,
            'settlements' => Settlement_forMerchant((int) $merchant['id']),
            'awaiting' => Settlement_awaitingDelivery((int) $merchant['id']),
            'settings' => Settlement_settings(),
            'statuses' => Settlement_statuses(),
            'flash' => take_flash(),
        ];
    }

function SettlementModule_deliver()
{
        $context = SettlementModule_merchantContext('/merchant/settlements');
        if ($context === null){
            return;
        }

        $merchant = $context['merchant'];
        try {
            $row = Settlement_markDelivered(
                (int) (get_request_param('order_id') ?? 0),
                (int) $merchant['id']
            );
            set_flash(
                'Delivery recorded. Settlement of ' . format_money((float) $row['amount'])
                . ' is due on ' . $row['due_at'] . '.',
                'success'
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/merchant/settlements');
    }

function SettlementModule_admin()
{
        if (!Access_gate('settlement.view', '/admin/settlements')){
            return;
        }

        $statuses = Settlement_statuses();
        $status = (string) (get_request_param('status') ?? '');

        if ($status !== '' && !isset($statuses[$status])){
            $status = '';
        }

        return [
            'settlements' => Settlement_all($status),
            'statuses' => $statuses,
            'status' => $status,
            'settings' => Settlement_settings(),
            'canRelease' => Access_can('settlement.release'),
            'flash' => take_flash(),
        ];
    }

function SettlementModule_releaseNow()
{
        if (!Access_gate('settlement.release', '/admin/settlements')){
            return;
        }

        try {
            $processed = Settlement_releaseDue();
            set_flash(
                $processed == 0
                    ? 'No settlements were due'
                    : $processed . ' settlement(s) released into merchant wallets',
                $processed == 0 ? 'info' : 'success'
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/settlements');
    }

function SettlementModule_merchantContext(string $next)
{
        if (!User_isLoggedIn()){
            set_flash('Sign in to continue', 'error');
            redirect('/seller/login?next=' . urlencode($next));
            return null;
        }

        $application = Merchant_findByUser(User_id());

        if ($application === null){
            redirect('/sell');
            return null;
        }

        if ($application['status'] != 'approved'){
            redirect('/merchant');
            return null;
        }

        return ['merchant' => $application];
    }

