<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Circulaire extends Model
{
    use AppartientAEtablissement, SoftDeletes;

    protected $table = 'circulaires';

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'auteur_user_id',
        'cible',
        'classe_id',
        'titre',
        'contenu',
        'priorite',
        'publie_le',
    ];

    protected function casts(): array
    {
        return [
            'publie_le' => 'datetime',
        ];
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_user_id');
    }

    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }
}
