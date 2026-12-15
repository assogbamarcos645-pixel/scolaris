<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Eleve;
use App\Models\ParentEleve;
use App\Models\TransactionMobileMoney;
use App\Services\MobileMoneyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MobileMoneyController extends Controller
{
    public function __construct(
        protected MobileMoneyService $mobileMoneyService
    ) {}

    /**
     * POST /api/parent/paiements/mobile-money/initier
     */
    public function initier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'eleve_id' => ['required', 'integer', 'exists:eleves,id'],
            'echeance_id' => ['nullable', 'integer', 'exists:echeances,id'],
            'montant_fcfa' => ['required', 'integer', 'min:500', 'max:5000000'],
            'operateur' => ['required', 'string', Rule::in(array_keys(TransactionMobileMoney::OPERATEURS))],
            'telephone' => ['required', 'string', 'min:8', 'max:30'],
        ]);

        $user = $request->user();
        $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $user->id)->first();
        if (! $parent) {
            return response()->json(['message' => 'Profil parent introuvable.'], 403);
        }

        $estSonEnfant = DB::table('eleve_parent')
            ->where('parent_id', $parent->id)
            ->where('eleve_id', (int) $validated['eleve_id'])
            ->exists();

        if (! $estSonEnfant) {
            return response()->json(['message' => 'Vous ne pouvez régler la scolarité que de vos propres enfants.'], 403);
        }

        $eleve = Eleve::withoutGlobalScopes()->findOrFail($validated['eleve_id']);

        $tx = $this->mobileMoneyService->initier(
            $eleve,
            $parent,
            (int) $validated['montant_fcfa'],
            $validated['operateur'],
            $validated['telephone'],
            isset($validated['echeance_id']) ? (int) $validated['echeance_id'] : null,
            $user->email
        );

        return response()->json([
            'message' => 'Demande de paiement Mobile Money initiée via '.($tx->provider === 'saspay' ? 'SasPay' : 'le mode démo').'. Validez sur votre téléphone.',
            'data' => $this->formater($tx),
        ], 201);
    }

    /**
     * GET /api/parent/paiements/mobile-money/{reference}
     */
    public function statut(Request $request, string $reference): JsonResponse
    {
        $tx = $this->resoudreTransactionParent($request, $reference);
        $tx = $this->mobileMoneyService->verifierStatutSaspay($tx);

        return response()->json(['data' => $this->formater($tx)]);
    }

    /**
     * POST /api/parent/paiements/mobile-money/{reference}/simuler-confirmation
     * Actif uniquement en mode sandbox local pour les démonstrations sans débit réel.
     */
    public function simulerConfirmation(Request $request, string $reference): JsonResponse
    {
        if ($this->mobileMoneyService->providerActif() !== 'sandbox') {
            return response()->json([
                'message' => 'La simulation locale est désactivée lorsque SasPay est actif.',
            ], 403);
        }

        $tx = $this->resoudreTransactionParent($request, $reference);
        $confirmed = $this->mobileMoneyService->confirmer($tx, ['source' => 'sandbox_simulation'], $request->user()?->id);

        return response()->json([
            'message' => 'Paiement Mobile Money confirmé ! Votre reçu PDF officiel est disponible.',
            'data' => $this->formater($confirmed),
        ]);
    }

    /**
     * POST /api/webhooks/mobile-money
     * Webhook signé HMAC-SHA256 compatible SasPay ({ event, data: { id, reference, status } })
     * et format direct ({ reference, statut }) — strictement idempotent.
     */
    public function webhook(Request $request): JsonResponse
    {
        $raw = $request->getContent();
        $signature = $request->header('X-SasPay-Signature')
            ?? $request->header('X-Scolaris-Signature')
            ?? $request->header('X-Webhook-Signature');

        if (! $this->mobileMoneyService->verifierSignatureWebhook($raw, $signature)) {
            return response()->json(['message' => 'Signature webhook invalide.'], 401);
        }

        $event = strtolower((string) $request->input('event', ''));
        $data = is_array($request->input('data')) ? $request->input('data') : [];

        $providerTxId = $data['id'] ?? $request->input('transaction_id');
        $reference = $data['reference'] ?? $request->input('reference');

        $tx = TransactionMobileMoney::withoutGlobalScopes()
            ->when($providerTxId, fn ($q) => $q->where('provider_transaction_id', (string) $providerTxId))
            ->when(! $providerTxId && $reference, fn ($q) => $q->where('reference', (string) $reference))
            ->first();

        if (! $tx && $reference) {
            $tx = TransactionMobileMoney::withoutGlobalScopes()
                ->where('reference', (string) $reference)
                ->first();
        }

        if (! $tx) {
            return response()->json(['message' => 'Transaction introuvable.'], 404);
        }

        $statusRaw = strtoupper((string) ($data['status'] ?? $request->input('statut', '')));
        $isSuccess = $event === 'transaction.success'
            || in_array($statusRaw, ['SUCCESS', 'SUCCESSFUL', 'COMPLETED', 'REUSSIE'], true);
        $isFailed = $event === 'transaction.failed'
            || in_array($statusRaw, ['FAILED', 'ECHOUEE', 'CANCELLED', 'CANCELED', 'ANNULEE'], true);

        if ($isSuccess) {
            $tx = $this->mobileMoneyService->confirmer($tx, $request->all());
        } elseif ($isFailed && $tx->statut === 'en_attente') {
            $tx->update([
                'statut' => in_array($statusRaw, ['CANCELLED', 'CANCELED', 'ANNULEE'], true) ? 'annulee' : 'echouee',
                'payload_webhook' => $request->all(),
            ]);
        }

        return response()->json(['status' => 'ok', 'data' => $this->formater($tx)]);
    }

    protected function resoudreTransactionParent(Request $request, string $reference): TransactionMobileMoney
    {
        $parent = ParentEleve::withoutGlobalScopes()->where('user_id', $request->user()->id)->first();
        $tx = TransactionMobileMoney::withoutGlobalScopes()
            ->where('reference', $reference)
            ->firstOrFail();

        if (! $parent || (int) $tx->parent_id !== (int) $parent->id) {
            abort(403, 'Accès refusé à cette transaction.');
        }

        return $tx;
    }

    protected function formater(TransactionMobileMoney $tx): array
    {
        return [
            'id' => $tx->id,
            'reference' => $tx->reference,
            'provider_transaction_id' => $tx->provider_transaction_id,
            'provider' => $tx->provider,
            'operateur' => $tx->operateur,
            'operateur_libelle' => TransactionMobileMoney::OPERATEURS[$tx->operateur] ?? $tx->operateur,
            'telephone' => $tx->telephone,
            'montant_fcfa' => (int) $tx->montant_fcfa,
            'statut' => $tx->statut,
            'checkout_url' => $tx->checkout_url,
            'paiement_id' => $tx->paiement_id,
            'lien_recu_pdf' => $tx->paiement_id ? "/api/paiements/{$tx->paiement_id}/recu" : null,
            'confirme_le' => $tx->confirme_le?->toIso8601String(),
        ];
    }
}
