<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Users\IndexRequest;
use App\Http\Requests\Users\Users\StoreRequest;
use App\Http\Requests\Users\Users\UpdateRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(IndexRequest $request)
    {
        $query = User::query()->with(['roles:id,name']);

        // Search by name or email
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by role
        if ($request->has('role')) {
            $query->role($request->role, 'api');
        }

        // Order by
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        return response()->json($query->get());
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreRequest $request)
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'force_password_change' => $validated['force_password_change'] ?? false,
            'email_verified_at' => now(),
        ]);

        // Set guard for role operations
        $roleName = $request->input('role', 'supervisor');
        $user->assignRole(Role::findByName($roleName, 'api'));

        return response()->json([
            'user' => $user->load('roles:id,name'),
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

        $user->fill($validated);

        if (isset($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return response()->json([
            'user' => $user->load('roles:id,name'),
            'message' => __('messages.user.updated'),
        ]);
    }

    /**
     * Remove the specified user (soft delete).
     */
    public function destroy(Request $request, User $user)
    {
        $this->authorize('delete', $user);

        $user->delete();

        return response()->json([
            'message' => __('messages.user.deleted'),
        ]);
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore(Request $request, $id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorize('restore', $user);

        $user->restore();

        return response()->json([
            'user' => $user,
            'message' => __('messages.user.restored'),
        ]);
    }

    /**
     * Permanently delete a user.
     */
    public function forceDestroy(Request $request, $id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $user);

        $user->forceDelete();

        return response()->json([
            'message' => __('messages.user.permanently_deleted'),
        ]);
    }
}
