<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Eleve;
use App\Models\Enseignant;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChantiersFinalisationTest extends TestCase
{
    use RefreshDatabase;

    public function test_utilisateur_peut_changer_son_mot_de_passe(): void
    {
        $user = User::factory()->create([
            'role' => Role::DIRECTEUR,
            'password' => 'AncienMotDePasse123!',
        ]);

        Sanctum::actingAs($user);

        // Mauvais mot de passe actuel -> 422
        $this->postJson('/api/password/change', [
            'current_password' => 'MauvaisPass!',
            'password' => 'NouveauMotDePasse456!',
            'password_confirmation' => 'NouveauMotDePasse456!',
        ])->assertStatus(422);

        // Bon mot de passe actuel -> 200 et hash mis à jour
        $this->postJson('/api/password/change', [
            'current_password' => 'AncienMotDePasse123!',
            'password' => 'NouveauMotDePasse456!',
            'password_confirmation' => 'NouveauMotDePasse456!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NouveauMotDePasse456!', (string) $user->fresh()->password));
    }

    public function test_photo_eleve_est_persistee_en_base_de_donnees(): void
    {
        Storage::fake('public');

        $etab = Etablissement::create([
            'nom' => 'CEG Akpakpa',
            'type' => 'ceg',
            'code' => 'CEG-AKP-PHOTO',
            'actif' => true,
        ]);
        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);
        $eleve = Eleve::create([
            'etablissement_id' => $etab->id,
            'matricule' => '2026-88001',
            'nom' => 'SOGLO',
            'prenoms' => 'Benoît',
            'sexe' => 'M',
            'date_naissance' => '2013-03-10',
            'lieu_naissance' => 'Cotonou',
        ]);

        Sanctum::actingAs($directeur);

        $file = UploadedFile::fake()->image('portrait.jpg', 200, 260);
        $res = $this->post("/api/eleves/{$eleve->id}/photo", ['photo' => $file]);
        $res->assertOk();

        $eleve->refresh();
        $this->assertNotNull($eleve->photo_data);
        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) $eleve->photoDataUri());
        $this->assertStringStartsWith('data:image/jpeg;base64,', (string) $res->json('photo_url'));

        // Suppression nettoie aussi la base
        $this->deleteJson("/api/eleves/{$eleve->id}/photo")->assertOk();
        $this->assertNull($eleve->fresh()->photo_data);
        $this->assertNull($eleve->fresh()->photoDataUri());
    }

    public function test_affectation_peut_ajouter_une_matiere_hors_programme_au_programme_de_la_classe(): void
    {
        $etab = Etablissement::create([
            'nom' => 'CEG Gbégamey',
            'type' => 'ceg',
            'code' => 'CEG-GBEG-AFF',
            'actif' => true,
        ]);
        $directeur = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::DIRECTEUR,
        ]);
        $annee = AnneeScolaire::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2025-2026',
            'regime' => 'semestriel',
            'date_debut' => '2025-09-15',
            'date_fin' => '2026-07-15',
            'est_courante' => true,
        ]);
        $niveau = Niveau::create([
            'etablissement_id' => $etab->id,
            'libelle' => '2nde',
            'cycle' => 'second_cycle',
            'ordre' => 5,
        ]);
        $classe = Classe::create([
            'etablissement_id' => $etab->id,
            'niveau_id' => $niveau->id,
            'annee_scolaire_id' => $annee->id,
            'libelle' => '2nde C1',
            'serie' => 'C',
            'effectif_max' => 45,
        ]);
        $matiere = Matiere::create([
            'etablissement_id' => $etab->id,
            'libelle' => 'Éducation Musicale',
            'code' => 'MUS',
            'categorie' => 'arts',
        ]);
        $userProf = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::ENSEIGNANT,
        ]);
        $enseignant = Enseignant::create([
            'etablissement_id' => $etab->id,
            'user_id' => $userProf->id,
            'nom' => 'HOUNKPATIN',
            'prenoms' => 'Alain',
            'sexe' => 'M',
            'specialite' => 'Musique',
        ]);

        Sanctum::actingAs($directeur);

        // Sans ajouter_au_programme -> 422
        $this->postJson('/api/affectations', [
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'annee_scolaire_id' => $annee->id,
        ])->assertStatus(422);

        // Avec ajouter_au_programme = true -> 201 et liaison créée dans matiere_niveau
        $this->postJson('/api/affectations', [
            'enseignant_id' => $enseignant->id,
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'annee_scolaire_id' => $annee->id,
            'ajouter_au_programme' => true,
            'coefficient' => 2,
        ])->assertCreated();

        $this->assertTrue(
            DB::table('matiere_niveau')
                ->where('niveau_id', $niveau->id)
                ->where('matiere_id', $matiere->id)
                ->where('serie', 'C')
                ->where('coefficient', 2)
                ->exists()
        );
    }
}
