<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Niveau extends Model
{
    use AppartientAEtablissement, HasFactory;

    protected $table = 'niveaux';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'libelle',
        'ordre',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordre' => 'integer',
        ];
    }

    /**
     * Classes rattachées à ce niveau.
     *
     * @return HasMany<Classe, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(Classe::class, 'niveau_id');
    }

    /**
     * Matières enseignées dans ce niveau avec leur coefficient sur la table pivot.
     *
     * @return BelongsToMany<Matiere, $this>
     */
    public function matieres(): BelongsToMany
    {
        return $this->belongsToMany(Matiere::class, 'matiere_niveau')
            ->withPivot(['coefficient', 'serie'])
            ->withTimestamps();
    }

    /**
     * Indique si le niveau est déjà utilisé par des classes (actives ou archivées) ou rattaché à des matières.
     */
    public function estUtilise(): bool
    {
        return $this->classes()->withTrashed()->exists()
            || $this->matieres()->exists();
    }
}
