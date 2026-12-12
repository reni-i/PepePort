<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function __construct(
        private readonly bool $isTwoFactor = false,
    ) {}

    /**
     * Redirect pengguna setelah autentikasi berhasil berdasarkan role.
     *
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return $this->isTwoFactor
                ? new JsonResponse('', 204)
                : new JsonResponse(['two_factor' => false]);
        }

        $user = $request->user();
        $defaultTarget = $user instanceof User && $user->isAdmin()
            ? route('admin.dashboard', absolute: false)
            : Fortify::redirects('login');

        return redirect()->intended($defaultTarget);
    }
}
