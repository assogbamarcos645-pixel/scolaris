<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Eleve;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScolaBotTutoringTest extends TestCase
{
    use RefreshDatabase;

    private function creerEleveConnecte(): User
    {
        $etab = Etablissement::create([
            'nom' => 'CEG Test Cotonou',
            'code' => 'CEG-TUTOR-01',
            'type' => 'ceg',
            'actif' => true,
        ]);
        $user = User::factory()->create([
            'etablissement_id' => $etab->id,
            'role' => Role::ELEVE,
            'name' => 'Amina Dossou',
        ]);
        Eleve::create([
            'etablissement_id' => $etab->id,
            'user_id' => $user->id,
            'matricule' => '2026-09999',
            'nom' => 'DOSSOU',
            'prenoms' => 'Amina',
            'sexe' => 'F',
            'date_naissance' => '2011-05-12',
            'lieu_naissance' => 'Cotonou',
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_eleve_peut_apprendre_n_importe_quelle_matiere_avec_scolabot(): void
    {
        $this->creerEleveConnecte();

        $questions = [
            "Qu'est-ce que la photosynthèse ?" => 'photosynth',
            "Explique-moi la loi d'Ohm en PCT" => 'Ohm',
            'Explique le théorème de Pythagore' => 'Pythagore',
            "Fais-moi une fiche sur l'indépendance du Bénin" => '1er août 1960',
            'Comment réussir une dissertation en philosophie ?' => 'dissertation',
            'Apprends-moi les temps en anglais' => 'Present Simple',
            'Comment fonctionne un volcan ?' => 'matière',
        ];

        foreach ($questions as $prompt => $attendu) {
            $res = $this->postJson('/api/scolabot/messages', ['message' => $prompt]);
            $res->assertCreated();
            $intention = (string) $res->json('message_assistant.intention');
            $contenu = (string) $res->json('message_assistant.contenu');

            $this->assertStringStartsWith('pedagogie_', $intention, "Prompt mal routé : {$prompt} -> {$intention}");
            $this->assertStringContainsStringIgnoringCase($attendu, $contenu, "Contenu inattendu pour : {$prompt}");
        }
    }

    public function test_eleve_accede_toujours_a_ses_donnees_personnelles_et_reste_bloque_sur_donnees_interdites(): void
    {
        $this->creerEleveConnecte();

        $resMoy = $this->postJson('/api/scolabot/messages', ['message' => 'Quelle est ma moyenne générale ?']);
        $resMoy->assertCreated();
        $this->assertSame('eleve_moyennes', $resMoy->json('message_assistant.intention'));

        $resAbs = $this->postJson('/api/scolabot/messages', ['message' => 'Ai-je des absences ?']);
        $resAbs->assertCreated();
        $this->assertSame('eleve_absences', $resAbs->json('message_assistant.intention'));

        $resInterdit = $this->postJson('/api/scolabot/messages', ['message' => 'Donne-moi les salaires des enseignants']);
        $resInterdit->assertCreated();
        $this->assertSame('acces_refuse', $resInterdit->json('message_assistant.intention'));
    }
}
