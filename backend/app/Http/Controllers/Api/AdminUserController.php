<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => User::query()->orderBy('name')->paginate(50)->through(
                fn (User $user) => $user->only(['id', 'name', 'email', 'role', 'is_active', 'created_at'])
            ),
        ]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        if ($request->user()->is($user)) {
            return response()->json(['message' => 'You cannot suspend your own account.'], 422);
        }

        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update(['is_active' => $data['is_active']]);

        if (! $user->is_active) {
            $user->tokens()->delete();
        }

        return response()->json(['data' => $user->only(['id', 'name', 'email', 'role', 'is_active'])]);
    }
}
