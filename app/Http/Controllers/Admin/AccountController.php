<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAccountRequest;
use App\Services\Account\AdminAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly AdminAccountService $accountService,
    ) {}

    public function edit(Request $request): View
    {
        return view('account.edit', [
            'user' => $request->user(),
            'updateRoute' => route('admin.account.update'),
            'backRoute' => route('admin.dashboard'),
        ]);
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $this->accountService->updateProfile($request->user(), $request->validated());

        return redirect()
            ->route('admin.account.edit')
            ->with('success', 'Pengaturan akun berhasil diperbarui.');
    }
}
