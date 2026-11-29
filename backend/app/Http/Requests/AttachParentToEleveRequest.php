<?php

namespace App\Http\Requests;

use App\Enums\LienParente;
use App\Models\Eleve;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttachParentToEleveRequest extends FormRequest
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
        $eleve = $this->route('eleve');
        $etablissementId = $eleve instanceof Eleve
            ? $eleve->etablissement_id
            : $this->user()?->etablissement_id;

        return [
            'parent_id' => [
                'required',
                'integer',
                Rule::exists('parents', 'id')->where(
                    fn ($query) => $query
                        ->where('etablissement_id', $etablissementId)
                        ->whereNull('deleted_at')
                ),
            ],
            'lien' => ['required', 'string', Rule::enum(LienParente::class)],
            'est_contact_principal' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent_id.required' => 'L\'identifiant du parent est obligatoire.',
            'parent_id.integer' => 'L\'identifiant du parent doit être un entier.',
            'parent_id.exists' => 'Le parent sélectionné est introuvable dans cet établissement.',
            'lien.required' => 'Le lien de parenté est obligatoire.',
            'lien.enum' => 'Le lien de parenté doit être l\'une des valeurs suivantes : pere, mere, tuteur, autre.',
            'est_contact_principal.boolean' => 'Le champ est_contact_principal doit être un booléen.',
        ];
    }
}
