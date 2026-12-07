<?php

namespace App\Http\Controllers\Auth;

use App\DTOs\KeycloakUser;
use App\Exceptions\VotingException;
use App\Http\Controllers\Controller;
use App\Services\Auth\KeycloakAuthService;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class KeycloakAuthController extends Controller
{
    public function __construct(
        private readonly KeycloakAuthService $keycloakAuth,
    ) {}

    public function redirect(): RedirectResponse
    {
        return Socialite::driver('keycloak')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $socialiteUser = Socialite::driver('keycloak')->user();
            $kcUser = KeycloakUser::fromSocialiteUser($socialiteUser);
            $user = $this->keycloakAuth->handleCallback($kcUser);

            return redirect()->intended(route($user->role->dashboardRoute()));
        } catch (VotingException $e) {
            return redirect()
                ->route('login')
                ->with('error', $e->getMessage());
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->with('error', 'Gagal memproses autentikasi SSO UNIMED. Silakan coba lagi.');
        }
    }
}
