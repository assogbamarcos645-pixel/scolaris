<?php

namespace App\Models;

use App\Enums\StatutDocument;
use App\Enums\TypeDocument;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'documents';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'eleve_id',
        'annee_scolaire_id',
        'type',
        'numero',
        'token_verification',
        'statut',
        'emis_par',
        'emis_le',
        'revoque_le',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TypeDocument::class,
            'statut' => StatutDocument::class,
            'emis_le' => 'datetime',
            'revoque_le' => 'datetime',
        ];
    }

    /**
     * Élève concerné par le document.
     *
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * Année scolaire du document.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Utilisateur ayant émis le document.
     *
     * @return BelongsTo<User, $this>
     */
    public function emisPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emis_par');
    }
}
