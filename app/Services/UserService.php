<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserService
{
    public function __construct(
        private EmployeeService $employeeService
    ) {}

    /**
     * Create a new user with role assignment
     */
    public function createUser(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'force_password_change' => $data['force_password_change'] ?? false,
                'email_verified_at' => now(),
            ]);

            $roleName = $data['role'] ?? 'supervisor';
            $user->assignRole(Role::findByName($roleName, 'api'));

            return $user->load('roles:id,name');
        });
    }

    /**
     * Update an existing user
     */
    public function updateUser(User $user, array $data): User
    {
        $user->fill($data);

        if (isset($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return $user->load('roles:id,name');
    }

    /**
     * Soft delete a user
     */
    public function deleteUser(User $user): void
    {
        $user->delete();
    }

    /**
     * Restore a soft-deleted user
     */
    public function restoreUser(int $userId): User
    {
        $user = User::withTrashed()->findOrFail($userId);
        $user->restore();

        return $user;
    }

    /**
     * Permanently delete a user
     */
    public function forceDeleteUser(int $userId): void
    {
        $user = User::withTrashed()->findOrFail($userId);
        $user->forceDelete();
    }

    /**
     * Create a new employee
     */
    public function createEmployee(User $user, array $data): Employee
    {
        return $this->employeeService->createEmployee($user, $data);
    }

    /**
     * Update an employee
     */
    public function updateEmployee(Employee $employee, array $data): Employee
    {
        $employee->update($data);

        return $employee;
    }

    /**
     * Reset employee password
     */
    public function resetEmployeePassword(Employee $employee): Employee
    {
        $employee->update([
            'password' => null,
            'force_password_change' => true,
        ]);

        return $employee;
    }

    /**
     * Assign a role to a user
     */
    public function assignRoleToUser(User $user, string $roleName): User
    {
        $user->assignRole($roleName);

        return $user->load('roles', 'permissions');
    }

    /**
     * Remove a role from a user
     */
    public function removeRoleFromUser(User $user, string $roleName): User
    {
        $user->removeRole($roleName);

        return $user->load('roles', 'permissions');
    }

    /**
     * Sync roles for a user (replace all roles)
     */
    public function syncRolesForUser(User $user, array $roles): User
    {
        $user->syncRoles($roles);

        return $user->load('roles', 'permissions');
    }

    /**
     * Give a permission to a user
     */
    public function givePermissionToUser(User $user, string $permissionName): User
    {
        $user->givePermissionTo($permissionName);

        return $user->load('roles', 'permissions');
    }

    /**
     * Revoke a permission from a user
     */
    public function revokePermissionFromUser(User $user, string $permissionName): User
    {
        $user->revokePermissionTo($permissionName);

        return $user->load('roles', 'permissions');
    }

    /**
     * Get users query with common filters
     */
    public function getUsersQuery(array $filters = [])
    {
        $query = User::query()->with(['roles:id,name']);

        // Search by name or email
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if (! empty($filters['role'])) {
            $query->role($filters['role']);
        }

        // Order by
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query;
    }

    /**
     * Get employees query with common filters
     */
    public function getEmployeesQuery(User $user, array $filters = [])
    {
        $query = Employee::query()->visible($user)->with(['locations']);

        // Search functionality
        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        // Filter by active status
        if (isset($filters['is_active'])) {
            $query->where('is_active', (bool) $filters['is_active']);
        }

        return $query;
    }
}
