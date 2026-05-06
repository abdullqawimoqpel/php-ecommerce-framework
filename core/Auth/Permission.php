<?php

namespace Core\Auth;

use Core\Database\Connection;
use Core\Database\QueryBuilder;

/**
 * Class Permission
 * Purpose: Implements role-based access control (RBAC) for the application.
 * Problem it solves: Enforces authorization rules ensuring users can only access
 * resources and perform actions they are permitted to.
 * Internal working explanation: Manages roles and permissions through database tables,
 * checks user permissions against defined rules, and provides middleware-friendly API.
 */
class Permission
{
    protected Connection $connection;
    protected array $cachedPermissions = [];

    /**
     * Default permission definitions.
     * Maps roles to their allowed permissions.
     */
    protected array $rolePermissions = [
        'admin' => ['*'], // All permissions
        'manager' => [
            'products.view', 'products.create', 'products.edit', 'products.delete',
            'orders.view', 'orders.edit', 'orders.process',
            'users.view',
            'reports.view',
        ],
        'customer' => [
            'products.view',
            'cart.manage',
            'orders.create', 'orders.view_own',
            'profile.edit',
        ],
        'guest' => [
            'products.view',
        ],
    ];

    public function __construct(Connection $connection, array $rolePermissions = [])
    {
        $this->connection = $connection;
        if (!empty($rolePermissions)) {
            $this->rolePermissions = array_merge($this->rolePermissions, $rolePermissions);
        }
    }

    /**
     * Check if a user has a specific permission.
     * Purpose: Determines if the given user is authorized to perform an action.
     * Problem it solves: Prevents unauthorized access to protected resources.
     * Internal working explanation: Looks up the user's role, retrieves associated permissions,
     * and checks if the requested permission is in the allowed list.
     */
    public function can(array $user, string $permission): bool
    {
        $role = $user['role'] ?? 'guest';

        $permissions = $this->getPermissionsForRole($role);

        // Wildcard check (admin has all permissions)
        if (in_array('*', $permissions)) {
            return true;
        }

        return in_array($permission, $permissions);
    }

    /**
     * Check if a user cannot perform an action.
     */
    public function cannot(array $user, string $permission): bool
    {
        return !$this->can($user, $permission);
    }

    /**
     * Get all permissions for a role.
     */
    public function getPermissionsForRole(string $role): array
    {
        if (isset($this->cachedPermissions[$role])) {
            return $this->cachedPermissions[$role];
        }

        // First check static definitions
        $permissions = $this->rolePermissions[$role] ?? [];

        // Then check database for dynamic permissions
        try {
            $dbPermissions = (new QueryBuilder($this->connection, 'role_permissions'))
                ->where('role', '=', $role)
                ->get();

            foreach ($dbPermissions as $perm) {
                $permissions[] = $perm['permission'];
            }
        } catch (\Exception $e) {
            // Table might not exist yet, use static permissions only
        }

        $this->cachedPermissions[$role] = $permissions;
        return $permissions;
    }

    /**
     * Assign a permission to a role.
     */
    public function assignPermission(string $role, string $permission): bool
    {
        (new QueryBuilder($this->connection, 'role_permissions'))->insert([
            'role' => $role,
            'permission' => $permission,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Clear cache
        unset($this->cachedPermissions[$role]);
        return true;
    }

    /**
     * Revoke a permission from a role.
     */
    public function revokePermission(string $role, string $permission): bool
    {
        (new QueryBuilder($this->connection, 'role_permissions'))
            ->where('role', '=', $role)
            ->where('permission', '=', $permission)
            ->delete();

        unset($this->cachedPermissions[$role]);
        return true;
    }

    /**
     * Get all available roles.
     */
    public function getRoles(): array
    {
        return array_keys($this->rolePermissions);
    }

    /**
     * Authorize or throw exception.
     * Purpose: Gate-style authorization that throws on failure.
     * Problem it solves: Provides a clean way to enforce permissions in controllers.
     */
    public function authorize(array $user, string $permission): void
    {
        if ($this->cannot($user, $permission)) {
            throw new \RuntimeException("Unauthorized: You do not have the '{$permission}' permission.", 403);
        }
    }
}
