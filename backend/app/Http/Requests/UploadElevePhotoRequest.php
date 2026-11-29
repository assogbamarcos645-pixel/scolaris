<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadElevePhotoRequest extends FormRequest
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
            'photo' => [
                'required',
                'file',
                'image',
                'mimes:jpeg,png,jpg',
                'max:2048', // 2 Mo max
            ],
        ];
    }

    /**
     * Custom messages for validation errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Le fichier photo est obligatoire.',
            'photo.image' => 'Le fichier doit être une image valide.',
            'photo.mimes' => 'La photo doit être au format JPG ou PNG.',
            'photo.max' => 'La taille de la photo ne peut pas dépasser 2 Mo.',
        ];
    }
}
