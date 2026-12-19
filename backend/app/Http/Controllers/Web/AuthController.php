<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function loginForm(): View
    {
        return view('auth.login');
    }

    public function registerForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user = User::create([
            'name' => trim($data['name']),
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'singer',
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', 'Your account is ready.');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string'],
        ]);

        $pending = User::where('email', $data['email'])->first();
        if ($pending && $pending->is_active && $pending->two_factor_confirmed_at && Hash::check($data['password'], $pending->password)) {
            $request->session()->put([
                'two_factor.id' => $pending->id,
                'two_factor.at' => now()->timestamp,
                'two_factor.remember' => $request->boolean('remember'),
                'two_factor.tries' => 0,
            ]);

            return redirect()->route('two-factor.challenge');
        }

        if (! Auth::attempt($data, $request->boolean('remember')) || ! $request->user()->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'The provided credentials are incorrect.']);
        }

        $request->session()->regenerate();

        // Admins land on the admin dashboard, everyone else on the song library.
        if ($request->user()->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function account(): View
    {
        return view('account');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $data = $request->validate(['avatar' => ['required', 'string', 'max:400000']]);

        $bin = null;
        if (preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $data['avatar'], $m)) {
            $bin = base64_decode($m[1], true);
        }
        $info = $bin ? @getimagesizefromstring($bin) : false;
        if (! $info || $info[2] !== IMAGETYPE_JPEG) {
            throw ValidationException::withMessages(['avatar' => 'Please choose a JPG, PNG or WEBP image.']);
        }

        $request->user()->forceFill(['avatar_url' => $data['avatar']])->save();

        return back()->with('status', 'Profile photo updated.');
    }

    public function removeAvatar(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['avatar_url' => null])->save();

        return back()->with('status', 'Profile photo removed.');
    }

    public function updateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required_with:password', 'current_password'],
            'password' => ['nullable', 'string', Password::defaults(), 'confirmed'],
        ]);

        $user->name = trim($data['name']);
        $user->email = $data['email'];
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('status', 'Account details updated.');
    }
}
