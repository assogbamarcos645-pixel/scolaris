<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutInscription;
use App\Enums\TypeEtablissement;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\ParentEleve;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_en_tetes_de_securite_http_presents(): void
    {
        $res = $this->getJson('/api/health');
        $res->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_isolation_multi_tenant_qcm_rdv_et_ressources(): void
    {
        Storage::fake('local');

        $etabA = Etablissement::create(['nom' => 'Ecole A', 'code' => 'SEC-A', 'type' => TypeEtablissement::CEG, 'ville' => 'Cotonou', 'actif' => true]);
        $etabB = Etablissement::create(['nom' => 'Ecole B', 'code' => 'SEC-B', 'type' => TypeEtablissement::CEG, 'ville' => 'Parakou', 'actif' => true]);

        $dirA = User::create(['etablissement_id' => $etabA->id, 'name' => 'Dir A', 'email' => 'dira@sec.bj', 'password' => bcrypt('password'), 'role' => Role::DIRECTEUR, 'actif' => true]);
        $dirB = User::create(['etablissement_id' => $etabB->id, 'name' => 'Dir B', 'email' => 'dirb@sec.bj', 'password' => bcrypt('password'), 'role' => Role::DIRECTEUR, 'actif' => true]);
        $parentAUser = User::create(['etablissement_id' => $etabA->id, 'name' => 'Parent A', 'email' => 'parenta@sec.bj', 'password' => bcrypt('password'), 'role' => Role::PARENT, 'actif' => true]);
        $eleveAutreUser = User::create(['etablissement_id' => $etabA->id, 'name' => 'Eleve Autre', 'email' => 'eleve2@sec.bj', 'password' => bcrypt('password'), 'role' => Role::ELEVE, 'actif' => true]);

        $anneeA = AnneeScolaire::create(['etablissement_id' => $etabA->id, 'libelle' => '2025-2026', 'date_debut' => '2025-09-15', 'date_fin' => '2026-07-15', 'regime' => 'semestriel', 'est_courante' => true]);
        $anneeB = AnneeScolaire::create(['etablissement_id' => $etabB->id, 'libelle' => '2025-2026', 'date_debut' => '2025-09-15', 'date_fin' => '2026-07-15', 'regime' => 'semestriel', 'est_courante' => true]);

        $nivA = Niveau::create(['etablissement_id' => $etabA->id, 'libelle' => '3ème', 'ordre' => 4]);
        $nivB = Niveau::create(['etablissement_id' => $etabB->id, 'libelle' => '3ème', 'ordre' => 4]);

        $classeA1 = Classe::create(['etablissement_id' => $etabA->id, 'annee_scolaire_id' => $anneeA->id, 'niveau_id' => $nivA->id, 'libelle' => '3ème A']);
        $classeA2 = Classe::create(['etablissement_id' => $etabA->id, 'annee_scolaire_id' => $anneeA->id, 'niveau_id' => $nivA->id, 'libelle' => '3ème B']);
        $classeB1 = Classe::create(['etablissement_id' => $etabB->id, 'annee_scolaire_id' => $anneeB->id, 'niveau_id' => $nivB->id, 'libelle' => '3ème B1']);

        $matA = Matiere::create(['etablissement_id' => $etabA->id, 'libelle' => 'Maths', 'code' => 'M1']);

        $eleveAutre = Eleve::create(['etablissement_id' => $etabA->id, 'user_id' => $eleveAutreUser->id, 'matricule' => 'SEC-EL-2', 'nom' => 'TEST', 'prenoms' => 'Autre', 'sexe' => 'M', 'date_naissance' => '2011-01-01', 'lieu_naissance' => 'Cotonou']);
        DB::table('inscriptions')->insert([
            'etablissement_id' => $etabA->id, 'eleve_id' => $eleveAutre->id, 'classe_id' => $classeA2->id,
            'annee_scolaire_id' => $anneeA->id, 'type' => 'nouvelle', 'statut' => StatutInscription::ACTIVE->value,
            'date_inscription' => '2025-09-16', 'created_at' => now(), 'updated_at' => now(),
        ]);

        ParentEleve::create(['etablissement_id' => $etabA->id, 'user_id' => $parentAUser->id, 'nom' => 'PARENT', 'prenoms' => 'A', 'telephone' => '+2290197000001']);

        // 1. Dir A ne peut pas créer un QCM sur la classe de l'école B (IDOR cross-tenant -> 403)
        Sanctum::actingAs($dirA);
        $this->postJson('/api/qcms', [
            'classe_id' => $classeB1->id,
            'matiere_id' => $matA->id,
            'titre' => 'QCM interdit',
            'questions' => [['enonce' => 'Q?', 'options' => ['A', 'B'], 'bonne_reponse_index' => 0]],
        ])->assertForbidden();

        // 2. Dir A crée un QCM sur classeA1 -> élève de classeA2 ne peut pas composer (403)
        $qcmId = $this->postJson('/api/qcms', [
            'classe_id' => $classeA1->id,
            'matiere_id' => $matA->id,
            'titre' => 'QCM classe A1',
            'questions' => [['enonce' => 'Q?', 'options' => ['A', 'B'], 'bonne_reponse_index' => 0]],
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($eleveAutreUser);
        $this->postJson("/api/qcms/{$qcmId}/soumettre", ['reponses' => []])->assertForbidden();

        // 3. Dir A dépose un PDF sur classeA1 -> parent sans enfant dans classeA1 ne peut pas télécharger (403)
        Sanctum::actingAs($dirA);
        $resId = $this->post('/api/ressources', [
            'classe_id' => $classeA1->id,
            'categorie' => 'cours',
            'titre' => 'Cours privé classe A1',
            'fichier' => UploadedFile::fake()->create('secret.pdf', 50, 'application/pdf'),
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($parentAUser);
        $this->get("/api/ressources/{$resId}/telecharger")->assertForbidden();

        // 4. Parent A ne peut pas demander un RDV avec Dir B (cross-tenant -> 403)
        $this->postJson('/api/rendez-vous', [
            'enseignant_user_id' => $dirB->id,
            'date_rdv' => '2026-03-10',
            'heure_debut' => '10:00',
            'motif' => 'Test cross-tenant',
        ])->assertForbidden();

        // 5. Parent A crée un RDV avec Dir A, mais ne peut PAS le confirmer lui-même (403)
        $rdvId = $this->postJson('/api/rendez-vous', [
            'enseignant_user_id' => $dirA->id,
            'date_rdv' => '2026-03-10',
            'heure_debut' => '10:00',
            'motif' => 'Point trimestre',
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/rendez-vous/{$rdvId}/statut", ['statut' => 'confirme'])->assertForbidden();
    }
}
