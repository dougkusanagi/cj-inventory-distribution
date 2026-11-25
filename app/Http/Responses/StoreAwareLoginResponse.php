<?php

namespace App\Http\Responses;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Passkeys\Contracts\PasskeyLoginResponse;
use Symfony\Component\HttpFoundation\Response;

class StoreAwareLoginResponse implements LoginResponse, PasskeyLoginResponse, TwoFactorLoginResponse
{
    public function toResponse($request): Response
    {
        /** @var Request $request */
        if ($request->user()?->role === UserRole::Store) {
            $request->session()->forget('url.intended');

            return $request->wantsJson()
                ? response()->json(['redirect' => route('home'), 'two_factor' => false])
                : to_route('home');
        }

        if ($request->routeIs('passkey.login')) {
            return (new \Laravel\Passkeys\Http\Responses\PasskeyLoginResponse)->toResponse($request);
        }

        if ($request->routeIs('two-factor.login.store')) {
            return (new \Laravel\Fortify\Http\Responses\TwoFactorLoginResponse)->toResponse($request);
        }

        return (new \Laravel\Fortify\Http\Responses\LoginResponse)->toResponse($request);
    }
}
