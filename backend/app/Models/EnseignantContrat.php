<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnseignantContrat extends Model
{
    use AppartientAEtablissement;

    protected $table = 'enseignant_contrats';

    protected $fillable = [
        'etablissement_id',
        'enseignant_id',
        'type_contrat',
        'salaire_mensuel_fcfa',
        'taux_horaire_fcfa',
        'date_debut',
        'date_fin',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'salaire_mensuel_fcfa' => 'integer',
            'taux_horaire_fcfa' => 'integer',
            'date_debut' => 'date:Y-m-d',
            'date_fin' => 'date:Y-m-d',
            'actif' => 'boolean',
        ];
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'enseignant_id');
    }
}
