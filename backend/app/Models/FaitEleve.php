<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FaitEleve extends Model
{
    use AppartientAEtablissement, SoftDeletes;

    protected $table = 'faits_eleves';

    public const TYPES = [
        'discipline',
        'felicitation',
        'pedagogique',
        'sante',
        'administratif',
    ];

    public const GRAVITES = [
        'info',
        'attention',
        'urgent',
    ];

    protected $fillable = [
        'etablissement_id',
        'eleve_id',
        'auteur_user_id',
        'date_fait',
        'type',
        'gravite',
        'titre',
        'description',
        'visible_parent',
    ];

    protected function casts(): array
    {
        return [
            'date_fait' => 'date:Y-m-d',
            'visible_parent' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_user_id');
    }
}
