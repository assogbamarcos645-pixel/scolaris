<?php

namespace App\Services;

use App\Enums\ModePaiement;
use App\Enums\StatutPaiement;
use App\Models\AnneeScolaire;
use App\Models\Echeance;
use App\Models\Eleve;
use App\Models\Frais;
use App\Models\Paiement;
use App\Models\ParentEleve;
use App\Models\TransactionMobileMoney;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MobileMoneyService
{
    public function providerActif(): string
    {
        return (string) env('MOBILE_MONEY_PROVIDER', 'sandbox');
    }

    /**
     * Initie une transaction Mobile Money (MTN MoMo, Moov Money, Celtiis Cash).
     */
    public function initier(
        Eleve $eleve,
        ?ParentEleve $parent,
        int $montantFcfa,
        string $operateur,
        string $telephone,
        ?int $echeanceId = null
    ): TransactionMobileMoney {
        $etabId = (int) $eleve->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->firstOrFail();

        $reference = 'SCOL-MM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

        return TransactionMobileMoney::create([
            'etablissement_id' => $etabId,
            'annee_scolaire_id' => $annee->id,
            'eleve_id' => $eleve->id,
            'parent_id' => $parent?->id,
            'echeance_id' => $echeanceId,
            'reference' => $reference,
            'provider' => $this->providerActif(),
            'operateur' => $operateur,
            'telephone' => trim($telephone),
            'montant_fcfa' => $montantFcfa,
            'statut' => 'en_attente',
        ]);
    }

    /**
     * Confirme une transaction Mobile Money de façon strictement idempotente :
     * un webhook rejoué ne crée jamais un second paiement.
     */
    public function confirmer(TransactionMobileMoney $tx, array $payload = [], ?int $userId = null): TransactionMobileMoney
    {
        return DB::transaction(function () use ($tx, $payload, $userId): TransactionMobileMoney {
            /** @var TransactionMobileMoney $locked */
            $locked = TransactionMobileMoney::withoutGlobalScopes()
                ->where('id', $tx->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->statut === 'reussie' && $locked->paiement_id) {
                return $locked;
            }

            $fraisId = null;
            if ($locked->echeance_id) {
                $echeance = Echeance::withoutGlobalScopes()->find($locked->echeance_id);
                $fraisId = $echeance?->frais_id;
            }
            if (! $fraisId) {
                $fraisId = Frais::withoutGlobalScopes()
                    ->where('etablissement_id', $locked->etablissement_id)
                    ->where('annee_scolaire_id', $locked->annee_scolaire_id)
                    ->value('id');
            }

            $recuParId = $userId ?? User::where('etablissement_id', $locked->etablissement_id)->value('id');
            $numeroRecu = 'MM-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));

            $paiement = Paiement::create([
                'etablissement_id' => $locked->etablissement_id,
                'annee_scolaire_id' => $locked->annee_scolaire_id,
                'eleve_id' => $locked->eleve_id,
                'frais_id' => $fraisId,
                'echeance_id' => $locked->echeance_id,
                'montant' => $locked->montant_fcfa,
                'mode' => ModePaiement::MOBILE_MONEY,
                'reference' => $locked->reference,
                'date_paiement' => now()->toDateString(),
                'numero_recu' => $numeroRecu,
                'statut' => StatutPaiement::VALIDE,
                'recu_par_user_id' => $recuParId,
            ]);

            $locked->update([
                'statut' => 'reussie',
                'paiement_id' => $paiement->id,
                'payload_webhook' => $payload ?: $locked->payload_webhook,
                'confirme_le' => now(),
            ]);

            return $locked->fresh(['paiement']);
        });
    }

    /**
     * Vérifie la signature HMAC-SHA256 d'un webhook FedaPay / Kkiapay.
     */
    public function verifierSignatureWebhook(string $rawPayload, ?string $signature): bool
    {
        $secret = (string) env('MOBILE_MONEY_WEBHOOK_SECRET', '');
        if ($secret === '') {
            // En mode sandbox sans secret configuré, autoriser uniquement si provider = sandbox
            return $this->providerActif() === 'sandbox';
        }
        if (! $signature) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expected, trim($signature));
    }
}
