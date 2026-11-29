<?php

namespace App\Models;

use App\Enums\Sexe;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enseignant extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'enseignants';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'user_id',
        'nom',
        'prenoms',
        'sexe',
        'telephone',
        'email',
        'specialite',
        'date_embauche',
        'actif',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sexe' => Sexe::class,
            'date_embauche' => 'date:Y-m-d',
            'actif' => 'boolean',
        ];
    }

    /**
     * Compte utilisateur rattaché à l'enseignant.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Affectations (matières/classes) de cet enseignant.
     *
     * @return HasMany<Affectation, $this>
     */
    public function affectations(): HasMany
    {
        return $this->hasMany(Affectation::class, 'enseignant_id');
    }

    /**
     * Classes dans lesquelles cet enseignant intervient via ses affectations.
     *
     * @return BelongsToMany<Classe, $this>
     */
    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(Classe::class, 'affectations', 'enseignant_id', 'classe_id')
            ->withPivot(['annee_scolaire_id', 'matiere_id'])
            ->withTimestamps();
    }

    /**
     * Classes dont cet enseignant est le professeur principal.
     *
     * @return HasMany<Classe, $this>
     */
    public function classesPrincipales(): HasMany
    {
        return $this->hasMany(Classe::class, 'professeur_principal_id');
    }
}
