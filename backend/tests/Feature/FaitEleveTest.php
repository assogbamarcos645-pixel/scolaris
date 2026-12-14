<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\FaitEleve;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FaitEleveTest extends TestCase
{
    use RefreshDatabase;

    private function creerContexte(): array
    {
        $etab = Etablissement::create([
            'nom' => 'CEG Gbégamey',
            'type' => 'ceg',
            'code' => 'CEG-GBEG-FAITS',
            'actif' => true,
        ]);

        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);

        $surveillant = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::SURVEILLANT,
        ]);

        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-00010',
            'nom' => 'ADJOVI',
            'prenoms' => 'Koffi',
            'sexe' => 'M',
            'date_naissance' => '2012-05-14',
            'lieu_naissance' => 'Cotonou',
            'adresse' => 'Akpakpa, Cotonou',
        ]);

        return [$etab, $directeur, $surveillant, $eleve];
    }

    public function test_encadrement_peut_creer_modifier_lister_et_supprimer_un_fait_actuel(): void
    {
        [$etab, $directeur, $surveillant, $eleve] = $this->creerContexte();

        Sanctum::actingAs($surveillant);

        // Création
        $create = $this->postJson("/api/eleves/{$eleve->id}/faits", [
            'date_fait' => '2026-12-10',
            'type' => 'discipline',
            'gravite' => 'attention',
            'titre' => 'Bavardage répété en cours de mathématiques',
            'description' => 'Avertissement oral formulé par le surveillant général.',
            'visible_parent' => true,
        ]);
        $create->assertCreated()
            ->assertJsonPath('data.type', 'discipline')
            ->assertJsonPath('data.visible_parent', true);

        $faitId = $create->json('data.id');

        // Modification
        $update = $this->putJson("/api/eleves/{$eleve->id}/faits/{$faitId}", [
            'gravite' => 'info',
            'titre' => 'Incident clos après entretien',
            'description' => 'L\'apprenant s\'est engagé à améliorer son comportement.',
        ]);
        $update->assertOk()
            ->assertJsonPath('data.gravite', 'info')
            ->assertJsonPath('data.titre', 'Incident clos après entretien');

        // Liste
        $list = $this->getJson("/api/eleves/{$eleve->id}/faits");
        $list->assertOk()->assertJsonCount(1, 'data');

        // Suppression
        $del = $this->deleteJson("/api/eleves/{$eleve->id}/faits/{$faitId}");
        $del->assertOk();
        $this->assertSoftDeleted('faits_eleves', ['id' => $faitId]);
    }

    public function test_parent_voit_uniquement_les_faits_partages_de_son_enfant_et_ne_peut_pas_ecrire(): void
    {
        [$etab, $directeur, $surveillant, $eleve] = $this->creerContexte();

        $autreEleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-00011',
            'nom' => 'DOSSOU',
            'prenoms' => 'Amina',
            'sexe' => 'F',
            'date_naissance' => '2012-08-20',
            'lieu_naissance' => 'Porto-Novo',
        ]);

        FaitEleve::create([
            'etablissement_id' => $etab->id,
            'eleve_id' => $eleve->id,
            'auteur_user_id' => $directeur->id,
            'date_fait' => '2026-12-11',
            'type' => 'felicitation',
            'gravite' => 'info',
            'titre' => 'Tableau d\'honneur',
            'description' => 'Excellente participation en sciences.',
            'visible_parent' => true,
        ]);

        FaitEleve::create([
            'etablissement_id' => $etab->id,
            'eleve_id' => $eleve->id,
            'auteur_user_id' => $directeur->id,
            'date_fait' => '2026-12-12',
            'type' => 'administratif',
            'gravite' => 'info',
            'titre' => 'Note interne confidentielle',
            'description' => 'Réservée à l\'équipe pédagogique.',
            'visible_parent' => false,
        ]);

        $parentUser = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::PARENT,
        ]);
        $parent = ParentEleve::create([
            'etablissement_id' => $etab->id,
            'user_id' => $parentUser->id,
            'nom' => 'ADJOVI',
            'prenoms' => 'Codjo',
            'telephone' => '+229 01 97 00 00 01',
        ]);
        DB::table('eleve_parent')->insert([
            'eleve_id' => $eleve->id,
            'parent_id' => $parent->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
        ]);

        Sanctum::actingAs($parentUser);

        // Voit uniquement le fait partagé (1 sur 2)
        $res = $this->getJson("/api/eleves/{$eleve->id}/faits");
        $res->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titre', 'Tableau d\'honneur');

        // Accès refusé sur un autre élève
        $this->getJson("/api/eleves/{$autreEleve->id}/faits")->assertForbidden();

        // Écriture refusée au parent
        $this->postJson("/api/eleves/{$eleve->id}/faits", [
            'date_fait' => '2026-12-14',
            'type' => 'pedagogique',
            'gravite' => 'info',
            'titre' => 'Tentative',
            'description' => 'Non autorisé',
        ])->assertForbidden();
    }
}
