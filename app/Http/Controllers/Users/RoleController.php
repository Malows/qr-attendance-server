<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Roles\AssignPermissionsRequest;
use App\Http\Requests\Users\Roles\AssignRolesRequest;
use App\Http\Requests\Users\Roles\RevokePermissionsRequest;
use App\Http\Requests\Users\Roles\RevokeRolesRequest;
use App\Http\Requests\Users\Roles\SyncRolesRequest;
use App\Http\Requests\Users\Roles\ViewRolesRequest;
use App\Models\User;
use App\Services\RoleCatalogService;
use App\Services\Roles\AssignRoleAction;
use App\Services\Roles\GivePermissionAction;
use App\Services\Roles\RemoveRoleAction;
use App\Services\Roles\RevokePermissionAction;
use App\Services\Roles\SyncRolesAction;

class RoleController extends Controller
{
    public function __construct(
        private RoleCatalogService $roleCatalogService
    ) {}

    /**
     * Display a listing of all roles.
     */
    public function index(ViewRolesRequest $request)
    {
        $roles = $this->roleCatalogService->getRoles();

        return response()->json($roles);
    }

    /**
     * Display a listing of all permissions.
     */
    public function permissions(ViewRolesRequest $request)
    {
        $permissions = $this->roleCatalogService->getPermissions();

        return response()->json($permissions);
    }

    /**
     * Assign a role to a user.
     */
    public function assignRole(AssignRolesRequest $request, User $user, AssignRoleAction $action)
    {
        $validated = $request->validated();

        $updatedUser = $action->execute($user, $validated['role']);

        return response()->json([
            'message' => 'Role assigned successfully',
            'user' => $updatedUser,
        ]);
    }

    /**
     * Remove a role from a user.
     */
    public function removeRole(RevokeRolesRequest $request, User $user, RemoveRoleAction $action)
    {
        $validated = $request->validated();

        $updatedUser = $action->execute($user, $validated['role']);

        return response()->json([
            'message' => 'Role removed successfully',
            'user' => $updatedUser,
        ]);
    }

    /**
     * Sync roles for a user (replace all roles).
     */
    public function syncRoles(SyncRolesRequest $request, User $user, SyncRolesAction $action)
    {
        $validated = $request->validated();

        $updatedUser = $action->execute($user, $validated['roles']);

        return response()->json([
            'message' => 'Roles synced successfully',
            'user' => $updatedUser,
        ]);
    }

    /**
     * Give a specific permission to a user.
     */
    public function givePermission(AssignPermissionsRequest $request, User $user, GivePermissionAction $action)
    {
        $validated = $request->validated();

        $updatedUser = $action->execute($user, $validated['permission']);

        return response()->json([
            'message' => 'Permission granted successfully',
            'user' => $updatedUser,
        ]);
    }

    /**
     * Revoke a specific permission from a user.
     */
    public function revokePermission(RevokePermissionsRequest $request, User $user, RevokePermissionAction $action)
    {
        $validated = $request->validated();

        $updatedUser = $action->execute($user, $validated['permission']);

        return response()->json([
            'message' => 'Permission revoked successfully',
            'user' => $updatedUser,
        ]);
    }
}
