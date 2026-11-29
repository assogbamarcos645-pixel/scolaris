<?php

namespace App\Models;

use App\Enums\StatutBulletin;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bulletin extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'bulletins';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'eleve_id',
        'classe_id',
        'periode_id',
        'snapshot',
        'appreciation_generale',
        'decision',
        'statut',
        'valide_par',
        'publie_le',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'statut' => StatutBulletin::class,
            'publie_le' => 'datetime',
        ];
    }

    /**
     * Année scolaire du bulletin.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Élève concerné par le bulletin.
     *
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * Classe de l'élève.
     *
     * @return BelongsTo<Classe, $this>
     */
    public function classe(): BelongsTo
    {
        return $this->belongsTo(Classe::class, 'classe_id');
    }

    /**
     * Période scolaire (null pour les bulletins annuels).
     *
     * @return BelongsTo<Periode, $this>
     */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id');
    }

    /**
     * Utilisateur ayant validé le bulletin.
     *
     * @return BelongsTo<User, $this>
     */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    /**
     * Historique des changements de statut et motifs de réouverture.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<BulletinHistorique, $this>
     */
    public function historiques(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BulletinHistorique::class, 'bulletin_id');
    }

    /**
     * Détermine si le bulletin est annuel.
     */
    public function estAnnuel(): bool
    {
        return $this->periode_id === null;
    }

    /**
     * Détermine si le bulletin est publié (et donc figé).
     */
    public function estPublie(): bool
    {
        return $this->statut === StatutBulletin::PUBLIE;
    }
}
