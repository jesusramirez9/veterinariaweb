<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse as PasskeyLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Después de ingresar con una passkey: misma redirección que el login con contraseña.
 */
class PasskeyLoginResponse implements PasskeyLoginResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $redirect = redirect()->intended(LoginResponse::home($request));

        return $request->wantsJson()
            ? new JsonResponse(['redirect' => $redirect->getTargetUrl()])
            : $redirect;
    }
}
