<?php

namespace App\Models;

use App\Enums\TypeEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Etablissement extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nom',
        'type',
        'code',
        'adresse',
        'telephone',
        'email',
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
            'type' => TypeEtablissement::class,
            'actif' => 'boolean',
        ];
    }

    /**
     * Utilisateurs rattachés à cet établissement.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Années scolaires rattachées à cet établissement.
     *
     * @return HasMany<AnneeScolaire, $this>
     */
    public function anneesScolaires(): HasMany
    {
        return $this->hasMany(AnneeScolaire::class, 'etablissement_id');
    }
}
