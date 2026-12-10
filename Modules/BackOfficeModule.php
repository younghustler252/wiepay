<?php

function BackOfficeModule_PermissionFilter(PermissionFilter $permissionFilter)
{
        $permissionFilter->add('backoffice.access', 'Open the back office', 'Back office', ['compliance', 'moderator', 'agent', 'dispatcher']);
        $permissionFilter->add('merchants.view', 'View merchants and their KYC files', 'KYC', ['compliance', 'moderator']);
        $permissionFilter->add('merchants.approve', 'Approve a KYC application', 'KYC', ['compliance']);
        $permissionFilter->add('merchants.reject', 'Reject a KYC application', 'KYC', ['compliance']);
        $permissionFilter->add('merchants.blacklist', 'Blacklist or reinstate a merchant', 'KYC', ['compliance']);
        $permissionFilter->add('roles.view', 'View roles and their permissions', 'Permissions');
        $permissionFilter->add('roles.manage', 'Change what a role can do', 'Permissions');
        $permissionFilter->add('users.assign_role', 'Assign a role to a user', 'Permissions');
        $permissionFilter->add('users.create', 'Create a user account', 'Permissions');
        $permissionFilter->add('users.set_password', 'Set another user\'s password', 'Permissions');
    }

function BackOfficeModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        if (!can('backoffice.access')){
            return;
        }

        $navigationFilter->addLink('Back office', '/admin', 80, 'GET', ['group' => 'account']);
    }

function BackOfficeModule_AdminMenuFilter(AdminMenuFilter $adminMenuFilter)
{
        $adminMenuFilter->addItem('Overview', '/admin', 'backoffice.access', 10);
        $adminMenuFilter->addItem('KYC applications', '/admin/merchants', 'merchants.view', 20);
        $adminMenuFilter->addItem('Roles and permissions', '/admin/roles', 'roles.view', 60);
        $adminMenuFilter->addItem('People', '/admin/users', 'users.assign_role', 70);
    }

function BackOfficeModule_dashboard()
{
        if (!Access_gate('backoffice.access', '/admin')){
            return;
        }

        return [
            'merchantCounts' => Merchant_counts(),
            'imageCounts' => ProductImage_counts(),
            'hiddenByBlacklist' => Product_countHiddenByBlacklist(),
            'unpublished' => count(Product_adminList('unpublished')),
            'log' => Moderation_recent(12),
            'isTeam' => Order_isTeamMember(User_id()),
            'queue' => Order_queueFor(User_id(), 10),
            'myName' => (string) (User_current()['name'] ?? ''),
            'flash' => take_flash(),
        ];
    }

function BackOfficeModule_merchants()
{
        if (!Access_gate('merchants.view', '/admin/merchants')){
            return;
        }

        $status = (string) (get_request_param('status') ?? '');
        $statuses = Merchant_statuses();

        if ($status !== '' && !isset($statuses[$status])){
            $status = '';
        }

        return [
            'merchants' => Merchant_all($status),
            'statuses' => $statuses,
            'counts' => Merchant_counts(),
            'status' => $status,
            'flash' => take_flash(),
        ];
    }

function BackOfficeModule_merchant()
{
        if (!Access_gate('merchants.view', '/admin/merchants')){
            return;
        }

        $application = Merchant_findById((int) (get_request_param('id') ?? 0));

        if ($application === null){
            throw new Exception("404");
        }

        return [
            'application' => $application,
            'payout' => Wallet_payoutAccount((int) $application['user_id']),
            'statuses' => Merchant_statuses(),
            'documents' => Merchant_documents((int) $application['id']),
            'documentTypes' => Merchant_documentTypes(),
            'products' => Product_adminList('', (int) $application['id']),
            'log' => Moderation_forSubject('merchant', (int) $application['id']),
            'flash' => take_flash(),
        ];
    }

function BackOfficeModule_approve()
{
        BackOfficeModule_decide('merchants.approve', function (int $id, int $adminId) {
            Merchant_approve($id, $adminId, (string) (get_request_param('note') ?? ''));
            return 'Approved. They can list products now.';
        });
    }

function BackOfficeModule_reject()
{
        BackOfficeModule_decide('merchants.reject', function (int $id, int $adminId) {
            Merchant_reject($id, $adminId, new RejectReason((string) (get_request_param('reason') ?? '')));
            return 'Application rejected.';
        });
    }

function BackOfficeModule_blacklist()
{
        BackOfficeModule_decide('merchants.blacklist', function (int $id, int $adminId) {
            Merchant_blacklist($id, $adminId, new BlacklistReason((string) (get_request_param('reason') ?? '')));
            return 'Blacklisted. Their products are no longer visible to customers.';
        });
    }

