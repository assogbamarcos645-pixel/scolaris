<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Remise extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'remises';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'eleve_id',
        'annee_scolaire_id',
        'frais_id',
        'montant',
        'motif',
        'accordee_par_user_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'montant' => 'integer',
        ];
    }

    /**
     * Élève bénéficiaire de la remise.
     *
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * Année scolaire concernée.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Frais concerné (null = remise globale sur la scolarité de l'année).
     *
     * @return BelongsTo<Frais, $this>
     */
    public function frais(): BelongsTo
    {
        return $this->belongsTo(Frais::class, 'frais_id');
    }

    /**
     * Utilisateur ayant accordé la remise.
     *
     * @return BelongsTo<User, $this>
     */
    public function accordeePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accordee_par_user_id');
    }
}
