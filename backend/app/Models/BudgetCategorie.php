<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;

class BudgetCategorie extends Model
{
    use AppartientAEtablissement;

    protected $table = 'budgets_categories';

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'categorie',
        'montant_prevu_fcfa',
    ];

    protected function casts(): array
    {
        return [
            'montant_prevu_fcfa' => 'integer',
        ];
    }
}
