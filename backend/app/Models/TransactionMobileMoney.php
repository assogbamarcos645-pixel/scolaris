<?php

namespace App\Models;

use App\Models\Concerns\AppartientAEtablissement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionMobileMoney extends Model
{
    use AppartientAEtablissement;

    protected $table = 'transactions_mobile_money';

    public const OPERATEURS = [
        'mtn_momo' => 'MTN Mobile Money',
        'moov_money' => 'Moov Money',
        'celtiis_cash' => 'Celtiis Cash',
    ];

    public const SASPAY_NETWORKS = [
        'mtn_momo' => 'mtn_bj',
        'moov_money' => 'moov_bj',
        'celtiis_cash' => 'celtiis_bj',
    ];

    protected $fillable = [
        'etablissement_id',
        'annee_scolaire_id',
        'eleve_id',
        'parent_id',
        'echeance_id',
        'paiement_id',
        'reference',
        'provider_transaction_id',
        'provider',
        'operateur',
        'telephone',
        'montant_fcfa',
        'statut',
        'checkout_url',
        'payload_webhook',
        'confirme_le',
    ];

    protected function casts(): array
    {
        return [
            'montant_fcfa' => 'integer',
            'payload_webhook' => 'array',
            'confirme_le' => 'datetime',
        ];
    }

    public function eleve(): BelongsTo
    {
        return $this->belongsTo(Eleve::class, 'eleve_id');
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }
}
