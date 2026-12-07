<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FacultyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $facultyId = $this->route('faculty');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('faculties', 'code')->ignore($facultyId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'nim_prefix' => [
                'nullable',
                'string',
                'max:10',
                Rule::unique('faculties', 'nim_prefix')->ignore($facultyId),
            ],
        ];
    }
}
