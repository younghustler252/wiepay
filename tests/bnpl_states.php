<?php
// Renders the Pay later status card for every state the backend contract allows and
// checks what each one does and does not show. Run by tests/run.php, or on its own
// against a database that has been installed:  php tests/bnpl_states.php
//
// The card must only ever display what the view-model says. In particular it must never
// show a credit limit, an approval or an Apply action the backend did not grant.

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

$hasApplyLink = fn ($html) => (bool) preg_match('#<a class="btn" href="[^"]*/bnpl/apply"#', $html);
$hasDisabledApply = fn ($html) => (bool) preg_match('#<button class="btn" type="button" disabled[^>]*>Apply for Pay later</button>#', $html);
$showsMoney = fn ($html) => strpos($html, 'Credit limit') !== false;

$none = BnplModule_centre(['id' => 1]);
expect('the real contract today is not_applied with applications closed', $none['state'] === 'not_applied' && $none['applications_open'] === false && $none['limit'] === null);

$html = card($none);
expect('not_applied, closed: disabled Apply and an honest note', $hasDisabledApply($html) && !$hasApplyLink($html) && strpos($html, 'Applications are not open yet') !== false);
expect('not_applied: explains it is optional and never blocks shopping', strpos($html, 'optional') !== false && strpos($html, 'never affects normal shopping') !== false);

$html = card(['state' => 'not_applied', 'applications_open' => true]);
expect('not_applied, open: a live Apply link to /bnpl/apply', $hasApplyLink($html) && !$hasDisabledApply($html));

$html = card(['state' => 'draft', 'applications_open' => true]);
expect('draft: offers to continue the application, not to start a new one', strpos($html, 'Continue application') !== false && $hasApplyLink($html) && strpos($html, 'Apply for Pay later') === false && strpos($html, 'Finish your application') !== false);

foreach (['submitted' => 'Application received', 'under_review' => 'Application under review'] as $state => $title) {
    $html = card(['state' => $state, 'applications_open' => true]);
    expect("{$state}: shows progress and no Apply action", strpos($html, $title) !== false && !$hasApplyLink($html) && !$hasDisabledApply($html));
}

$html = card(['state' => 'needs_info', 'applications_open' => true, 'reason' => 'Upload a valid ID.']);
expect('needs_info: shows the backend reason and a way to continue', strpos($html, 'Upload a valid ID.') !== false && strpos($html, 'Continue application') !== false);

$html = card(['state' => 'approved', 'applications_open' => false, 'limit' => 150000, 'available' => 100000]);
expect('approved: shows the limit and available amount it was given', strpos($html, 'Credit limit') !== false && strpos($html, '150,000') !== false && strpos($html, '100,000') !== false);
expect('approved: no Apply action once approved', !$hasApplyLink($html) && !$hasDisabledApply($html));

$html = card(['state' => 'active', 'limit' => 150000, 'available' => 40000, 'next_due' => ['amount' => 25000, 'due_on' => '2027-01-10']]);
expect('active: shows the next payment and date', strpos($html, 'Next payment') !== false && strpos($html, '25,000') !== false && strpos($html, '10 Jan 2027') !== false);

foreach (['declined' => 'Not approved this time', 'suspended' => 'Pay later is paused'] as $state => $title) {
    $html = card(['state' => $state, 'limit' => 999999, 'available' => 999999, 'reason' => 'Reviewed on 1 Dec.']);
    expect("{$state}: shows the outcome and its reason", strpos($html, $title) !== false && strpos($html, 'Reviewed on 1 Dec.') !== false);
    expect("{$state}: never shows money, even if the data carried some", !$showsMoney($html) && strpos($html, '999,999') === false);
}

$html = card(['state' => 'not_applied', 'limit' => 500000]);
expect('a limit is ignored unless the state is approved or active', !$showsMoney($html) && strpos($html, '500,000') === false);

$html = card(['state' => 'something_new']);
expect('an unknown state falls back to the safe not-applied copy', strpos($html, 'Spread the cost of bigger purchases') !== false);

$invite = card($none, 'invite');
expect('invite variant adds "Not now" (a POST with CSRF) and a Learn more link', strpos($invite, 'action="' . url('/bnpl/dismiss') . '"') !== false
    && strpos($invite, 'name="_token"') !== false && strpos($invite, 'Not now') !== false && strpos($invite, 'Learn more') !== false);
expect('full variant has no "Not now"', strpos(card($none, 'full'), 'Not now') === false);

$ada = ['id' => 1, 'email_verified_at' => '2026-01-01', 'phone' => '0803', 'address' => 'x'];
$_SESSION = [];
expect('the invitation shows only for a verified, onboarded customer who has not applied',
    BnplModule_inviteVisible($ada, $none) === true
    && BnplModule_inviteVisible(array_merge($ada, ['phone' => '']), $none) === false
    && BnplModule_inviteVisible(array_merge($ada, ['email_verified_at' => null]), $none) === false
    && BnplModule_inviteVisible($ada, ['state' => 'under_review']) === false);

exit($failures > 0 ? 1 : 0);
