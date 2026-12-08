<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        // Cross-database compatible ordering (MySQL + SQLite)
        $demoUsers = User::orderByRaw("CASE role WHEN 'ADMIN' THEN 1 WHEN 'OPERATOR' THEN 2 WHEN 'CUSTOMER' THEN 3 ELSE 4 END")->get();
        return view('auth.login', compact('demoUsers'));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            AuditService::log($user, 'LOGIN', 'User', $user->id, null, null, "User {$user->email} logged in successfully");

            return redirect()->intended(route('dashboard'))
                ->with('success', __('messages.login_success'));
        }

        throw ValidationException::withMessages([
            'email' => __('messages.invalid_credentials'),
        ]);
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'CUSTOMER',
            'company_name' => $validated['company_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
        ]);

        Auth::login($user);
        AuditService::log($user, 'REGISTER', 'User', $user->id, null, null, "New customer account registered: {$user->email}");

        return redirect()->route('dashboard')->with('success', __('messages.login_success'));
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            AuditService::log($user, 'LOGOUT', 'User', $user->id, null, null, "User {$user->email} logged out");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', __('messages.logout_success'));
    }

    /**
     * End the active session and redirect to the login page so the user must re-authenticate
     * before entering another role (ADMIN, OPERATOR, or CUSTOMER).
     */
    public function switchAccount(Request $request)
    {
        $role = strtoupper((string) $request->input('role', ''));
        $emailMap = [
            'ADMIN' => 'admin@cargotrace.com',
            'OPERATOR' => 'operator@cargotrace.com',
            'CUSTOMER' => 'sultan@cargotrace.com',
        ];
        $targetEmail = $emailMap[$role] ?? null;

        $user = Auth::user();
        if ($user) {
            AuditService::log($user, 'LOGOUT', 'User', $user->id, null, null, "User {$user->email} logged out to switch account");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login', $targetEmail ? ['email' => $targetEmail] : [])
            ->with('success', __('messages.switch_requires_login', ['role' => $role ?: 'USER']));
    }
}
