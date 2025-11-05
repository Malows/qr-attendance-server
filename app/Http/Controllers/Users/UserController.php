<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\Users\IndexRequest;
use App\Http\Requests\Users\Users\StoreRequest;
use App\Http\Requests\Users\Users\UpdateRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of users.
     */
    public function index(IndexRequest $request)
    {
        $query = User::query();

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

        // Assign default supervisor role if no role specified
        if ($request->has('role')) {
            $user->assignRole($request->role);
        } else {
            $user->assignRole('supervisor');
        }

        return response()->json([
            'user' => $user->load('roles'),
            'message' => __('messages.user.created'),
        ], 201);
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        return response()->json([
            'user' => $user->load(['roles', 'permissions']),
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
            'user' => $user->load('roles'),
            'message' => __('messages.user.updated'),
        ]);
    }

    /**
     * Remove the specified user (soft delete).
     */
    public function destroy(User $user)
    {
        $user->delete();

        return response()->json([
            'message' => __('messages.user.deleted'),
        ]);
    }

    /**
     * Restore a soft-deleted user.
     */
    public function restore($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $user->restore();

        return response()->json([
            'user' => $user,
            'message' => __('messages.user.restored'),
        ]);
    }

    /**
     * Permanently delete a user.
     */
    public function forceDestroy($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $user->forceDelete();

        return response()->json([
            'message' => __('messages.user.permanently_deleted'),
        ]);
    }
}
