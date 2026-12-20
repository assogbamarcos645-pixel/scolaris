<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AnneeScolaire;
use App\Models\Classe;
use App\Models\Etablissement;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EmploiDuTempsVerrouillageTest extends TestCase
{
    use RefreshDatabase;

    public function test_edt_verrouille_bloque_modifications_regulieres_mais_autorise_rattrapages_et_seances_occasionnelles(): void
    {
        $etab = Etablissement::create([
            'nom' => 'Collège Verrou EDT',
            'code' => 'EDT-LOCK-01',
            'type' => 'ceg',
            'actif' => true,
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
            'regime' => 'trimestriel',
            'est_courante' => true,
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

        Sanctum::actingAs($directeur);

        // 1. Avant verrouillage : création d'un créneau régulier OK
        $resReg = $this->postJson('/api/emploi-du-temps', [
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'jour_semaine' => 1,
            'heure_debut' => '08:00',
            'heure_fin' => '10:00',
            'salle' => 'Salle A1',
        ]);
        $resReg->assertCreated();
        $regId = $resReg->json('data.id');

        // 2. Verrouillage officiel de l'emploi du temps pour l'année
        $resLock = $this->postJson('/api/emploi-du-temps/verrouiller', [
            'classe_id' => $classe->id,
        ]);
        $resLock->assertOk()->assertJsonPath('data.edt_verrouille', true);

        // 3. Après verrouillage : ajout d'un cours régulier REFUSÉ (422)
        $this->postJson('/api/emploi-du-temps', [
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'jour_semaine' => 2,
            'heure_debut' => '08:00',
            'heure_fin' => '10:00',
            'type_seance' => 'regulier',
        ])->assertStatus(422);

        // 4. Après verrouillage : suppression d'un cours régulier REFUSÉE (422)
        $this->deleteJson("/api/emploi-du-temps/{$regId}")->assertStatus(422);

        // 5. Après verrouillage : génération auto REFUSÉE (422)
        $this->postJson('/api/emploi-du-temps/generer-auto', [
            'classe_id' => $classe->id,
        ])->assertStatus(422);

        // 6. Après verrouillage : ajout d'un cours de rattrapage avec date & motif AUTORISÉ (201)
        $resRatt = $this->postJson('/api/emploi-du-temps', [
            'classe_id' => $classe->id,
            'matiere_id' => $matiere->id,
            'jour_semaine' => 6,
            'heure_debut' => '09:00',
            'heure_fin' => '11:00',
            'salle' => 'Salle A1',
            'type_seance' => 'rattrapage',
            'date_specifique' => '2026-02-14',
            'motif' => 'Rattrapage suite à absence du 05/02',
        ]);
        $resRatt->assertCreated()
            ->assertJsonPath('data.type_seance', 'rattrapage')
            ->assertJsonPath('data.date_specifique', '2026-02-14');

        // 7. Suppression d'une séance de rattrapage AUTORISÉE (200)
        $rattId = $resRatt->json('data.id');
        $this->deleteJson("/api/emploi-du-temps/{$rattId}")->assertOk();
    }
}
