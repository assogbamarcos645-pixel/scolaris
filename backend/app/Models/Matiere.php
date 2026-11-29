<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Matiere extends Model
{
    use AppartientAEtablissement, HasFactory;

    protected $table = 'matieres';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'libelle',
        'code',
    ];

    /**
     * Niveaux auxquels cette matière est rattachée avec son coefficient.
     *
     * @return BelongsToMany<Niveau, $this>
     */
    public function niveaux(): BelongsToMany
    {
        return $this->belongsToMany(Niveau::class, 'matiere_niveau')
            ->withPivot('coefficient')
            ->withTimestamps();
    }

    /**
     * Indique si la matière est déjà rattachée à au moins un niveau.
     */
    public function estUtilisee(): bool
    {
        return $this->niveaux()->exists();
    }
}
