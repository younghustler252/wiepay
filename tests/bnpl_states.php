<?php
// Checks the Pay later centre against the real salary Pay later backend, then renders the
// status card for every state. Run by tests/run.php, or on its own against an installed
// database:  php tests/bnpl_states.php   (it adds a few throwaway customers to that database)
//
// Two things are proved: BnplModule_centre() restates PayLater_standing() faithfully for each
// real situation (applied, approved, rejected, expired, below the lowest band, overdue), and
// the card shows only what that view-model grants, with Apply live whenever the application
// workflow will accept an application.

chdir(dirname(__DIR__));
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
@session_start();
$config = require 'config.php';
include_once 'helpers.php';
include_once 'database.php';
include_once 'kernel/plugin_loader.php';
define('PAGES_DIR', getcwd() . '/pages');
$glob_listeners = [];
load_filters();
load_hooks();
load_value_objects();
load_core();
load_modules();

$failures = 0;

function expect(string $name, bool $condition): void
{
    global $failures;
    if (!$condition) {
        $failures++;
    }
    echo ($condition ? '  ok    ' : '  FAIL  ') . $name . "\n";
}

function card(array $centre, string $variant = 'full'): string
{
    ob_start();
    load_template('components/bnpl_status_card', ['centre' => $centre, 'variant' => $variant, 'next' => '/account'], '');
    return (string) ob_get_clean();
}

$hasApply = fn ($html) => (bool) preg_match('#<a class="btn" href="[^"]*/bnpl/apply"#', $html);
$hasVerify = fn ($html) => (bool) preg_match('#<a class="btn" href="[^"]*/verify"#', $html);
$hasDisabled = fn ($html) => stripos($html, 'disabled') !== false;
$showsMoney = fn ($html) => strpos($html, 'You can pay later for up to') !== false;

// ---- real data: one throwaway customer per situation, built with the app's own tables
$now = date('Y-m-d H:i:s');
function newCustomer(string $label, bool $verified = true): array
{
    static $n = 0;
    $n++;
    db_query(
        "INSERT INTO users (name, email, password, phone, account_type, address, phone_verified_at, created_at) VALUES (?, ?, ?, ?, 'customer', 'x', ?, ?)",
        [$label, "state{$n}@example.test", 'x', sprintf('0809%07d', $n), $verified ? date('Y-m-d H:i:s') : null, date('Y-m-d H:i:s')]
    );
    return User_findById((int) db_insert_id());
}
function profile(array $user, string $status, ?float $verified, string $reviewedAt = '', string $note = '', bool $accepted = true): void
{
    db_query(
        "INSERT INTO paylater_profiles (user_id, employer, pay_day, declared_salary, verified_salary, status, review_note, reviewed_at, agreement_version, agreement_accepted_at, created_at) VALUES (?, 'Acme', 25, 250000, ?, ?, ?, ?, ?, ?, ?)",
        [$user['id'], $verified, $status, $note, $reviewedAt === '' ? null : $reviewedAt, $accepted ? PayLater_agreementVersion() : null, $accepted ? date('Y-m-d H:i:s') : null, date('Y-m-d H:i:s')]
    );
}
function plan(array $user, string $status, string $installmentStatus, string $dueAt): void
{
    static $k = 0;
    $k++;
    $order = 900000 + $k;
    db_query("INSERT INTO bnpl_plans (order_id, user_id, reference, total, intervals, interval_days, status, created_at) VALUES (?, ?, ?, 30000, 2, 30, ?, ?)", [$order, $user['id'], "plan-test-{$k}", $status, date('Y-m-d H:i:s')]);
    $planId = (int) db_insert_id();
    db_query("INSERT INTO bnpl_installments (plan_id, position, amount, due_at, status, reference, created_at) VALUES (?, 1, 15000, ?, ?, ?, ?)", [$planId, $dueAt, $installmentStatus, "inst-test-{$k}", date('Y-m-d H:i:s')]);
}
$matches = function (array $user, array $centre) {
    $standing = PayLater_standing((int) $user['id']);
    return $standing['state'] === 'ok'
        && abs($centre['available'] - $standing['available']) < 0.01
        && abs($centre['monthly'] - $standing['monthly']) < 0.01
        && $centre['months'] === (int) $standing['months'];
};

$user = newCustomer('No application');
$c = BnplModule_centre($user);
expect('no application: not_applied, and Apply is available through the existing workflow', $c['state'] === 'not_applied' && $c['can_apply'] === true && $c['needs_verify'] === false && $c['available'] === null);
expect('...which agrees with the workflow\'s own rule', PayLater_canApply(PayLater_findByUser((int) $user['id'])) === true);

