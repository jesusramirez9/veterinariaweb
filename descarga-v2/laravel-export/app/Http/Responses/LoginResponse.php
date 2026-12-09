<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function toResponse($request)
    {
        $home = $request->user()->esPersonal() ? route('admin.dashboard') : route('cuenta.resumen');

        return $request->wantsJson() ? response()->json(['two_factor' => false]) : redirect()->intended($home);
    }
}
