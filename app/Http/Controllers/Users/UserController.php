<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Users\IndexRequest;
use App\Http\Requests\Users\Users\StoreRequest;
use App\Http\Requests\Users\Users\UpdateRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private UserService $userService
    ) {}

    /**
     * Display a listing of users.
     */
    public function index(IndexRequest $request)
    {
        $query = $this->userService->getUsersQuery($request->only(['search', 'role', 'sort_by', 'sort_order']));

        return response()->json($query->get());
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreRequest $request)
    {
        $validated = $request->validated();

        $user = $this->userService->createUser($validated);

        return response()->json([
            'user' => $user,
            'message' => __('messages.user.created'),
        ], 201);
    }

    /**
     * Display the specified user.
     */
    public function show(Request $request, User $user)
    {
        $this->authorize('view', $user);

        return response()->json([
            'user' => $user->load(['roles:id,name', 'permissions:id,name']),
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(UpdateRequest $request, User $user)
    {
        $validated = $request->validated();

        $updatedUser = $this->userService->updateUser($user, $validated);

        return response()->json([
            'user' => $updatedUser,
            'message' => __('messages.user.updated'),
        ]);
    }

    /**
     * Remove the specified user (soft delete).
     */
    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        $this->userService->deleteUser($user);

        return response()->json([
            'message' => __('messages.user.deleted'),
        ]);
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore(Request $request, int $id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorize('restore', $user);

        $this->userService->restoreUser($id);

        return response()->json([
            'user' => $user,
            'message' => __('messages.user.restored'),
        ]);
    }

    /**
     * Permanently delete a user.
     */
    public function forceDestroy(Request $request, int $id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $user);

        $this->userService->forceDeleteUser($id);

        return response()->json([
            'message' => __('messages.user.permanently_deleted'),
        ]);
    }
}
