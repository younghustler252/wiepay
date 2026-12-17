<?php

function PayLaterModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup(
            'paylater',
            'Pay later eligibility',
            'Pay later is for salary earners. The band a verified monthly salary falls in sets the limit.'
            . ' Set any figure in a band to 0 to switch that band off.',
            46
        );

        $defaults = load_config('paylater');
        $fields = [
            'minimum' => 'salary from (₦ a month)',
            'percent' => 'most paid each month (% of salary)',
            'months' => 'longest plan (payments)',
            'ceiling' => 'most owed at once (₦)',
        ];

        foreach ([1, 2, 3, 4] as $number){
            foreach ($fields as $field => $label){
                $key = "band{$number}_{$field}";
                $settingFilter->add('paylater', "paylater.{$key}", "Band {$number}: {$label}", 'number', (string) ($defaults[$key] ?? 0));
            }
        }

        $settingFilter->add('paylater', 'paylater.starter_percent', 'Limit before a first plan is repaid (%)', 'number', '50');
        $settingFilter->add('paylater', 'paylater.valid_months', 'Months a salary stays verified', 'number', '6');
    }

function PayLaterModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('paylater.view', 'View pay later applications and salary documents', 'Payments', ['compliance']);
        $permissionFilter->add('paylater.decide', 'Approve or reject a pay later application', 'Payments', ['compliance']);
    }

function PayLaterModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Pay later applications', '/admin/paylater', 'paylater.view', 29);
    }

function PayLaterModule_applyForm()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/bnpl/apply');
            return;
        }

        if (!User_isVerified($account)){
            set_flash('Verify your phone number first', 'error');
            redirect('/verify');
            return;
        }

        if (!PayLater_canApply(PayLater_findByUser((int) $account['id']))){
            redirect('/bnpl');
            return;
        }

        return [
            'documentTypes' => PayLater_documentTypes(),
            'flash' => take_flash(),
        ];
    }

function PayLaterModule_apply()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/bnpl/apply');
            return;
        }

        try {
            PayLater_apply(
                (int) $account['id'],
                new EmployerName((string) (get_request_param('employer') ?? '')),
                new PayDay((string) (get_request_param('pay_day') ?? '')),
                new MonthlySalary((string) (get_request_param('salary') ?? '')),
                $_FILES
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/bnpl/apply');
            return;
        }

        set_flash('Application sent. We will text you when it has been reviewed.', 'success');
        redirect('/bnpl');
    }

function PayLaterModule_admin()
{
        if (!Access_gate('paylater.view', '/admin/paylater')){
            return;
        }

        $statuses = PayLater_statuses();
        $status = (string) (get_request_param('status') ?? '');

        if (!isset($statuses[$status])){
            $status = '';
        }

        return [
            'applications' => PayLater_all($status),
            'statuses' => $statuses,
            'status' => $status,
            'flash' => take_flash(),
        ];
    }

function PayLaterModule_adminView()
{
        if (!Access_gate('paylater.view', '/admin/paylater')){
            return;
        }

        $application = PayLater_findById((int) (get_request_param('id') ?? 0));

        if ($application === null){
            throw new Exception("404");
        }

        return [
            'application' => $application,
            'documents' => PayLater_documents((int) $application['id']),
            'documentTypes' => PayLater_documentTypes(),
            'statuses' => PayLater_statuses(),
            'canDecide' => Access_can('paylater.decide'),
            'flash' => take_flash(),
        ];
    }

function PayLaterModule_decide(bool $approve)
{
        if (!Access_gate('paylater.decide', '/admin/paylater')){
            return;
        }

        $id = (int) (get_request_param('id') ?? 0);

        try {
            if ($approve){
                PayLater_approve($id, User_id(), new MonthlySalary((string) (get_request_param('salary') ?? '')), (string) (get_request_param('note') ?? ''));
            } else {
                PayLater_reject($id, User_id(), new RejectReason((string) (get_request_param('reason') ?? '')));
            }
            set_flash($approve ? 'Approved' : 'Rejected', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/paylater/view?id=' . $id);
    }

// The agreement the customer accepts before Pay later switches on. Everything it
// states about limits comes from PayLater_standing(), so it cannot promise more than
// checkout will allow.
function PayLaterModule_agreement()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/bnpl/agreement');
            return null;
        }

        $standing = PayLater_standing((int) $account['id']);

        if ($standing['state'] != 'agreement'){
            redirect('/bnpl');
            return null;
        }

        return [
            'standing' => $standing,
            'version' => PayLater_agreementVersion(),
            'validMonths' => PayLater_settings()['valid_months'],
            'flash' => take_flash(),
        ];
    }

function PayLaterModule_accept()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/bnpl/agreement');
            return;
        }

        if (get_request_param('agree') !== '1'){
            set_flash('Tick the box to accept the agreement', 'error');
            redirect('/bnpl/agreement');
            return;
        }

        try {
            PayLater_accept((int) $account['id']);
            set_flash('Pay later is now active on your account', 'success');
            redirect('/bnpl');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/bnpl');
        }
    }
