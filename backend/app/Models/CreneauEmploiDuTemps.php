<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CreneauEmploiDuTemps extends Model
{
    use AppartientAEtablissement, SoftDeletes;

    protected $table = 'creneaux_emploi_du_temps';

    public const JOURS = [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
    ];

    public const TYPE_REGULIER = 'regulier';
    public const TYPE_RATTRAPAGE = 'rattrapage';
    public const TYPE_OCCASIONNEL = 'occasionnel';

    public const TYPES_SEANCE = [
        self::TYPE_REGULIER,
        self::TYPE_RATTRAPAGE,
        self::TYPE_OCCASIONNEL,
    ];

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'classe_id',
        'matiere_id',
        'enseignant_id',
        'jour_semaine',
        'heure_debut',
        'heure_fin',
        'salle',
        'type_seance',
        'date_specifique',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'jour_semaine' => 'integer',
            'date_specifique' => 'date',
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
