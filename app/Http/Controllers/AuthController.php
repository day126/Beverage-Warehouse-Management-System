<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifier = mb_strtolower(trim($validated['email']));
        $email = $identifier === 'admin' ? 'admin@warehouse.com' : $identifier;

        if ($identifier !== 'admin' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors([
                'email' => 'Masukkan username atau alamat email yang valid.',
            ])->onlyInput('email');
        }

        $credentials = ['email' => $email, 'password' => $validated['password']];

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended('/');
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
