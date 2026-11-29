<?php

namespace App\Models;

use App\Enums\ModePaiement;
use App\Enums\StatutPaiement;
use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Paiement extends Model
{
    use AppartientAEtablissement, HasFactory, SoftDeletes;

    protected $table = 'paiements';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'eleve_id',
        'frais_id',
        'echeance_id',
        'montant',
        'mode',
        'reference',
        'date_paiement',
        'numero_recu',
        'statut',
        'annule_par_user_id',
        'motif_annulation',
        'annule_le',
        'recu_par_user_id',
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
            'mode' => ModePaiement::class,
            'statut' => StatutPaiement::class,
            'date_paiement' => 'date:Y-m-d',
            'annule_le' => 'datetime',
        ];
    }

    /**
     * Année scolaire du paiement.
     *
     * @return BelongsTo<AnneeScolaire, $this>
     */
    public function anneeScolaire(): BelongsTo
    {
        return $this->belongsTo(AnneeScolaire::class, 'annee_scolaire_id');
    }

    /**
     * Élève pour lequel le paiement a été effectué.
     *
     * @return BelongsTo<Eleve, $this>
     */
    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    /**
     * Frais scolaire payé.
     *
     * @return BelongsTo<Frais, $this>
     */
    public function frais(): BelongsTo
    {
        return $this->belongsTo(Frais::class, 'frais_id');
    }

    /**
     * Échéance ciblée (facultatif).
     *
     * @return BelongsTo<Echeance, $this>
     */
    public function echeance(): BelongsTo
    {
        return $this->belongsTo(Echeance::class, 'echeance_id');
    }

    /**
     * Utilisateur qui a réceptionné et saisi le paiement.
     *
     * @return BelongsTo<User, $this>
     */
    public function recuPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recu_par_user_id');
    }

    /**
     * Utilisateur ayant annulé le paiement, le cas échéant.
     *
     * @return BelongsTo<User, $this>
     */
    public function annulePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'annule_par_user_id');
    }
}