function BackOfficeModule_reinstate()
{
        BackOfficeModule_decide('merchants.blacklist', function (int $id, int $adminId) {
            Merchant_reinstate($id, $adminId, (string) (get_request_param('note') ?? ''));
            return 'Reinstated. Their products are public again.';
        });
    }

// Every KYC decision runs the same way: check the permission, act, say what// happened, and come back to the application.
function BackOfficeModule_decide(string $permission, callable $action)
{
        if (!Access_gate($permission, '/admin/merchants')){
            return;
        }

        $id = (int) (get_request_param('id') ?? 0);
        try {
            $message = $action($id, User_id());
            set_flash($message, 'success');
        } catch (Exception $e) {
            if ($e->getMessage() == '403' || $e->getMessage() == '404'){
                throw $e;
            }
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/merchants/view?id=' . $id);
    }

function BackOfficeModule_roles()
{
        if (!Access_gate('roles.view', '/admin/roles')){
            return;
        }

        $roles = Access_roles();
        $granted = [];
        foreach ($roles as $role){
            $granted[(int) $role['id']] = Access_permissionsForRole((int) $role['id']);
        }

        return [
            'roles' => $roles,
            'permissions' => Access_allPermissions(),
            'granted' => $granted,
            'canManage' => Access_can('roles.manage'),
            'flash' => take_flash(),
        ];
    }

function BackOfficeModule_setPermission()
{
        if (!Access_gate('roles.manage', '/admin/roles')){
            return;
        }

        $roleId = (int) (get_request_param('role_id') ?? 0);
        $permission = (string) (get_request_param('permission') ?? '');
        $grant = (string) (get_request_param('action') ?? '') == 'grant';

        try {
            $role = Access_findRole($roleId);
            if ($role === null){
                throw new Exception("That role is not on record");
            }

            if ($grant){
                Access_grant($roleId, $permission);
                set_flash($role['name'] . ' can now ' . $permission, 'success');
            } else {
                Access_revoke($roleId, $permission);
                set_flash($role['name'] . ' can no longer ' . $permission, 'success');
            }
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/roles');
    }

function BackOfficeModule_users()
{
        if (!Access_gate('users.assign_role', '/admin/users')){
            return;
        }

        return [
            'people' => Access_usersWithRoles(),
            'roles' => Access_roles(),
            'administrators' => Access_administrators(),
            'adminSlug' => Access_administratorSlug(),
            'canCreate' => Access_can('users.create'),
            'canSetPassword' => Access_can('users.set_password'),
            'flash' => take_flash(),
        ];
    }

function BackOfficeModule_setRole()
{
        if (!Access_gate('users.assign_role', '/admin/users')){
            return;
        }

        try {
            $emergency = !empty(get_request_param('emergency'));
            $reason = $emergency
                ? new EmergencyReason((string) (get_request_param('reason') ?? ''))
                : null;

            Access_assignRoleBySlug(
                (int) (get_request_param('user_id') ?? 0),
                (string) (get_request_param('role') ?? ''),
                $emergency,
                $reason
            );
            set_flash('Role updated', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/users');
    }

function BackOfficeModule_createUser()
{
        if (!Access_gate('users.create', '/admin/users')){
            return;
        }

        $role = (string) (get_request_param('role') ?? '');

        try {
            $emergency = !empty(get_request_param('emergency'));
            $reason = $emergency
                ? new EmergencyReason((string) (get_request_param('reason') ?? ''))
                : null;

            $id = User_createAccount(
                new Name((string) (get_request_param('name') ?? '')),
                trim((string) (get_request_param('email') ?? '')) === '' ? null : new Email((string) get_request_param('email')),
                new Password((string) (get_request_param('password') ?? '')),
                new LoginPhone((string) (get_request_param('phone') ?? '')),
                $role,
                $emergency,
                $reason
            );

            Moderation_log(User_id(), 'user', $id, 'created', 'Account created with the ' . $role . ' role');

            set_flash('Account created for ' . get_request_param('name'), 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/users');
    }

function BackOfficeModule_setPassword()
{
        if (!Access_gate('users.set_password', '/admin/users')){
            return;
        }

        $id = (int) (get_request_param('user_id') ?? 0);

        try {
            User_setPassword(
                $id,
                new Password((string) (get_request_param('password') ?? '')),
                User_id()
            );

            Moderation_log(User_id(), 'user', $id, 'password_changed', 'Set from the back office');

            set_flash('Password changed', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/admin/users');
    }

