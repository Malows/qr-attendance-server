<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Users\IndexRequest;
use App\Http\Requests\Users\Users\StoreRequest;
use App\Http\Requests\Users\Users\UpdateRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Services\Users\CreateUserAction;
use App\Services\Users\DeleteUserAction;
use App\Services\Users\ForceDeleteUserAction;
use App\Services\Users\ListUsersAction;
use App\Services\Users\RestoreUserAction;
use App\Services\Users\ShowUserDetailsAction;
use App\Services\Users\UpdateUserAction;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(IndexRequest $request, ListUsersAction $action)
    {
        $users = $action->execute($request->only(['search', 'role', 'sort_by', 'sort_order']));

        return response()->json(UserResource::collection($users)->resolve());
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreRequest $request, CreateUserAction $action)
    {
        $validated = $request->validated();

        $user = $action->execute($validated);

        return response()->json([
            'user' => (new UserResource($user))->resolve(),
            'message' => __('messages.user.created'),
        ], 201);
    }

    /**
     * Display the specified user.
     */
    public function show(Request $request, User $user, ShowUserDetailsAction $action)
    {
        $this->authorize('view', $user);

        return response()->json([
            'user' => (new UserResource($action->execute($user)))->resolve(),
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateRequest $request, User $user, UpdateUserAction $action)
    {
        $validated = $request->validated();

        $updatedUser = $action->execute($user, $validated);

        return response()->json([
            'user' => (new UserResource($updatedUser))->resolve(),
            'message' => __('messages.user.updated'),
        ]);
    }

    /**
     * Remove the specified user (soft delete).
     */
    public function destroy(Request $request, User $user, DeleteUserAction $action)
    {
        $this->authorize('delete', $user);

        $action->execute($user);

        return response()->json([
            'message' => __('messages.user.deleted'),
        ]);
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore(Request $request, int $id, RestoreUserAction $action)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorize('restore', $user);

        $restoredUser = $action->execute($user);

        return response()->json([
            'user' => (new UserResource($restoredUser))->resolve(),
            'message' => __('messages.user.restored'),
        ]);
    }

    /**
     * Permanently delete a user.
     */
    public function forceDestroy(Request $request, int $id, ForceDeleteUserAction $action)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $user);

        $action->execute($user);

        return response()->json([
            'message' => __('messages.user.permanently_deleted'),
        ]);
    }
}
