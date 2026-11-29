<?php

namespace App\Models;

use App\Enums\TypeFrais;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Frais extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'frais';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'niveau_id',
        'libelle',
        'type',
        'montant',
        'obligatoire',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TypeFrais::class,
            'montant' => 'integer',
            'obligatoire' => 'boolean',
        ];
    }

    /**
     * Année scolaire du frais.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Niveau concerné (null = applicable à tous les niveaux de l'établissement).
     *
     * @return BelongsTo<Niveau, $this>
     */
    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class, 'niveau_id');
    }

    /**
     * Échéances associées à ce frais.
     *
     * @return HasMany<Echeance, $this>
     */
    public function echeances(): HasMany
    {
        return $this->hasMany(Echeance::class, 'frais_id')->orderBy('ordre');
    }

    /**
     * Remises accordées sur ce frais spécifique.
     *
     * @return HasMany<Remise, $this>
     */
    public function remises(): HasMany
    {
        return $this->hasMany(Remise::class, 'frais_id');
    }

    /**
     * Vérifie s'il existe déjà des paiements enregistrés pour ce frais.
     * (Prévu pour la phase 7b : retourne false pour l'instant).
     */
    public function aDesPaiements(): bool
    {
        // Sera branché sur la table paiements en 7b
        return false;
    }
}
