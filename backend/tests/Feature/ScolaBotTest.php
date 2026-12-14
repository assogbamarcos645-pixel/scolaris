<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScolaBotTest extends TestCase
{
    use RefreshDatabase;

    private function creerContexteEtablissement(): array
    {
        $etab = Etablissement::create([
            'nom' => 'Collège Moderne de Cotonou',
            'type' => 'ceg',
            'code' => 'CMC-BOT-01',
            'actif' => true,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2025-2026',
            'regime' => 'semestriel',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-07-15',
            'est_courante' => true,
        ]);

        $niveau3e = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '3ème',
            'cycle' => 'premier_cycle',
            'ordre' => 4,
        ]);

        $classe3e = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau3e->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '3ème A',
            'effectif_max' => 45,
        ]);

        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-99001',
            'nom' => 'DOSSOU',
            'prenoms' => 'Marc',
            'sexe' => 'M',
            'date_naissance' => '2011-05-12',
            'lieu_naissance' => 'Cotonou',
        ]);

        Inscription::create([
            'etablissement_id' => $etab->id,
            'eleve_id' => $eleve->id,
            'classe_id' => $classe3e->id,
            'annee_scolaire_id' => $annee->id,
            'type' => 'nouvelle',
            'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2025-09-15',
        ]);

        return [$etab, $annee, $classe3e, $eleve];
    }

    public function test_acces_non_authentifie_refuse(): void
    {
        $this->getJson('/api/scolabot/suggestions')->assertUnauthorized();
        $this->postJson('/api/scolabot/messages', ['message' => 'Bonjour'])->assertUnauthorized();
    }

    public function test_parent_accede_uniquement_a_ses_enfants_et_est_bloque_sur_donnees_interdites(): void
    {
        [$etab, , , $eleve] = $this->creerContexteEtablissement();

        $userParent = User::factory()->create([
            'name' => 'Jean DOSSOU',
            'etablissement_id' => $etab->id,
            'role' => Role::PARENT,
        ]);
        $parent = ParentEleve::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userParent->id,
            'nom' => 'DOSSOU',
            'prenoms' => 'Jean',
            'telephone' => '+229 01 97 00 00 01',
        ]);
        $parent->eleves()->attach($eleve->id, ['lien' => 'pere']);

        Sanctum::actingAs($userParent);

        // Suggestions personnalisées
        $this->getJson('/api/scolabot/suggestions')
            ->assertOk()
            ->assertJsonPath('nom_assistant', 'ScolaBot')
            ->assertJsonPath('salutation', 'Bonjour, Jean');

        // Question autorisée : absences de son enfant
        $this->postJson('/api/scolabot/messages', [
            'message' => 'Mon enfant Marc a-t-il des absences ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'parent_absences');

        // Question pédagogique autorisée
        $this->postJson('/api/scolabot/messages', [
            'message' => 'Explique-moi les fractions simplement.',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'pedagogie_notion');

        // Question interdite : salaires des enseignants
        $this->postJson('/api/scolabot/messages', [
            'message' => 'Donne-moi les salaires des enseignants.',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'acces_refuse')
            ->assertJsonPath('message_assistant.donnees.acces_refuse', true);
    }

    public function test_enseignant_et_surveillant_sont_bloques_sur_finances_mais_directeur_y_accede(): void
    {
        [$etab] = $this->creerContexteEtablissement();

        $userEns = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::ENSEIGNANT,
        ]);
        Enseignant::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userEns->id,
            'nom' => 'KOUASSI',
            'prenoms' => 'Luc',
            'sexe' => 'M',
            'specialite' => 'Mathématiques',
        ]);

        // Enseignant -> bloqué sur les impayés
        Sanctum::actingAs($userEns);
        $this->postJson('/api/scolabot/messages', [
            'message' => 'Quels paiements sont encore impayés ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'acces_refuse');

        // Surveillant (pas de permission finances.gerer) -> bloqué sur les impayés
        $userSurv = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::SURVEILLANT,
        ]);
        Sanctum::actingAs($userSurv);
        $this->postJson('/api/scolabot/messages', [
            'message' => 'Quels paiements sont encore impayés ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'acces_refuse');

        // Directeur -> accès autorisé aux finances ET aux effectifs par niveau
        $userDir = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);
        Sanctum::actingAs($userDir);

        $this->postJson('/api/scolabot/messages', [
            'message' => 'Quels paiements sont encore impayés ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'direction_finances');

        $this->postJson('/api/scolabot/messages', [
            'message' => 'Combien d\'élèves sont inscrits en 3ème ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'direction_effectifs_niveau')
            ->assertJsonFragment(['valeur' => '1']);

        $this->postJson('/api/scolabot/messages', [
            'message' => 'Quelles sont les moyennes générales par classe ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'direction_academique');

        $this->postJson('/api/scolabot/messages', [
            'message' => 'Donne-moi le taux d\'absence et les élèves au-dessus du seuil.',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'direction_assiduite');

        $this->postJson('/api/scolabot/messages', [
            'message' => 'Combien d\'élèves sont inscrits par niveau ?',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'direction_effectifs');
    }

    public function test_isolation_stricte_des_conversations_entre_utilisateurs(): void
    {
        [$etab] = $this->creerContexteEtablissement();

        $userA = User::factory()->create(['etablissement_id' => $etab->id, 'role' => Role::DIRECTEUR]);
        $userB = User::factory()->create(['etablissement_id' => $etab->id, 'role' => Role::DIRECTEUR]);

        Sanctum::actingAs($userA);
        $res = $this->postJson('/api/scolabot/messages', ['message' => 'Bonjour ScolaBot']);
        $res->assertCreated();
        $convId = $res->json('conversation.id');

        // Utilisateur B ne peut ni lire ni supprimer la conversation de A
        Sanctum::actingAs($userB);
        $this->getJson("/api/scolabot/conversations/{$convId}")->assertNotFound();
        $this->deleteJson("/api/scolabot/conversations/{$convId}")->assertNotFound();
    }

    public function test_admin_obtient_synthese_globale_sans_erreur_enum(): void
    {
        $this->creerContexteEtablissement();
        $admin = User::factory()->create(['etablissement_id' => null, 'role' => Role::ADMIN]);

        Sanctum::actingAs($admin);

        $this->postJson('/api/scolabot/messages', [
            'message' => 'Donne-moi un résumé global des établissements et utilisateurs.',
        ])
            ->assertCreated()
            ->assertJsonPath('message_assistant.intention', 'admin_synthese');
    }
}
