<?php

function BnplModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup(
            'bnpl',
            'Buy now pay later',
            'Splits an order total into instalments. The first is taken at the checkout and the rest are'
            . ' collected by the scheduled job on the dates they fall due.',
            45
        );
        $settingFilter->add('bnpl', 'bnpl.enabled', 'Offer instalments', 'checkbox', '1',
            [], 'Off, the option disappears from the checkout. Plans already running are still collected.');
        $settingFilter->add('bnpl', 'bnpl.intervals', 'Number of intervals', 'number', '6',
            [], 'The most payments an order may be split into. Nothing above this is offered, whatever the choices say.');
        $settingFilter->add('bnpl', 'bnpl.interval_choices', 'Choices offered', 'text', '2,3,4,6',
            [], 'What the customer picks from at the checkout, comma separated. Anything over the limit above is dropped.');
        $settingFilter->add('bnpl', 'bnpl.interval_days', 'Days between payments', 'number', '30',
            [], 'How far apart the expected payment dates fall.');
        $settingFilter->add('bnpl', 'bnpl.minimum_total', 'Smallest order', 'number', '10000',
            [], 'Orders below this are not offered instalments.');
        $settingFilter->add('bnpl', 'bnpl.max_attempts', 'Attempts before default', 'number', '3',
            [], 'How many times a payment is tried before the plan is marked defaulted.');
    }

function BnplModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('bnpl.view', 'View instalment plans', 'Payments', ['compliance', 'moderator']);
        $permissionFilter->add('bnpl.collect', 'Collect due instalments now', 'Payments', ['compliance']);
    }

function BnplModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Instalments', '/admin/bnpl', 'bnpl.view', 30);
    }

// Instalments need an account to bill, and only make sense above a figure the// back office sets, so the option is worked out for this visitor and this// total rather than offered to everyone. Each way of splitting it is priced// here, so the customer chooses between amounts rather than between numbers.
function BnplModule_PaymentMethodFilter(PaymentMethodFilter $paymentMethodFilter)
{
        if (!User_isLoggedIn()){
            return;
        }

        $previews = Bnpl_previews($paymentMethodFilter->total);

        if (empty($previews)){
            return;
        }

        $settings = Bnpl_settings();

        $paymentMethodFilter->addMethod(
            'bnpl',
            'Pay in instalments',
            'Split this order over ' . Bnpl_choicesSentence() . ' payments, '
            . $settings['interval_days'] . ' days apart. The first is taken today.'
        );

        $options = [];
        foreach ($previews as $intervals => $preview){
            $options[(string) $intervals] = $preview['count'] . ' payments'
                . " \u{00b7} " . format_money($preview['first']) . ' today, then '
                . ($preview['count'] - 1) . ' of ' . format_money($preview['later']);
        }

        $paymentMethodFilter->addField(
            'bnpl',
            'bnpl_intervals',
            'How many payments?',
            'select',
            $options,
            (string) Bnpl_defaultChoice()
        );
    }

// An order paid in instalments carries its plan on its own page, which the// order page itself never has to know about.
function BnplModule_OrderPanelFilter(OrderPanelFilter $orderPanelFilter)
{
        $plan = Bnpl_planForOrder((int) $orderPanelFilter->order['id']);

        if ($plan === null){
            return;
        }

        $orderPanelFilter->addPanel('bnpl', 'Instalment plan', 'bnpl_plan', [
            'plan' => $plan,
            'installments' => Bnpl_installments((int) $plan['id']),
            'outstanding' => Bnpl_outstanding((int) $plan['id']),
            'statuses' => Bnpl_statuses(),
        ], 20);
    }

function BnplModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        // Pay later is not a permanent primary destination any more: a customer reaches
        // it from the account/credit area, the contextual invitation, or an eligible checkout.
        if (!User_isLoggedIn()){
            return;
        }

        $navigationFilter->addLink('Pay later', '/bnpl', 75, 'GET', ['group' => 'account']);
    }

// The scheduled side of the feature. Core does the collecting; this only says// how often it should happen.
function BnplModule_CronFilter(CronFilter $cronFilter)
{
        $cronFilter->addJob(
            'bnpl.installments',
            'Collect due instalments',
            'BnplModule_collectDue',
            60,
            'Charges every instalment whose expected payment date has arrived, from the wallet where it'
            . ' can cover the amount and from the saved card where it cannot.'
        );
    }

function BnplModule_collectDue()
{
        return Bnpl_collectDue();
    }

// ---------------------------------------------------------------------------------
// Customer credit centre: the contract the UI reads.
//
// The customer-facing Pay later screens render ONE view-model and never decide
// eligibility themselves. Every key below is owned by the backend; the UI only
// displays it. See docs/bnpl-credit-centre-contract.md for the full field list.
//
//   state              not_applied | draft | submitted | under_review | needs_info
//                      | approved | active | declined | suspended
//   applications_open  whether the Apply action may be offered at all
//   limit / available  money amounts, only meaningful from `approved` onward
//   next_due           ['amount' => float, 'due_on' => 'Y-m-d'] or null
//   reason             a customer-safe sentence for declined / needs_info / suspended
//
// No application or facility data exists in this codebase yet, so the only state this
// can truthfully report is `not_applied`, with applications closed. It never invents
// a limit or an approval. When the backend lands, this one function is the seam.
// ---------------------------------------------------------------------------------
function BnplModule_centre(array $account)
{
        return [
            'state' => 'not_applied',
            'applications_open' => false,
            'limit' => null,
            'available' => null,
            'next_due' => null,
            'reason' => null,
        ];
    }

