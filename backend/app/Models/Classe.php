<?php

namespace App\Models;

use App\Enums\StatutInscription;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Classe extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'classes';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'niveau_id',
        'serie',
        'libelle',
        'effectif_max',
        'professeur_principal_id',
        'est_classe_examen',
        'edt_verrouille',
        'edt_verrouille_le',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effectif_max' => 'integer',
            'est_classe_examen' => 'boolean',
            'edt_verrouille' => 'boolean',
            'edt_verrouille_le' => 'datetime',
        ];
    }

    /**
     * Année scolaire à laquelle appartient la classe.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Niveau scolaire de la classe.
     *
     * @return BelongsTo<Niveau, $this>
     */
    public function niveau(): BelongsTo
    {
        return $this->belongsTo(Niveau::class, 'niveau_id');
    }

    /**
     * Professeur principal (titulaire) de la classe.
     *
     * @return BelongsTo<Enseignant, $this>
     */
    public function professeurPrincipal(): BelongsTo
    {
        return $this->belongsTo(Enseignant::class, 'professeur_principal_id');
    }

    /**
     * Affectations d'enseignants dans cette classe.
     *
     * @return HasMany<Affectation, $this>
     */
    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'classe_id');
    }

    /**
     * Inscriptions dans cette classe.
     *
     * @return HasMany<Inscription, $this>
     */
    public function inscriptions(): HasMany
    {
        return $this->hasMany(Inscription::class, 'classe_id');
    }

    /**
     * Inscriptions actives dans cette classe.
     *
     * @return HasMany<Inscription, $this>
     */
    public function inscriptionsActives(): HasMany
    {
        return $this->hasMany(Inscription::class, 'classe_id')
            ->where('statut', StatutInscription::ACTIVE->value);
    }

    /**
     * Effectif actuel (nombre d'inscriptions actives) de la classe.
     */
    public function getEffectifAttribute(): int
    {
        if (array_key_exists('inscriptions_actives_count', $this->attributes)) {
            return (int) $this->attributes['inscriptions_actives_count'];
        }

        return $this->inscriptionsActives()->count();
    }
}
