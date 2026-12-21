<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Support\TwoFactor;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'],
            'role' => 'singer',
            'is_active' => true,
        ]);

        return response()->json([
            'user' => $this->userPayload($user),
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string'],
            'code' => ['sometimes', 'nullable', 'string', 'max:32'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }

        if ($user->is_active && $user->two_factor_confirmed_at) {
            $code = trim((string) $request->input('code', ''));
            if ($code === '') {
                return response()->json(['message' => 'Enter the 6-digit code from your authenticator app.', 'two_factor_required' => true], 428);
            }
            if (! TwoFactor::verify($user, $code)) {
                throw ValidationException::withMessages(['code' => ['That code is not correct.']]);
            }
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'This account has been suspended.'], 403);
        }

        return response()->json([
            'user' => $this->userPayload($user),
            'token' => $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($request->exists('email')) {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        }
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:80'],
            'email' => ['sometimes', 'required', 'email', 'max:254', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required_with:password', 'current_password:sanctum'],
            'password' => ['sometimes', 'required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user->fill(collect($data)->only(['name', 'email'])->all());
        $passwordChanged = isset($data['password']);
        if ($passwordChanged) {
            $user->password = $data['password'];
        }
        $user->save();

        // After a password change, sign out every other device.
        if ($passwordChanged) {
            $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();
        }

        return response()->json(['user' => $this->userPayload($user)]);
    }

    private function userPayload(User $user): array
    {
        return $user->only(['id', 'name', 'email', 'role']) + ['two_factor_enabled' => (bool) $user->two_factor_confirmed_at];
    }
}
