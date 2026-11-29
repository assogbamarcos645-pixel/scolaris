<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBulletinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'appreciation_generale' => ['nullable', 'string', 'max:1000'],
            'decision' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'appreciation_generale.max' => 'L\'appréciation générale ne peut pas dépasser 1000 caractères.',
            'decision.max' => 'La décision ne peut pas dépasser 150 caractères.',
        ];
    }
}
