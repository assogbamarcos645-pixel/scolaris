<?php

namespace App\Models;

use App\Enums\StatutInscription;
use App\Enums\TypeInscription;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inscription extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'inscriptions';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'eleve_id',
        'classe_id',
        'annee_scolaire_id',
        'type',
        'statut',
        'date_inscription',
        'observations',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TypeInscription::class,
            'statut' => StatutInscription::class,
            'date_inscription' => 'date:Y-m-d',
        ];
    }

    /**
     * Élève inscrit.
     *
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * Classe de l'inscription.
     *
     * @return BelongsTo<Classe, $this>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    /**
     * Année scolaire de l'inscription.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Vérifie s'il existe déjà des notes liées à cette inscription (évaluations de la classe/année).
     */
    public function aDesDonneesLiees(): bool
    {
        return Note::where('eleve_id', $this->eleve_id)
            ->whereHas('evaluation', function ($query): void {
                $query->withoutGlobalScopes()
                    ->where('classe_id', $this->classe_id)
                    ->where('annee_scolaire_id', $this->annee_scolaire_id);
            })
            ->exists();
    }
}
