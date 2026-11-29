<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Echeance extends Model
{
    use AppartientAEtablissement, HasFactory;

    protected $table = 'echeances';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'frais_id',
        'libelle',
        'montant',
        'date_limite',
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
            'montant' => 'integer',
            'date_limite' => 'date:Y-m-d',
            'ordre' => 'integer',
        ];
    }

    /**
     * Frais parent de l'échéance.
     *
     * @return BelongsTo<Frais, $this>
     */
    public function frais(): BelongsTo
    {
        return $this->belongsTo(Frais::class, 'frais_id');
    }
}
