<?php

namespace App\Http\Controllers\Web;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('username', $request->username)->first();

        if (!$user || !$user->password_hash || !Hash::check($request->password, $user->password_hash)) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }
        if (!$user->aktif) {
            return back()->withErrors(['username' => 'Akun nonaktif.'])->onlyInput('username');
        }
        if ($user->peran === Peran::Kurir) {
            return back()->withErrors(['username' => 'Kurir login melalui aplikasi Android.'])->onlyInput('username');
        }

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}