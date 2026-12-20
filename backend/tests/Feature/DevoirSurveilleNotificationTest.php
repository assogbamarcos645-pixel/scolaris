<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Affectation;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Inscription;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DevoirSurveilleNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_parents_sont_notifies_automatiquement_pour_les_devoirs_surveilles_semestre_et_trimestre(): void
    {
        $etab = Etablissement::create([
            'nom' => 'CEG Notif Devoirs',
            'code' => 'CEG-DEV-NOTIF',
            'type' => 'ceg',
            'actif' => true,
            'canaux_notification_actifs' => ['database'],
        ]);

        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);

        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2025-2026',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-06-30',
            'regime' => 'semestriel',
            'est_courante' => true,
        ]);

        $semestre1 = Periode::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '1er Semestre',
            'numero' => 1,
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-01-31',
        ]);

        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '3ème',
            'ordre' => 4,
        ]);

        $classe = Classe::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'niveau_id' => $niveau->id,
            'libelle' => '3ème M A',
            'effectif_max' => 50,
            'est_classe_examen' => true,
        ]);

        $matiere = Matiere::create([
            'etablissement_id' => $etab->id,
            'code' => 'MATH',
            'libelle' => 'Mathématiques',
            'est_obligatoire' => true,
        ]);

        $ensUser = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::ENSEIGNANT,
        ]);
        $enseignant = Enseignant::create([
            'etablissement_id' => $etab->id,
            'user_id' => $ensUser->id,
            'matricule' => 'ENS-DEV-01',
            'nom' => 'DOSSOU',
            'prenoms' => 'Alain',
            'sexe' => 'M',
        ]);

        Affectation::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'enseignant_id' => $enseignant->id,
        ]);

        // Élève inscrit + parent rattaché
        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-88001',
            'nom' => 'AGBO',
            'prenoms' => 'Clarisse',
            'sexe' => 'F',
            'date_naissance' => '2011-04-10',
            'lieu_naissance' => 'Cotonou',
        ]);

        Inscription::create([
            'etablissement_id' => $etab->id,
            'annee_scolaire_id' => $annee->id,
            'classe_id' => $classe->id,
            'eleve_id' => $eleve->id,
            'type' => 'nouvelle',
            'statut' => 'active',
            'date_inscription' => '2025-09-16',
        ]);

        $parentUser = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::PARENT,
            'name' => 'M. AGBO Pierre',
        ]);
        $parent = ParentEleve::create([
            'etablissement_id' => $etab->id,
            'user_id' => $parentUser->id,
            'nom' => 'AGBO',
            'prenoms' => 'Pierre',
            'telephone' => '+2290197001122',
        ]);
        DB::table('eleve_parent')->insert([
            'eleve_id' => $eleve->id,
            'parent_id' => $parent->id,
            'lien' => 'pere',
            'est_contact_principal' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($directeur);

        // 1. Une interrogation ne déclenche pas d'alerte devoir_surveille
        $this->postJson('/api/evaluations', [
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'periode_id' => $semestre1->id,
            'type' => 'interrogation',
            'titre' => 'Interro flash',
            'date_evaluation' => '2025-10-10',
            'bareme' => 20,
        ])->assertCreated();

        $this->assertSame(0, $parentUser->fresh()->notifications()->count());

        // 2. Programmation du 1er devoir surveillé du 1er Semestre -> parent notifié
        $this->postJson('/api/evaluations', [
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'periode_id' => $semestre1->id,
            'type' => 'devoir',
            'titre' => 'Devoir surveillé n°1',
            'date_evaluation' => '2025-11-12',
            'bareme' => 20,
        ])->assertCreated();

        // 3. Programmation du 2e devoir surveillé du 1er Semestre -> parent notifié
        $this->postJson('/api/evaluations', [
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'periode_id' => $semestre1->id,
            'type' => 'devoir',
            'titre' => 'Devoir surveillé n°2',
            'date_evaluation' => '2025-12-15',
            'bareme' => 20,
        ])->assertCreated();

        $notifs = $parentUser->fresh()->notifications()->orderBy('created_at')->get();
        $this->assertCount(2, $notifs);
        $this->assertSame('devoir_surveille', $notifs[0]->data['type']);
        $this->assertStringContainsString('1er devoir surveillé (1er Semestre)', $notifs[0]->data['message']);
        $this->assertStringContainsString('2e devoir surveillé (1er Semestre)', $notifs[1]->data['message']);
    }
}
