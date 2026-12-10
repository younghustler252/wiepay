<?php

$GLOBALS['Access_cache'] = [];

function Access_roles()
{
        return db_fetch_all(
            "SELECT roles.*, COUNT(role_permissions.id) AS permission_count"
            . " FROM roles LEFT JOIN role_permissions ON role_permissions.role_id = roles.id"
            . " GROUP BY roles.id, roles.name, roles.slug, roles.description, roles.created_at"
            . " ORDER BY roles.id ASC"
        );
    }

function Access_findRole(int $id)
{
        return db_fetch("SELECT * FROM roles WHERE id = ?", [$id]);
    }

function Access_findRoleBySlug(string $slug)
{
        return db_fetch("SELECT * FROM roles WHERE slug = ?", [$slug]);
    }

function Access_allPermissions()
{
        return db_fetch_all("SELECT * FROM permissions ORDER BY area ASC, slug ASC");
    }

function Access_findPermissionBySlug(string $slug)
{
        return db_fetch("SELECT * FROM permissions WHERE slug = ?", [$slug]);
    }

function Access_permissionsForRole(int $roleId)
{
        $rows = db_fetch_all(
            "SELECT permissions.slug FROM role_permissions"
            . " INNER JOIN permissions ON permissions.id = role_permissions.permission_id"
            . " WHERE role_permissions.role_id = ?",
            [$roleId]
        );

        $slugs = [];
        foreach ($rows as $row){
            $slugs[] = $row['slug'];
        }

        return $slugs;
    }

function Access_permissionsForUser(int $userId)
{
    global $Access_cache;

        if (isset($Access_cache[$userId])){
            return $Access_cache[$userId];
        }

        $row = db_fetch("SELECT role_id FROM users WHERE id = ?", [$userId]);
        $slugs = ($row === null || $row['role_id'] === null) ? [] : Access_permissionsForRole((int) $row['role_id']);

        $Access_cache[$userId] = $slugs;

        return $slugs;
    }

function Access_userCan(int $userId, string $permission)
{
        return in_array($permission, Access_permissionsForUser($userId));
    }

function Access_can(string $permission)
{
        $id = User_id();

        return $id > 0 ? Access_userCan($id, $permission) : false;
    }

function Access_guard(string $permission)
{
        if (!Access_can($permission)){
            throw new Exception("403");
        }
    }

// Guests are sent to sign in (redirect exits); a signed in user without the// permission is refused. Returns false only if a caller somehow continues// after a redirect, which should not happen.
function Access_gate(string $permission, string $next = '/')
{
        if (!User_isLoggedIn()){
            set_flash('Sign in to continue', 'error');
            redirect('/login?next=' . urlencode($next));
            return false;
        }

        Access_guard($permission);

        return true;
    }

function Access_grant(int $roleId, string $permissionSlug)
{
    global $Access_cache;

        $permission = Access_findPermissionBySlug($permissionSlug);
        if ($permission === null){
            throw new Exception("There is no permission called {$permissionSlug}");
        }

        if (Access_roleHas($roleId, $permissionSlug)){
            return false;
        }

        db_query(
            "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)",
            [$roleId, (int) $permission['id']]
        );

        $Access_cache = [];

        return true;
    }

function Access_revoke(int $roleId, string $permissionSlug)
{
    global $Access_cache;

        $permission = Access_findPermissionBySlug($permissionSlug);
        if ($permission === null){
            throw new Exception("There is no permission called {$permissionSlug}");
        }

        db_query(
            "DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?",
            [$roleId, (int) $permission['id']]
        );

        $Access_cache = [];

        return true;
    }

function Access_roleHas(int $roleId, string $permissionSlug)
{
        return in_array($permissionSlug, Access_permissionsForRole($roleId));
    }

function Access_administratorSlug()
{
        return 'admin';
    }

function Access_administrators()
{
        return db_fetch_all(
            "SELECT users.id, users.name, COALESCE(users.email, users.phone) AS email FROM users"
            . " INNER JOIN roles ON roles.id = users.role_id"
            . " WHERE roles.slug = ? ORDER BY users.id ASC",
            [Access_administratorSlug()]
        );
    }

