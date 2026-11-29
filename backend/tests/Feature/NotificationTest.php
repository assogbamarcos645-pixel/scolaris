<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TypeEtablissement;
use App\Models\Etablissement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private Etablissement $etablissement;
    private User $user1;
    private User $user2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->etablissement = Etablissement::create([
            'nom' => 'Collège Test Notifications',
            'type' => TypeEtablissement::CPEG,
            'code' => 'CTN-01',
            'email' => 'contact@ctn.bj',
            'statut' => true,
        ]);

        $this->user1 = User::create([
            'etablissement_id' => $this->etablissement->id,
            'name' => 'Utilisateur Un',
            'email' => 'user1@ctn.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
        ]);

        $this->user2 = User::create([
            'etablissement_id' => $this->etablissement->id,
            'name' => 'Utilisateur Deux',
            'email' => 'user2@ctn.bj',
            'password' => bcrypt('password'),
            'role' => Role::PARENT,
            'statut' => true,
        ]);
    }

    public function test_utilisateur_peut_lister_ses_notifications_avec_non_lues_en_premier(): void
    {
        // Notification lue créée plus récemment
        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user1->id,
            'data' => ['titre' => 'Notification lue récente'],
            'read_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Notification non lue créée plus tôt
        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user1->id,
            'data' => ['titre' => 'Notification non lue plus ancienne'],
            'read_at' => null,
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        // Notification pour user 2
        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user2->id,
            'data' => ['titre' => 'Notification de user 2'],
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($this->user1);

        $response = $this->getJson('/api/notifications');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        // La première doit être la non-lue
        $data = $response->json('data');
        $this->assertNull($data[0]['read_at']);
        $this->assertEquals('Notification non lue plus ancienne', $data[0]['data']['titre']);
        $this->assertNotNull($data[1]['read_at']);
    }

    public function test_utilisateur_peut_marquer_une_notification_comme_lue(): void
    {
        $notif = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user1->id,
            'data' => ['titre' => 'À marquer comme lue'],
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($this->user1);

        $response = $this->postJson("/api/notifications/{$notif->id}/lue");

        $response->assertOk()
            ->assertJson(['message' => 'Notification marquée comme lue.']);

        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_utilisateur_ne_peut_pas_marquer_la_notification_d_un_autre_utilisateur(): void
    {
        $notifUser2 = DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user2->id,
            'data' => ['titre' => 'Notif User 2'],
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($this->user1);

        $response = $this->postJson("/api/notifications/{$notifUser2->id}/lue");

        $response->assertNotFound();
        $this->assertNull($notifUser2->fresh()->read_at);
    }

    public function test_utilisateur_peut_tout_marquer_comme_lu(): void
    {
        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user1->id,
            'data' => ['titre' => 'Notif 1'],
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user1->id,
            'data' => ['titre' => 'Notif 2'],
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($this->user1);

        $response = $this->postJson('/api/notifications/tout-lire');

        $response->assertOk()
            ->assertJson([
                'message' => 'Toutes les notifications ont été marquées comme lues.',
                'modifiees' => 2,
            ]);

        $this->assertEquals(0, $this->user1->unreadNotifications()->count());
    }

    public function test_compte_des_notifications_non_lues(): void
    {
        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user1->id,
            'data' => ['titre' => 'Notif non lue'],
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DatabaseNotification::create([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\RelancePaiementNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $this->user1->id,
            'data' => ['titre' => 'Notif lue'],
            'read_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($this->user1);

        $response = $this->getJson('/api/notifications/non-lues/count');

        $response->assertOk()
            ->assertJson(['count' => 1]);
    }
}
