<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(User::latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:Admin,Recruiter,Author'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'role' => $data['role'],
            'is_active' => true,
            'password' => Hash::make('ChangeMe123!'),
        ]);

        // Sync Spatie role so permission checks work immediately
        $user->syncRoles([$data['role']]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'admin.user.created',
            'meta'    => ['target_user_id' => $user->id],
        ]);

        return response()->json($user, 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'in:Admin,Recruiter,Author'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user->update($data);
        // Keep Spatie role in sync when role column changes
        if (!empty($data['role'])) {
            $user->syncRoles([$data['role']]);
        }


        AuditLog::create([
            'user_id' => $request->user()->id,
            'action'  => 'admin.user.updated',
            'meta'    => ['target_user_id' => $user->id, 'changes' => $data],
        ]);

        return response()->json($user);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $id = $user->id;
        $user->delete();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => 'admin.user.deleted',
            'meta' => ['target_user_id' => $id],
        ]);

        return response()->json(['message' => 'User deleted.']);
    }
}
