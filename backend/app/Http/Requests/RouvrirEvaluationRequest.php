<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RouvrirEvaluationRequest extends FormRequest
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
            'motif' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motif.required' => 'Le motif est obligatoire pour rouvrir ou dépublier une évaluation.',
            'motif.min' => 'Le motif doit comporter au moins 3 caractères.',
            'motif.max' => 'Le motif ne doit pas dépasser 255 caractères.',
        ];
    }
}