$unverified = newCustomer('Unverified', false);
$c = BnplModule_centre($unverified);
expect('an unverified phone is told to verify first, because the workflow requires it', $c['can_apply'] === true && $c['needs_verify'] === true);
$html = card($c);
expect('...and the card links to /verify rather than a dead end', $hasVerify($html) && !$hasApply($html) && !$hasDisabled($html));

$user = newCustomer('Pending');
profile($user, 'pending', null);
$c = BnplModule_centre($user);
expect('pending application: under_review, cannot apply again', $c['state'] === 'under_review' && $c['can_apply'] === false);
$html = card($c);
expect('under_review: shows progress, no Apply, no money', strpos($html, 'Application under review') !== false && !$hasApply($html) && !$showsMoney($html));

$user = newCustomer('Awaiting agreement');
profile($user, 'approved', 250000, $now, '', false);
$c = BnplModule_centre($user);
expect('approved but not accepted: state is agreement, no one can use it yet', $c['state'] === 'agreement' && $c['can_apply'] === false);
$standing = PayLater_standing((int) $user['id']);
expect('...the backend refuses any split at checkout and when starting a plan', $standing['state'] === 'agreement'
    && PayLater_refusal($standing, 20000, 2) === 'Accept your Pay later agreement to start using it');
$blocked = false;
try { PayLater_guard((int) $user['id'], 20000, 2); } catch (Exception $e) { $blocked = true; }
expect('...PayLater_guard() throws, which is what checkout and plan activation call', $blocked);
$html = card($c);
expect('agreement card: asks to review and accept, shows no money, no Apply', strpos($html, 'Review and accept') !== false && strpos($html, url('/bnpl/agreement')) !== false && !$hasApply($html) && !$showsMoney($html));
PayLater_accept((int) $user['id']);
$c = BnplModule_centre($user);
expect('accepting activates it: state approved, with the backend\'s limits', $c['state'] === 'approved' && $matches($user, $c));
$blocked = false;
try { PayLater_guard((int) $user['id'], 20000, 2); } catch (Exception $e) { $blocked = true; }
expect('...and the same guard now lets an in-limit split through', $blocked === false);
db_query("UPDATE paylater_profiles SET agreement_version = 'older' WHERE user_id = ?", [$user['id']]);
expect('a changed agreement version has to be accepted again', PayLater_standing((int) $user['id'])['state'] === 'agreement');
foreach ([['pending', null], ['rejected', null]] as [$status, $salary]) {
    $other = newCustomer("Cannot accept {$status}");
    profile($other, $status, $salary, $now, '', false);
    $refused = false;
    try { PayLater_accept((int) $other['id']); } catch (Exception $e) { $refused = true; }
    expect("a {$status} application cannot be accepted", $refused);
}
$other = newCustomer('Cannot accept expired');
profile($other, 'approved', 250000, date('Y-m-d H:i:s', strtotime('-2 years')), '', false);
$refused = false;
try { PayLater_accept((int) $other['id']); } catch (Exception $e) { $refused = true; }
expect('an expired approval cannot be accepted', $refused);

$user = newCustomer('Approved');
profile($user, 'approved', 250000, $now);
$c = BnplModule_centre($user);
expect('approved salary: approved, limits come straight from the backend standing', $c['state'] === 'approved' && $c['can_apply'] === false && $matches($user, $c) && $c['available'] > 0);
$html = card($c);
expect('approved: shows what the customer can pay later, per month and for how long', strpos($html, 'Pay later is active') !== false
    && strpos($html, format_money($c['available'])) !== false && strpos($html, format_money($c['monthly'])) !== false && strpos($html, 'up to ' . $c['months'] . ' payments') !== false);
expect('approved: the starter limit is explained until a plan is repaid', $c['starter'] === true && strpos($html, 'grows once you have repaid') !== false);
expect('approved: no Apply action', !$hasApply($html) && !$hasDisabled($html));

$settled = newCustomer('Repaid');
profile($settled, 'approved', 250000, $now);
plan($settled, 'settled', 'paid', date('Y-m-d H:i:s', strtotime('-40 days')));
$c = BnplModule_centre($settled);
expect('after a plan is repaid the limit is the full one, not the starter share', $c['starter'] === false && $c['available'] > BnplModule_centre($user)['available'] && $matches($settled, $c));

$baseline = newCustomer('Baseline');
profile($baseline, 'approved', 250000, $now);
$user = newCustomer('Active');
profile($user, 'approved', 250000, $now);
plan($user, 'active', 'pending', date('Y-m-d H:i:s', strtotime('+20 days')));
$c = BnplModule_centre($user);
expect('a running plan makes the state active and reports the next payment', $c['state'] === 'active' && $c['next_due']['amount'] == 15000 && $c['next_due']['due_on'] === date('Y-m-d', strtotime('+20 days')) && $matches($user, $c));
$html = card($c);
expect('active: shows the next payment and date', strpos($html, 'Next payment') !== false && strpos($html, '15,000') !== false && strpos($html, date('j M Y', strtotime('+20 days'))) !== false);
expect('active: the limit already reflects what is owed', $c['available'] < BnplModule_centre($baseline)['available']);

