<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CahierTexte extends Model
{
    use AppartientAEtablissement, SoftDeletes;

    protected $table = 'cahiers_texte';

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'classe_id',
        'matiere_id',
        'enseignant_id',
        'date_seance',
        'titre',
        'contenu',
        'devoirs',
        'date_limite_devoir',
        'publie',
    ];

    protected function casts(): array
    {
        return [
            'date_seance' => 'date:Y-m-d',
            'date_limite_devoir' => 'date:Y-m-d',
            'publie' => 'boolean',
        ];
    }

    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'enseignant_id');
    }
}
