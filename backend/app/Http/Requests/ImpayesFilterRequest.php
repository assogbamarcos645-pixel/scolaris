<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImpayesFilterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'annee_scolaire_id' => ['nullable', 'integer', 'exists:annees_scolaires,id'],
            'classe_id' => ['nullable', 'integer', 'exists:classes,id'],
            'niveau_id' => ['nullable', 'integer', 'exists:niveaux,id'],
            'date' => ['nullable', 'date'],
        ];
    }
}