// The optional invitation appears only for a customer who has finished normal
// onboarding, has not applied, and has not chosen "Not now" in this sign-in session.
// A permanent dismissal needs a stored preference, which does not exist yet, so
// "Not now" is honestly scoped to the current session.
function BnplModule_inviteVisible(array $account, array $centre)
{
        return ($centre['state'] ?? '') === 'not_applied'
            && AccountModule_onboardingComplete($account)
            && !get_session('bnpl_invite_dismissed');
    }

function BnplModule_dismissInvite()
{
        if (User_current() === null){
            redirect('/login');
            return;
        }

        set_session('bnpl_invite_dismissed', true);
        redirect(local_path((string) (get_request_param('next') ?? ''), '/account'));
    }

function BnplModule_index()
{
        $account = User_current();

        if ($account === null){
            return [
                'guest' => true,
                'settings' => Bnpl_settings(),
                'flash' => take_flash(),
            ];
        }

        $card = PaymentAuthorization_active((int) $account['id']);

        return [
            'account' => $account,
            'plans' => Bnpl_forUser((int) $account['id']),
            'balance' => Wallet_balance((int) $account['id']),
            'card' => $card === null ? '' : PaymentAuthorization_label($card),
            'centre' => BnplModule_centre($account),
            'settings' => Bnpl_settings(),
            'flash' => take_flash(),
        ];
    }

// Paying ahead of the date, or clearing one the job could not take. The// customer is here, so a card can be asked for when nothing on file covers it.
function BnplModule_pay()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/bnpl');
            return;
        }

        $installment = Bnpl_findInstallment((int) (get_request_param('installment_id') ?? 0));

        if ($installment === null){
            throw new Exception("404");
        }

        $plan = Bnpl_findPlan((int) $installment['plan_id']);

        // A plan belongs to the account that took it out, whatever the form said.
        if ($plan === null || (int) $plan['user_id'] != (int) $account['id']){
            throw new Exception("404");
        }

        try {
            $result = Bnpl_pay($installment, true);

            if ($result['status'] == 'redirect'){
                redirect($result['url']);
                return;
            }

            if ($result['status'] == 'paid'){
                set_flash(
                    format_money((float) $result['installment']['amount']) . ' paid from your '
                    . ($result['channel'] == 'wallet' ? 'wallet' : 'saved card'),
                    'success'
                );
            } else {
                set_flash($result['reason'], 'error');
            }
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/bnpl');
    }

function BnplModule_callback()
{
        $reference = (string) (get_request_param('reference') ?? get_request_param('trxref') ?? '');
        try {
            $result = Bnpl_confirmPaystackPayment(new PaymentReference($reference));

            if ($result['status'] == 'paid'){
                set_flash(format_money((float) $result['installment']['amount']) . ' received. Thank you.', 'success');
            } else {
                set_flash($result['reason'], 'error');
            }

            // The first instalment is the one that releases the order, so that is
            // where the customer expects to land.
            if ((int) $result['installment']['position'] == 1){
                $row = Order_findById((int) $result['plan']['order_id']);

                if ($row !== null){
                    redirect('/order?reference=' . urlencode($row['reference']));
                    return;
                }
            }
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/bnpl');
    }

function BnplModule_admin()
{
        if (!Access_gate('bnpl.view', '/admin/bnpl')){
            return;
        }

        $statuses = Bnpl_statuses();
        $status = (string) (get_request_param('status') ?? '');

        if ($status !== '' && !isset($statuses[$status])){
            $status = '';
        }

        return [
            'plans' => Bnpl_adminList($status),
            'statuses' => $statuses,
            'counts' => Bnpl_counts(),
            'status' => $status,
            'dueNow' => Bnpl_countDue(),
            'settings' => Bnpl_settings(),
            'lastRun' => Cron_lastAttempt('bnpl.installments'),
            'canCollect' => Access_can('bnpl.collect'),
            'flash' => take_flash(),
        ];
    }

// The same job the system cron runs, on a button, for when someone needs a// collection to happen now rather than on the hour.
function BnplModule_collectNow()
{
        if (!Access_gate('bnpl.collect', '/admin/bnpl')){
            return;
        }

        try {
            $results = Cron_run('bnpl.installments');
            $result = $results[0];

            set_flash(
                $result['status'] == 'success'
                    ? $result['processed'] . ' instalment(s) collected'
                    : 'The collection failed: ' . $result['message'],
                $result['status'] == 'success' ? 'success' : 'error'
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/bnpl');
    }

