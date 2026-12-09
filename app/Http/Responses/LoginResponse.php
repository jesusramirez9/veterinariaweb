<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Después de ingresar (contraseña o 2FA): el personal va a /admin y los clientes a /cuenta.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false])
            : redirect()->intended(static::home($request));
    }

    /**
     * Ruta de inicio según el tipo de usuario.
     */
    public static function home(Request $request): string
    {
        return $request->user()?->esPersonal() ? route('admin.dashboard') : route('cuenta.resumen');
    }
}
