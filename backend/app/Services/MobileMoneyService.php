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
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MobileMoneyService
{
    public function providerActif(): string
    {
        return (string) env('MOBILE_MONEY_PROVIDER', 'sandbox');
    }

    public function saspayEnv(): string
    {
        $envMode = strtolower((string) env('SASPAY_ENV', 'sandbox'));

        return ($envMode === 'live' || $envMode === 'production') ? 'live' : 'sandbox';
    }

    public function saspayApiKey(): string
    {
        if ($this->saspayEnv() === 'live') {
            return trim((string) (env('SASPAY_LIVE_API_KEY') ?: env('SASPAY_API_KEY', '')));
        }

        return trim((string) (env('SASPAY_SANDBOX_API_KEY') ?: env('SASPAY_API_KEY', '')));
    }

    public function saspayWebhookSecret(): string
    {
        if ($this->saspayEnv() === 'live') {
            return trim((string) (env('SASPAY_LIVE_WEBHOOK_SECRET') ?: env('SASPAY_WEBHOOK_SECRET') ?: env('MOBILE_MONEY_WEBHOOK_SECRET', '')));
        }

        return trim((string) (env('SASPAY_SANDBOX_WEBHOOK_SECRET') ?: env('SASPAY_WEBHOOK_SECRET') ?: env('MOBILE_MONEY_WEBHOOK_SECRET', '')));
    }

    public function saspayBaseUrl(): string
    {
        $custom = trim((string) env('SASPAY_BASE_URL', ''));
        if ($custom !== '') {
            return rtrim($custom, '/');
        }

        return $this->saspayEnv() === 'live'
            ? 'https://api.saspay.me/api/v1'
            : 'https://sandbox-api.saspay.me/api/v1';
    }

    /**
     * Initie une transaction Mobile Money (SasPay Softpay API v1 ou Sandbox démo).
     */
    public function initier(
        Eleve $eleve,
        ?ParentEleve $parent,
        int $montantFcfa,
        string $operateur,
        string $telephone,
        ?int $echeanceId = null,
        ?string $customerEmail = null
    ): TransactionMobileMoney {
        $etabId = (int) $eleve->etablissement_id;
        $annee = AnneeScolaire::withoutGlobalScopes()
            ->where('etablissement_id', $etabId)
            ->where('est_courante', true)
            ->firstOrFail();

        $provider = $this->providerActif();
        $reference = 'SCOL-MM-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        $phoneClean = preg_replace('/\s+/', '', trim($telephone)) ?: trim($telephone);

        $providerTxId = null;
        $checkoutUrl = null;
        $rawResponse = null;

        if ($provider === 'saspay') {
            $apiKey = $this->saspayApiKey();
            if ($apiKey === '') {
                throw ValidationException::withMessages([
                    'provider' => ['La clé API SasPay (SASPAY_API_KEY) n\'est pas configurée sur le serveur.'],
                ]);
            }

            $network = TransactionMobileMoney::SASPAY_NETWORKS[$operateur] ?? 'mtn_bj';
            $frontendUrl = rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'https://scolaris-benin.vercel.app')), '/');

            $payload = [
                'amount' => number_format($montantFcfa, 2, '.', ''),
                'currency' => 'XOF',
                'country' => 'BJ',
                'network' => $network,
                'description' => "Scolarité Scolaris — {$eleve->prenoms} {$eleve->nom} ({$eleve->matricule})",
                'customer' => [
                    'email' => $customerEmail ?: ($parent?->email ?: 'parent@scolaris.bj'),
                    'first_name' => $parent?->prenoms ?: $eleve->prenoms,
                    'last_name' => $parent?->nom ?: $eleve->nom,
                    'phone' => $phoneClean,
                ],
                'return_url' => "{$frontendUrl}/parent/finances?ref={$reference}",
            ];

            $response = Http::timeout(20)
                ->withToken($apiKey)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Idempotency-Key' => $reference,
                ])
                ->post($this->saspayBaseUrl().'/payments/softpay/', $payload);

            if (! $response->successful()) {
                Log::warning('SasPay Softpay init failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'reference' => $reference,
                ]);
                $msg = $response->json('message') ?? $response->json('detail') ?? 'SasPay n\'a pas pu initier le paiement.';
                throw ValidationException::withMessages([
                    'telephone' => [(string) $msg],
                ]);
            }

            $rawResponse = $response->json();
            $data = is_array($rawResponse['data'] ?? null) ? $rawResponse['data'] : $rawResponse;
            $providerTxId = isset($data['id']) ? (string) $data['id'] : (isset($data['transaction_id']) ? (string) $data['transaction_id'] : null);
            $checkoutUrl = $data['checkout_url'] ?? $data['payment_url'] ?? $data['url'] ?? null;
        }

        return TransactionMobileMoney::create([
            'etablissement_id' => $etabId,
            'annee_scolaire_id' => $annee->id,
            'eleve_id' => $eleve->id,
            'parent_id' => $parent?->id,
            'echeance_id' => $echeanceId,
            'reference' => $reference,
            'provider_transaction_id' => $providerTxId,
            'provider' => $provider,
            'operateur' => $operateur,
            'telephone' => $phoneClean,
            'montant_fcfa' => $montantFcfa,
            'statut' => 'en_attente',
            'checkout_url' => $checkoutUrl,
            'payload_webhook' => $rawResponse,
        ]);
    }

    /**
     * Interroge SasPay pour vérifier en temps réel le statut d'une transaction en attente.
     */
    public function verifierStatutSaspay(TransactionMobileMoney $tx): TransactionMobileMoney
    {
        if ($tx->provider !== 'saspay' || $tx->statut !== 'en_attente' || ! $tx->provider_transaction_id) {
            return $tx;
        }

        $apiKey = $this->saspayApiKey();
        if ($apiKey === '') {
            return $tx;
        }

        try {
            $response = Http::timeout(15)
                ->withToken($apiKey)
                ->acceptJson()
                ->get($this->saspayBaseUrl()."/payments/{$tx->provider_transaction_id}/verify/");

            if (! $response->successful()) {
                return $tx;
            }

            $body = $response->json();
            $data = is_array($body['data'] ?? null) ? $body['data'] : $body;
            $status = strtoupper((string) ($data['status'] ?? ''));

            if (in_array($status, ['SUCCESS', 'SUCCESSFUL', 'COMPLETED', 'PAID'], true)) {
                return $this->confirmer($tx, is_array($body) ? $body : []);
            }

            if (in_array($status, ['FAILED', 'CANCELLED', 'CANCELED', 'EXPIRED'], true)) {
                $tx->update([
                    'statut' => $status === 'FAILED' ? 'echouee' : 'annulee',
                    'payload_webhook' => is_array($body) ? $body : $tx->payload_webhook,
                ]);
                return $tx->fresh();
            }
        } catch (\Throwable $e) {
            Log::warning('SasPay verify error', ['reference' => $tx->reference, 'error' => $e->getMessage()]);
        }

        return $tx;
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
                'reference' => $locked->provider_transaction_id ?: $locked->reference,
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
     * Vérifie la signature HMAC-SHA256 d'un webhook SasPay.
     */
    public function verifierSignatureWebhook(string $rawPayload, ?string $signature): bool
    {
        $secret = $this->saspayWebhookSecret();
        if ($secret === '') {
            return $this->providerActif() === 'sandbox';
        }
        if (! $signature) {
            return false;
        }
        $cleanSig = preg_replace('/^sha256=/', '', trim($signature)) ?? trim($signature);
        $expected = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expected, $cleanSig);
    }
}
