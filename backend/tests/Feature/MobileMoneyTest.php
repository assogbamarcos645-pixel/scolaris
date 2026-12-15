<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TypeFrais;
use App\Models\AnneeScolaire;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Frais;
use App\Models\Niveau;
use App\Models\Paiement;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileMoneyTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_initie_et_confirme_paiement_mobile_money_avec_idempotence(): void
    {
        $etab = Etablissement::create([
            'nom' => 'Collège MoMo Test',
            'type' => 'ceg',
            'code' => 'CMT-MM-01',
            'actif' => true,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2026-2027',
            'regime' => 'semestriel',
            'date_debut' => '2026-09-15',
            'date_fin' => '2027-07-15',
            'est_courante' => true,
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '6ème',
            'cycle' => 'premier_cycle',
            'ordre' => 1,
        ]);

        Frais::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => 'Scolarité 6ème',
            'type' => TypeFrais::SCOLARITE->value,
            'montant' => 150000,
            'obligatoire' => true,
        ]);

        $userParent = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::PARENT,
        ]);
        $parent = ParentEleve::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userParent->id,
            'nom' => 'KOUASSI',
            'prenoms' => 'Christine',
            'telephone' => '+229 01 97 00 00 01',
        ]);

        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-80001',
            'nom' => 'KOUASSI',
            'prenoms' => 'Aya',
            'sexe' => 'F',
            'date_naissance' => '2014-04-12',
            'lieu_naissance' => 'Cotonou',
        ]);
        $parent->eleves()->attach($eleve->id, ['lien' => 'mere']);

        $autreEleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-80002',
            'nom' => 'AUTRE',
            'prenoms' => 'Paul',
            'sexe' => 'M',
            'date_naissance' => '2014-05-01',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($userParent);

        // Refus si l'enfant n'appartient pas au parent
        $this->postJson('/api/parent/paiements/mobile-money/initier', [
            'eleve_id' => $autreEleve->id,
            'montant_fcfa' => 25000,
            'operateur' => 'mtn_momo',
            'telephone' => '+229 01 97 00 00 01',
        ])->assertForbidden();

        // Initiation valide pour son enfant
        $init = $this->postJson('/api/parent/paiements/mobile-money/initier', [
            'eleve_id' => $eleve->id,
            'montant_fcfa' => 50000,
            'operateur' => 'mtn_momo',
            'telephone' => '+229 01 97 00 00 01',
        ])
            ->assertCreated()
            ->assertJsonPath('data.statut', 'en_attente');

        $reference = $init->json('data.reference');

        // Confirmation sandbox (crée le paiement et le reçu)
        $this->postJson("/api/parent/paiements/mobile-money/{$reference}/simuler-confirmation")
            ->assertOk()
            ->assertJsonPath('data.statut', 'reussie');

        $this->assertSame(1, Paiement::withoutGlobalScopes()->where('eleve_id', $eleve->id)->count());

        // Rejouer le webhook une 2e fois est strictement idempotent (toujours 1 seul paiement)
        $this->postJson('/api/webhooks/mobile-money', [
            'reference' => $reference,
            'statut' => 'reussie',
        ])->assertOk();

        $this->assertSame(1, Paiement::withoutGlobalScopes()->where('eleve_id', $eleve->id)->count());
    }

    public function test_integration_saspay_softpay_et_webhook_signe_hmac(): void
    {
        putenv('MOBILE_MONEY_PROVIDER=saspay');
        putenv('SASPAY_ENV=sandbox');
        putenv('SASPAY_API_KEY=sk_test_saspay_123');
        putenv('SASPAY_WEBHOOK_SECRET=whsec_saspay_secret');

        try {
            Http::fake([
                'https://sandbox-api.saspay.me/api/v1/payments/softpay/' => Http::response([
                    'data' => [
                        'id' => 'saspay-tx-uuid-001',
                        'status' => 'PENDING',
                        'checkout_url' => 'https://checkout.saspay.me/pay/saspay-tx-uuid-001',
                    ],
                ], 200),
            ]);

            $etab = Etablissement::create([
                'nom' => 'Collège SasPay Test',
                'type' => 'ceg',
                'code' => 'CSP-MM-01',
                'actif' => true,
            ]);

            $annee = AnneeScolaire::create([
                'etablissement_id' => $etab->id,
                'libelle' => '2026-2027',
                'regime' => 'semestriel',
                'date_debut' => '2026-09-15',
                'date_fin' => '2027-07-15',
                'est_courante' => true,
            ]);

            $niveau = Niveau::create([
                'etablissement_id' => $etab->id,
                'libelle' => '6ème',
                'cycle' => 'premier_cycle',
                'ordre' => 1,
            ]);

            Frais::create([
                'etablissement_id' => $etab->id,
                'annee_scolaire_id' => $annee->id,
                'niveau_id' => $niveau->id,
                'libelle' => 'Scolarité 6ème',
                'type' => TypeFrais::SCOLARITE->value,
                'montant' => 150000,
                'obligatoire' => true,
            ]);

            $userParent = User::factory()->create([
                'etablissement_id' => $etab->id,
                'role' => Role::PARENT,
            ]);
            $parent = ParentEleve::create([
                'etablissement_id' => $etab->id,
                'user_id' => $userParent->id,
                'nom' => 'HOUNTON',
                'prenoms' => 'Sèna',
                'telephone' => '+229 01 97 11 22 33',
            ]);
            $eleve = Eleve::create([
                'etablissement_id' => $etab->id,
                'matricule' => '2026-90001',
                'nom' => 'HOUNTON',
                'prenoms' => 'Koffi',
                'sexe' => 'M',
                'date_naissance' => '2014-06-10',
                'lieu_naissance' => 'Cotonou',
            ]);
            $parent->eleves()->attach($eleve->id, ['lien' => 'pere']);

            Sanctum::actingAs($userParent);

            $init = $this->postJson('/api/parent/paiements/mobile-money/initier', [
                'eleve_id' => $eleve->id,
                'montant_fcfa' => 35000,
                'operateur' => 'mtn_momo',
                'telephone' => '+229 01 97 11 22 33',
            ])
                ->assertCreated()
                ->assertJsonPath('data.provider', 'saspay')
                ->assertJsonPath('data.provider_transaction_id', 'saspay-tx-uuid-001');

            Http::assertSent(fn ($req) => $req->url() === 'https://sandbox-api.saspay.me/api/v1/payments/softpay/'
                && $req['network'] === 'mtn_bj'
                && $req['currency'] === 'XOF'
                && $req['country'] === 'BJ');

            $webhookPayload = json_encode([
                'event' => 'transaction.success',
                'data' => [
                    'id' => 'saspay-tx-uuid-001',
                    'reference' => $init->json('data.reference'),
                    'status' => 'SUCCESS',
                ],
            ]);
            $validSig = hash_hmac('sha256', (string) $webhookPayload, 'whsec_saspay_secret');

            // Mauvaise signature refusée (401)
            $this->call('POST', '/api/webhooks/mobile-money', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_SASPAY_SIGNATURE' => 'invalid-sig',
            ], $webhookPayload)->assertUnauthorized();

            // Signature valide confirmée + paiement créé
            $this->call('POST', '/api/webhooks/mobile-money', [], [], [], [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_SASPAY_SIGNATURE' => $validSig,
            ], $webhookPayload)
                ->assertOk()
                ->assertJsonPath('data.statut', 'reussie');

            $this->assertSame(1, Paiement::withoutGlobalScopes()->where('eleve_id', $eleve->id)->count());
        } finally {
            putenv('MOBILE_MONEY_PROVIDER');
            putenv('SASPAY_ENV');
            putenv('SASPAY_API_KEY');
            putenv('SASPAY_WEBHOOK_SECRET');
        }
    }
}