// Everyone holding the admin role apart from one account. Pass 0 when the// account does not exist yet.
function Access_otherAdministrators(int $userId)
{
        $others = [];
        foreach (Access_administrators() as $administrator){
            if ((int) $administrator['id'] !== $userId){
                $others[] = $administrator;
            }
        }

        return $others;
    }

// The platform runs with a single administrator. A second one is a break// glass action: it needs to be asked for deliberately and it needs a reason,// because that reason is what ends up in the audit log.
function Access_guardSingleAdmin(int $userId, bool $emergency = false, ?EmergencyReason $reason = null)
{
        $others = Access_otherAdministrators($userId);

        if (empty($others)){
            return true;
        }

        $names = [];
        foreach ($others as $administrator){
            $names[] = $administrator['email'];
        }

        if (!$emergency){
            throw new Exception(
                "This platform allows one administrator and " . implode(', ', $names) . " already holds it."
                . " To add another, confirm it is an emergency and say why."
            );
        }

        if ($reason === null){
            throw new Exception("An emergency administrator needs a reason of at least 10 characters on record");
        }

        return true;
    }

function Access_assignRoleBySlug(int $userId, string $roleSlug, bool $emergency = false, ?EmergencyReason $reason = null)
{
    global $Access_cache;

        $role = Access_findRoleBySlug($roleSlug);
        if ($role === null){
            throw new Exception("There is no role called {$roleSlug}");
        }

        // Selling belongs to seller accounts, and a seller account holds no
        // other back office or buying role.
        $account = User_findById($userId);
        if ($account !== null){
            if ($roleSlug == 'merchant' && !User_isSeller($account)){
                throw new Exception("The merchant role is only for seller accounts");
            }
            if (User_isSeller($account) && !in_array($roleSlug, ['merchant', 'customer'], true)){
                throw new Exception("A seller account cannot be given a staff role");
            }
        }

        $breakingGlass = false;

        if ($roleSlug == Access_administratorSlug()){
            Access_guardSingleAdmin($userId, $emergency, $reason);
            $breakingGlass = !empty(Access_otherAdministrators($userId));
        }

        db_query("UPDATE users SET role_id = ? WHERE id = ?", [(int) $role['id'], $userId]);

        $Access_cache = [];

        if ($breakingGlass){
            Moderation_log(User_id(), 'user', $userId, 'emergency_admin', $reason !== null ? $reason->value() : '');
        }

        return (int) $role['id'];
    }

function Access_usersWithRoles(int $limit = 50)
{
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT users.id, users.name, users.account_type, COALESCE(users.email, users.phone) AS email, users.created_at, roles.name AS role_name, roles.slug AS role_slug"
            . " FROM users LEFT JOIN roles ON roles.id = users.role_id"
            . " ORDER BY users.id ASC LIMIT {$limit}"
        );
    }

// Whether a path is part of the seller's side of the site. Sellers see their
// own tools and the pages that run their account, and nothing for buying.
function Access_sellerMayVisit(string $path)
{
        $path = trim($path, '/');

        if (Access_pathWithin($path, ['wallet/topup', 'wallet/callback', 'wallet/qr'])){
            return false;
        }

        return Access_pathWithin($path, [
            'merchant', 'seller', 'sell', 'wallet', 'account', 'verify',
            'logout', 'media', 'about', 'support', 'cron',
        ]);
    }

function Access_pathWithin(string $path, array $areas)
{
        foreach ($areas as $area){
            if ($path === $area || strpos($path, $area . '/') === 0){
                return true;
            }
        }

        return false;
    }

// Where to send a request that is on the wrong side of the site, or null to
// let it through. Run once, before any page.
function Access_detour(string $uri)
{
        $path = trim($uri, '/');
        $account = User_current();

        if ($account !== null && User_isSeller($account)){
            if (Access_sellerMayVisit($path)){
                return null;
            }

            if (Access_pathWithin($path, ['products', 'product', 'cart', 'checkout', 'bnpl', 'wallet'])){
                set_flash('Seller accounts cannot buy. Sign out and use a customer account to shop.', 'error');
            }

            return '/merchant';
        }

        if (!Access_pathWithin($path, ['merchant', 'sell/apply'])){
            return null;
        }

        if ($account === null){
            set_flash('Sign in to your seller account to continue', 'error');
            return '/seller/login?next=' . urlencode('/' . $path);
        }

        set_flash('Selling needs a separate seller account', 'error');
        return '/sell';
    }
