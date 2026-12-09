<?php

namespace App\Http\Requests\Admin;

use App\Services\Auth\StudentLoginAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentLoginAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless((bool) config('pemira.student_login_menu_enabled', false), 404);

        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', 'string', Rule::in(StudentLoginAccessService::validModes())],
            'allow_upcoming' => ['nullable', 'boolean'],
            'closed_message' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mode.required' => 'Mode akses login mahasiswa wajib dipilih.',
            'mode.in' => 'Mode akses login mahasiswa tidak valid.',
            'closed_message.max' => 'Pesan penutupan maksimal 255 karakter.',
        ];
    }
}
