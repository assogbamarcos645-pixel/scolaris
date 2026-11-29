<?php

namespace App\Models;

use App\Enums\StatutEvaluation;
use App\Enums\TypeEvaluation;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Evaluation extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'evaluations';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'periode_id',
        'session_examen_blanc_id',
        'classe_id',
        'matiere_id',
        'enseignant_id',
        'type',
        'titre',
        'date_evaluation',
        'bareme',
        'statut',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TypeEvaluation::class,
            'statut' => StatutEvaluation::class,
            'date_evaluation' => 'date:Y-m-d',
            'bareme' => 'float',
        ];
    }

    /**
     * Année scolaire de l'évaluation.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Période (semestre/trimestre) de l'évaluation.
     *
     * @return BelongsTo<Periode, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id');
    }

    /**
     * Session d'examen blanc (si applicable).
     *
     * @return BelongsTo<SessionExamenBlanc, $this>
     */
    public function sessionExamenBlanc(): BelongsTo
    {
        return $this->belongsTo(SessionExamenBlanc::class, 'session_examen_blanc_id');
    }

    /**
     * Classe évaluée.
     *
     * @return BelongsTo<Classe, $this>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    /**
     * Matière évaluée.
     *
     * @return BelongsTo<Matiere, $this>
     */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }

    /**
     * Enseignant responsable de l'évaluation.
     *
     * @return BelongsTo<Enseignant, $this>
     */
    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'enseignant_id');
    }

    /**
     * Notes saisies pour cette évaluation.
     *
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class, 'evaluation_id');
    }
}
