<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected string $redirectTo = '/admin/dashboard';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function username(): string
    {
        return 'username';
    }

    protected function authenticated(Request $request, $user)
    {
        if (!$user->isAdmin()) {
            return redirect()->route('attendance.kiosk')
                ->with('success', 'Login berhasil. Akun pengguna tidak memiliki akses ke panel admin.');
        }

        return null;
    }
}
