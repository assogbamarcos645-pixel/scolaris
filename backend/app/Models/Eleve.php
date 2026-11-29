<?php

namespace App\Models;

use App\Enums\Sexe;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Eleve extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'eleves';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'matricule',
        'nom',
        'prenoms',
        'sexe',
        'date_naissance',
        'lieu_naissance',
        'adresse',
        'photo_path',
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
            'date_naissance' => 'date:Y-m-d',
        ];
    }

    /**
     * Parents ou tuteurs liés à cet élève.
     *
     * @return BelongsToMany<ParentEleve, $this>
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(ParentEleve::class, 'eleve_parent', 'eleve_id', 'parent_id')
            ->withPivot(['lien', 'est_contact_principal'])
            ->withTimestamps();
    }
}
