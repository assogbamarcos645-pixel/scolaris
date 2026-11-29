<?php

namespace App\Models;

use App\Enums\TypeAbsence;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Absence extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'absences';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'eleve_id',
        'classe_id',
        'periode_id',
        'date',
        'type',
        'duree_minutes',
        'matiere_id',
        'justifiee',
        'motif',
        'saisi_par_user_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'type' => TypeAbsence::class,
            'duree_minutes' => 'integer',
            'justifiee' => 'boolean',
        ];
    }

    /**
     * Élève concerné.
     *
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * Classe dans laquelle l'absence a été constatée.
     *
     * @return BelongsTo<Classe, $this>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    /**
     * Période scolaire couvrant la date de l'absence.
     *
     * @return BelongsTo<Periode, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id');
    }

    /**
     * Matière concernée (optionnelle, si cours précis).
     *
     * @return BelongsTo<Matiere, $this>
     */
    public function matiere(): BelongsTo
    {
        return $this->belongsTo(Matiere::class, 'matiere_id');
    }

    /**
     * Utilisateur ayant saisi l'absence.
     *
     * @return BelongsTo<User, $this>
     */
    public function saisiPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'saisi_par_user_id');
    }
}
