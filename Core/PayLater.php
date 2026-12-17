<?php

// Who may pay later, and how much. Only salary earners qualify: a customer
// applies with proof of salary, an admin confirms the monthly figure, and the
// band that figure falls in sets what can be taken on credit. Shopping with a
// card or wallet is open to everyone and never passes through here.

function PayLater_settings()
{
    $config = load_config('paylater');

    $bands = [];
    for ($number = 1; $number <= 4; $number++) {
        $band = [
            'minimum' => (float) ($config["band{$number}_minimum"] ?? 0),
            'percent' => min(100.0, max(0.0, (float) ($config["band{$number}_percent"] ?? 0))),
            'months' => (int) ($config["band{$number}_months"] ?? 0),
            'ceiling' => (float) ($config["band{$number}_ceiling"] ?? 0),
        ];

        // A band missing a figure offers nothing, which is how one is switched off.
        if ($band['minimum'] > 0 && $band['percent'] > 0 && $band['months'] >= 2 && $band['ceiling'] > 0) {
            $bands[] = $band;
        }
    }

    usort($bands, function ($first, $second) {
        return $first['minimum'] <=> $second['minimum'];
    });

    return [
        'bands' => $bands,
        // What share of the limit someone gets until they have repaid one plan.
        'starter_percent' => min(100.0, max(0.0, (float) ($config['starter_percent'] ?? 50))),
        'valid_months' => max(1, (int) ($config['valid_months'] ?? 6)),
    ];
}

// The highest band the salary reaches, or null if it reaches none.
function PayLater_band(float $salary)
{
    $match = null;

    foreach (PayLater_settings()['bands'] as $band) {
        if ($salary >= $band['minimum']) {
            $match = $band;
        }
    }

    return $match;
}

function PayLater_documentTypes()
{
    return [
        'bank_statement' => 'Bank statement for the last 3 months',
        'payslip' => 'Latest payslip',
    ];
}

function PayLater_statuses()
{
    return ['pending' => 'Awaiting review', 'approved' => 'Approved', 'rejected' => 'Rejected'];
}

function PayLater_findByUser(int $userId)
{
    return db_fetch("SELECT * FROM paylater_profiles WHERE user_id = ?", [$userId]);
}

function PayLater_findById(int $id)
{
    return db_fetch(
        "SELECT paylater_profiles.*, users.name AS customer_name, users.phone AS customer_phone"
            . " FROM paylater_profiles JOIN users ON users.id = paylater_profiles.user_id"
            . " WHERE paylater_profiles.id = ?",
        [$id]
    );
}

function PayLater_all(string $status = '')
{
    $sql = "SELECT paylater_profiles.*, users.name AS customer_name, users.phone AS customer_phone"
        . " FROM paylater_profiles JOIN users ON users.id = paylater_profiles.user_id";
    $params = [];

    if ($status !== '') {
        $sql .= " WHERE paylater_profiles.status = ?";
        $params[] = $status;
    }

    return db_fetch_all($sql . " ORDER BY paylater_profiles.created_at DESC LIMIT 200", $params);
}

function PayLater_documents(int $profileId)
{
    return db_fetch_all("SELECT * FROM paylater_documents WHERE profile_id = ? ORDER BY id", [$profileId]);
}

function PayLater_findDocument(int $id)
{
    return db_fetch("SELECT * FROM paylater_documents WHERE id = ?", [$id]);
}

// A salary is only trusted for so long before it has to be shown again.
function PayLater_expired(array $profile)
{
    $months = PayLater_settings()['valid_months'];

    return $profile['status'] == 'approved'
        && strtotime($profile['reviewed_at'] . " +{$months} months") < time();
}

function PayLater_canApply($profile)
{
    return $profile === null || $profile['status'] == 'rejected' || PayLater_expired($profile);
}

