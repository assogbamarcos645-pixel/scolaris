<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploiementTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_endpoint(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson(['status' => 'ok']);
    }

    public function test_demo_seeder_est_idempotent(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseCount('etablissements', 1);
        $this->assertDatabaseCount('documents', 1);
        $this->assertDatabaseCount('bulletins', 1);
    }

    public function test_demo_seeder_executes_successfully(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseHas('etablissements', [
            'code' => 'DEMO-LYCEE',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'directeur.demo@scolaris.test',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'prof.maths.demo@scolaris.test',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'parent.demo@scolaris.test',
        ]);
    }
}