$user = newCustomer('Rejected');
profile($user, 'rejected', null, $now, 'Documents were unreadable');
$c = BnplModule_centre($user);
expect('rejected: declined with the reviewer\'s reason, and applying again is allowed', $c['state'] === 'declined' && $c['can_apply'] === true && $c['reason'] === 'Documents were unreadable');
$html = card($c);
expect('declined: shows the reason, offers Apply again, shows no money', strpos($html, 'Documents were unreadable') !== false && $hasApply($html) && strpos($html, 'Apply again') !== false && !$showsMoney($html));

$user = newCustomer('Expired');
profile($user, 'approved', 250000, date('Y-m-d H:i:s', strtotime('-2 years')));
$c = BnplModule_centre($user);
expect('an old approval: expired, and sending new salary details is allowed', $c['state'] === 'expired' && $c['can_apply'] === true);
$html = card($c);
expect('expired: offers to send new salary details and shows no money', strpos($html, 'Send new salary details') !== false && $hasApply($html) && !$showsMoney($html));

$user = newCustomer('Low salary');
profile($user, 'approved', 1000, $now);
$c = BnplModule_centre($user);
expect('a salary below the lowest band: ineligible, with the backend\'s reason', $c['state'] === 'ineligible' && $c['can_apply'] === false && strpos((string) $c['reason'], 'below the lowest level') !== false);
$html = card($c);
expect('ineligible: explains, offers no Apply and no money', strpos($html, 'Not available at your salary level') !== false && !$hasApply($html) && !$showsMoney($html));

$user = newCustomer('Overdue');
profile($user, 'approved', 250000, $now);
plan($user, 'active', 'pending', date('Y-m-d H:i:s', strtotime('-5 days')));
$c = BnplModule_centre($user);
expect('an overdue instalment pauses new credit and says why', $c['state'] === 'overdue' && strpos((string) $c['reason'], 'overdue instalment') !== false);
$html = card($c, 'summary');
expect('overdue: shows the reason and a Pay now route, no money', strpos($html, 'Pay later is paused') !== false && strpos($html, 'Pay now') !== false && !$showsMoney($html));

expect('every state the Pay later centre can report has its own card copy', count(array_unique(array_map(fn ($state) => card(['state' => $state, 'can_apply' => false]), ['not_applied', 'under_review', 'agreement', 'approved', 'active', 'declined', 'expired', 'ineligible', 'overdue']))) === 9);

// ---- the card itself
$html = card(['state' => 'not_applied', 'can_apply' => true]);
expect('not_applied: a live Apply link and the optional, never-blocks-shopping promise', $hasApply($html) && !$hasDisabled($html) && strpos($html, 'optional') !== false && strpos($html, 'never affects normal shopping') !== false);
expect('the card never says applications are closed', stripos($html, 'not open') === false);

$html = card(['state' => 'declined', 'can_apply' => true, 'available' => 999999, 'monthly' => 999999, 'months' => 9]);
expect('money is ignored unless the state is approved or active', !$showsMoney($html) && strpos($html, '999,999') === false);
$html = card(['state' => 'something_new']);
expect('an unknown state falls back to the safe not-applied copy', strpos($html, 'Spread the cost of bigger purchases') !== false);

$none = ['state' => 'not_applied', 'can_apply' => true];
$invite = card($none, 'invite');
expect('invite variant adds "Not now" (a POST with CSRF) and a Learn more link', strpos($invite, 'action="' . url('/bnpl/dismiss') . '"') !== false
    && strpos($invite, 'name="_token"') !== false && strpos($invite, 'Not now') !== false && strpos($invite, 'Learn more') !== false);
expect('full variant has no "Not now"', strpos(card($none, 'full'), 'Not now') === false);

$ada = ['id' => 1, 'phone_verified_at' => '2026-01-01', 'phone' => '0803', 'address' => 'x'];
$_SESSION = [];
expect('the invitation shows only for an onboarded customer who can apply and has not applied',
    BnplModule_inviteVisible($ada, $none) === true
    && BnplModule_inviteVisible(array_merge($ada, ['address' => '']), $none) === false
    && BnplModule_inviteVisible(array_merge($ada, ['phone_verified_at' => null]), $none) === false
    && BnplModule_inviteVisible($ada, ['state' => 'under_review', 'can_apply' => false]) === false
    && BnplModule_inviteVisible($ada, ['state' => 'not_applied', 'can_apply' => false]) === false);

exit($failures > 0 ? 1 : 0);
