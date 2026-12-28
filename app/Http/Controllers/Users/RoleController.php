<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Roles\AssignPermissionsRequest;
use App\Http\Requests\Users\Roles\AssignRolesRequest;
use App\Http\Requests\Users\Roles\RevokePermissionsRequest;
use App\Http\Requests\Users\Roles\RevokeRolesRequest;
use App\Http\Requests\Users\Roles\SyncRolesRequest;
use App\Http\Requests\Users\Roles\ViewRolesRequest;
use App\Http\Resources\Permission\PermissionResource;
use App\Http\Resources\Role\RoleResource;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Services\Roles\AssignRoleAction;
use App\Services\Roles\GivePermissionAction;
use App\Services\Roles\ListPermissionsAction;
use App\Services\Roles\ListRolesAction;
use App\Services\Roles\RemoveRoleAction;
use App\Services\Roles\RevokePermissionAction;
use App\Services\Roles\SyncRolesAction;

class RoleController extends Controller
{
    /**
     * Display a listing of all roles.
     */
    public function index(ViewRolesRequest $request, ListRolesAction $action)
    {
        return response()->json(RoleResource::collection($action->execute())->resolve());
    }

    /**
     * Display a listing of all permissions.
     */
    public function permissions(ViewRolesRequest $request, ListPermissionsAction $action)
    {
        return response()->json(PermissionResource::collection($action->execute())->resolve());
    }

    /**
     * Assign a role to a user.
     */
    public function assignRole(AssignRolesRequest $request, User $user, AssignRoleAction $action)
    {
        $validated = $request->validated();

        $updatedUser = $action->execute($user, $validated['role']);

        return response()->json([
            'message' => __('messages.responses.role_assigned'),
            'user' => (new UserResource($updatedUser))->resolve(),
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
            'message' => __('messages.responses.role_removed'),
            'user' => (new UserResource($updatedUser))->resolve(),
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
            'message' => __('messages.responses.roles_synced'),
            'user' => (new UserResource($updatedUser))->resolve(),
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
            'message' => __('messages.responses.permission_granted'),
            'user' => (new UserResource($updatedUser))->resolve(),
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
            'message' => __('messages.responses.permission_revoked'),
            'user' => (new UserResource($updatedUser))->resolve(),
        ]);
    }
}
