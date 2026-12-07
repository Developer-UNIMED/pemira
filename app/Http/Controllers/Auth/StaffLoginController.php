<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StaffLoginRequest;
use App\Services\Auth\KeycloakAuthService;
use App\Services\Auth\StaffAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffLoginController extends Controller
{
    public function __construct(
        private readonly StaffAuthService $staffAuth,
        private readonly KeycloakAuthService $keycloakAuth,
    ) {}

    public function showStudentLoginForm(): View
    {
        return view('auth.login');
    }

    public function showAdministratorLoginForm(): View
    {
        return view('auth.administrator');
    }

    public function authenticate(StaffLoginRequest $request): RedirectResponse
    {
        $user = $this->staffAuth->login(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->boolean('remember'),
        );

        return redirect()->intended(route($user->role->dashboardRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $isMahasiswa = $request->user()?->isMahasiswa() ?? false;

        $this->staffAuth->logout($request);

        if ($isMahasiswa) {
            return redirect()->away($this->keycloakAuth->getLogoutRedirectUrl());
        }

        return redirect()->route('administrator.login');
    }
}
