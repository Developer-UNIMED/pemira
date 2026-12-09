<?php

namespace App\Http\Requests\Admin;

use App\Services\Voting\VoteResetService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResetVotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless((bool) config('pemira.vote_reset_enabled', false), 404);

        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'election_schedule_id' => ['required', 'integer', 'exists:election_schedules,id'],
            'scope' => [
                'required',
                'string',
                Rule::in([
                    VoteResetService::SCOPE_ALL,
                    VoteResetService::SCOPE_SEMA,
                    VoteResetService::SCOPE_SEMAF,
                ]),
            ],
            'password' => ['required', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'election_schedule_id.required' => 'Jadwal voting wajib dipilih.',
            'election_schedule_id.exists' => 'Jadwal voting yang dipilih tidak ditemukan.',
            'scope.required' => 'Cakupan reset suara wajib dipilih.',
            'scope.in' => 'Cakupan reset suara tidak valid.',
            'password.required' => 'Password akun Admin wajib dimasukkan untuk konfirmasi reset.',
            'password.current_password' => 'Password akun Admin tidak sesuai. Reset suara dibatalkan.',
        ];
    }
}