function PayLater_apply(int $userId, EmployerName $employer, PayDay $payDay, MonthlySalary $salary, array $files)
{
    User_guardVerified($userId, 'apply to pay later');

    if (User_isSeller($userId)) {
        throw new Exception("Pay later is for customer accounts");
    }

    $existing = PayLater_findByUser($userId);

    if (!PayLater_canApply($existing)) {
        throw new Exception("You already have an application on file");
    }

    foreach (PayLater_documentTypes() as $type => $label) {
        if ((int) ($files[$type]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Exception("Attach your " . strtolower($label));
        }
    }

    $uploads = load_config('uploads');
    $allowed = $uploads['document_mimes'] ?? ['image/jpeg', 'image/png', 'application/pdf'];

    $stored = [];
    try {
        foreach (PayLater_documentTypes() as $type => $label) {
            $stored[$type] = Upload_store($files[$type], 'paylater', $allowed, false);
        }
    } catch (Exception $e) {
        foreach ($stored as $file) {
            Upload_delete($file['path']);
        }
        throw $e;
    }

    // Old statements are not kept once new ones replace them.
    $old = $existing === null ? [] : PayLater_documents((int) $existing['id']);
    $now = date('Y-m-d H:i:s');

    $opened = db_begin_transaction();
    try {
        if ($existing === null) {
            db_query(
                "INSERT INTO paylater_profiles (user_id, employer, pay_day, declared_salary, status, created_at)"
                    . " VALUES (?, ?, ?, ?, ?, ?)",
                [$userId, $employer->value(), $payDay->value(), $salary->value(), 'pending', $now]
            );
            $id = (int) db_insert_id();
        } else {
            $id = (int) $existing['id'];
            db_query(
                "UPDATE paylater_profiles SET employer = ?, pay_day = ?, declared_salary = ?, verified_salary = NULL,"
                    . " status = ?, review_note = '', reviewed_by = NULL, reviewed_at = NULL, agreement_version = NULL, agreement_accepted_at = NULL, created_at = ? WHERE id = ?",
                [$employer->value(), $payDay->value(), $salary->value(), 'pending', $now, $id]
            );
            db_query("DELETE FROM paylater_documents WHERE profile_id = ?", [$id]);
        }

        foreach ($stored as $type => $file) {
            db_query(
                "INSERT INTO paylater_documents (profile_id, type, path, original_name, mime_type, size, created_at)"
                    . " VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$id, $type, $file['path'], $file['original_name'], $file['mime_type'], $file['size'], $now]
            );
        }

        if ($opened) {
            db_commit();
        }
    } catch (Exception $e) {
        if ($opened) {
            db_rollback();
        }
        foreach ($stored as $file) {
            Upload_delete($file['path']);
        }
        throw $e;
    }

    foreach ($old as $document) {
        Upload_delete($document['path']);
    }

    return PayLater_findByUser($userId);
}

// The figure approved is the one the reviewer read off the documents, not the
// one the customer typed.
function PayLater_approve(int $id, int $adminId, MonthlySalary $salary, string $note = '')
{
    $profile = PayLater_expectPending($id);

    if (PayLater_band($salary->value()) === null) {
        throw new Exception("That salary is below the lowest band. Reject the application instead.");
    }

    db_query(
        "UPDATE paylater_profiles SET status = ?, verified_salary = ?, review_note = ?, reviewed_by = ?, reviewed_at = ?, agreement_version = NULL, agreement_accepted_at = NULL WHERE id = ?",
        ['approved', $salary->value(), substr(trim($note), 0, 255), $adminId, date('Y-m-d H:i:s'), $id]
    );

    do_action(new PayLaterDecidedHook((int) $profile['user_id'], true, ''));
}

function PayLater_reject(int $id, int $adminId, RejectReason $reason)
{
    $profile = PayLater_expectPending($id);

    db_query(
        "UPDATE paylater_profiles SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?",
        ['rejected', $reason->value(), $adminId, date('Y-m-d H:i:s'), $id]
    );

    do_action(new PayLaterDecidedHook((int) $profile['user_id'], false, $reason->value()));
}

function PayLater_expectPending(int $id)
{
    $profile = PayLater_findById($id);

    if ($profile === null) {
        throw new Exception("That application is not on record");
    }

    if ($profile['status'] != 'pending') {
        throw new Exception("That application has already been decided");
    }

    return $profile;
}

// What this customer can take on credit right now. 'monthly' is the most a new
// plan may cost each month and 'available' the most it may come to in total.
function PayLater_standing(int $userId)
{
    $profile = PayLater_findByUser($userId);
    $standing = [
        'state' => 'none', 'reason' => 'Apply with your salary details to pay in instalments',
        'profile' => $profile, 'months' => 0, 'monthly' => 0.0, 'available' => 0.0, 'starter' => false,
    ];
    $refuse = function (string $state, string $reason) use (&$standing) {
        return ['state' => $state, 'reason' => $reason] + $standing;
    };

    if ($profile === null) {
        return $standing;
    }

    if ($profile['status'] == 'pending') {
        return $refuse('pending', 'Your application is being reviewed');
    }

    if ($profile['status'] == 'rejected') {
        return $refuse('rejected', 'Your application was not approved: ' . $profile['review_note']);
    }

    if (PayLater_expired($profile)) {
        return $refuse('expired', 'Your salary details are out of date. Send new ones to keep paying later.');
    }

    $band = PayLater_band((float) $profile['verified_salary']);

    if ($band === null) {
        return $refuse('low', 'Your salary is below the lowest level for paying later');
    }

    // A payment a day late is still on its way; later than that stops new credit.
    $overdue = db_fetch(
        "SELECT bnpl_installments.id FROM bnpl_installments"
            . " JOIN bnpl_plans ON bnpl_plans.id = bnpl_installments.plan_id"
            . " WHERE bnpl_plans.user_id = ? AND bnpl_installments.status <> ?"
            . " AND (bnpl_plans.status = ? OR (bnpl_plans.status = ? AND bnpl_installments.due_at < ?)) LIMIT 1",
        [$userId, 'paid', 'defaulted', 'active', date('Y-m-d H:i:s', strtotime('-1 day'))]
    );

    if ($overdue !== null) {
        return $refuse('overdue', 'Clear your overdue instalment before taking on a new one');
    }

    // Only plans with a payment made are debts. There is never more than one
    // unstarted plan, and it is checked again before it can start.
    $dues = db_fetch_all(
        "SELECT SUM(bnpl_installments.amount) AS owed, MAX(bnpl_installments.amount) AS monthly"
            . " FROM bnpl_installments JOIN bnpl_plans ON bnpl_plans.id = bnpl_installments.plan_id"
            . " WHERE bnpl_plans.user_id = ? AND bnpl_installments.status <> ?"
            . " AND (bnpl_plans.status = ? OR (bnpl_plans.status = ? AND EXISTS (SELECT 1 FROM bnpl_installments AS made"
            . " WHERE made.plan_id = bnpl_plans.id AND made.status = ?)))"
            . " GROUP BY bnpl_plans.id",
        [$userId, 'paid', 'active', 'pending', 'paid']
    );

    $owed = 0.0;
    $committed = 0.0;
    foreach ($dues as $due) {
        $owed += (float) $due['owed'];
        $committed += (float) $due['monthly'];
    }

    $repaid = db_fetch("SELECT id FROM bnpl_plans WHERE user_id = ? AND status = ? LIMIT 1", [$userId, 'settled']);
    $share = $repaid === null ? PayLater_settings()['starter_percent'] / 100 : 1.0;

    $monthly = max(0.0, (float) $profile['verified_salary'] * $band['percent'] / 100 * $share - $committed);
    $available = max(0.0, min($monthly * $band['months'], $band['ceiling'] * $share - $owed));

    $standing = [
        'state' => 'ok',
        'reason' => '',
        'profile' => $profile,
        'months' => $band['months'],
        'monthly' => round($monthly, 2),
        'available' => round($available, 2),
        'starter' => $share < 1,
    ];

    // Approval alone does not switch Pay later on. The customer has to accept the
    // current agreement first. The figures stay in the result so the agreement can
    // show what is being accepted, but the state is not 'ok', so every place that
    // refuses on state (checkout, starting a plan) refuses here too.
    if (!PayLater_accepted($profile)) {
        $standing['state'] = 'agreement';
        $standing['reason'] = 'Accept your Pay later agreement to start using it';
    }

    return $standing;
}

// Bump this whenever the agreement wording changes: everyone has to accept again.
function PayLater_agreementVersion()
{
    return '2026-12';
}

function PayLater_accepted($profile)
{
    return is_array($profile)
        && !empty($profile['agreement_accepted_at'])
        && (string) $profile['agreement_version'] === PayLater_agreementVersion();
}

// The customer accepts the agreement for an approved, in-date application. That
// acceptance is what activates the facility.
function PayLater_accept(int $userId)
{
    $profile = PayLater_findByUser($userId);

    if ($profile === null || $profile['status'] != 'approved' || PayLater_expired($profile) || PayLater_band((float) $profile['verified_salary']) === null) {
        throw new Exception("There is no approved Pay later application to accept");
    }

    if (PayLater_accepted($profile)) {
        return $profile;
    }

    db_query(
        "UPDATE paylater_profiles SET agreement_version = ?, agreement_accepted_at = ? WHERE id = ?",
        [PayLater_agreementVersion(), date('Y-m-d H:i:s'), (int) $profile['id']]
    );

    return PayLater_findByUser($userId);
}

// Why this total cannot be split this many ways, or '' if it can.
function PayLater_refusal(array $standing, float $total, int $intervals)
{
    if ($standing['state'] != 'ok') {
        return $standing['reason'];
    }

    if ($total > $standing['available'] + 0.001) {
        return "You can pay later for up to " . format_money($standing['available']) . " right now";
    }

    if ($intervals > $standing['months']) {
        return "You can split an order into at most " . $standing['months'] . " payments";
    }

    if ($total / max(1, $intervals) > $standing['monthly'] + 0.01) {
        return "Each payment would be more than your limit of " . format_money($standing['monthly']) . " a month";
    }

    return '';
}

function PayLater_guard(int $userId, float $total, int $intervals)
{
    $refusal = PayLater_refusal(PayLater_standing($userId), $total, $intervals);

    if ($refusal !== '') {
        throw new Exception($refusal);
    }
}

// The date of the nth pay day after $startAt. The first one counted is at
// least two weeks away, so a second payment never lands days after the first.
// A pay day of 31 means the last day of a shorter month.
function PayLater_payDate(string $startAt, int $payDay, int $nth)
{
    $earliest = strtotime($startAt . ' +14 days');
    $year = (int) date('Y', $earliest);
    $month = (int) date('n', $earliest);

    $on = function (int $month) use ($year, $payDay) {
        $first = mktime(23, 59, 0, $month, 1, $year);

        return mktime(23, 59, 0, $month, min($payDay, (int) date('t', $first)), $year);
    };

    if ($on($month) < $earliest) {
        $month++;
    }

    return date('Y-m-d H:i:s', $on($month + $nth - 1));
}
