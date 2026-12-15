<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Depense extends Model
{
    use AppartientAEtablissement, SoftDeletes;

    protected $table = 'depenses';

    public const CATEGORIES = [
        'salaires' => 'Salaires & Vacations',
        'electricite_eau' => 'Électricité (SBEE) & Eau (SONEB)',
        'fournitures' => 'Fournitures & Pédagogie',
        'maintenance' => 'Entretien & Maintenance',
        'loyer' => 'Loyer & Infrastructure',
        'autre' => 'Autres charges',
    ];

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'categorie',
        'libelle',
        'montant_fcfa',
        'date_depense',
        'mode_reglement',
        'beneficiaire',
        'reference',
        'saisi_par_user_id',
    ];

    protected function casts(): array
    {
        return [
            'montant_fcfa' => 'integer',
            'date_depense' => 'date:Y-m-d',
        ];
    }
}
