<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login and logout (FR: staff log in with username and password).
 * We wrote this small controller ourselves instead of installing a
 * package, so every step is easy to read and explain.
 */
class LoginController extends Controller
{
    /** GET /login — show the login form. */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /** POST /login — check the username and password. */
    public function login(Request $request): RedirectResponse
    {
        // 1) Both fields are required.
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // 2) Auth::attempt() finds the user by username, compares the hashed
        //    password, and logs the user in. We also require is_active = true,
        //    so a disabled account cannot log in.
        $credentials['is_active'] = true;

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'username' => 'Wrong username or password, or the account is disabled.',
            ]);
        }

        // 3) New session id after login (protects against session fixation).
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /** POST /logout */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
