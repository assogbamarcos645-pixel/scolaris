<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointageHeure extends Model
{
    use AppartientAEtablissement;

    protected $table = 'pointages_heures';

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'enseignant_id',
        'classe_id',
        'matiere_id',
        'date_cours',
        'heures',
        'statut',
        'observation',
        'valide_par_user_id',
    ];

    protected function casts(): array
    {
        return [
            'date_cours' => 'date:Y-m-d',
            'heures' => 'float',
        ];
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'enseignant_id');
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }
}
