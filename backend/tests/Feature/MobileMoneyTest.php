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
}
