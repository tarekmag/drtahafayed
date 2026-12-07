<?php

namespace App\Http\Controllers\Desk;

use App\Enums\DeskLanding;
use App\Http\Controllers\Controller;
use App\Support\Authorization\Permissions;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/desk';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    public function showLoginForm()
    {
        return view('desk.login');
    }

    protected function authenticated(Request $request, $user)
    {
        if (! $user->can(Permissions::DeskAccess)) {
            $this->guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'هذا الحساب غير مصرح له بلوحة العيادات.',
            ]);
        }

        return redirect()->route(DeskLanding::for($user)->routeName());
    }

    public function logout(Request $request)
    {
        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('desk.login');
    }
}
