<?php

use App\Enums\StatutBulletin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bulletins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->foreignId('eleve_id')
                ->constrained('eleves')
                ->cascadeOnDelete();
            $table->foreignId('classe_id')
                ->constrained('classes')
                ->cascadeOnDelete();
            $table->foreignId('periode_id')
                ->nullable()
                ->constrained('periodes')
                ->cascadeOnDelete();
            $table->jsonb('snapshot');
            $table->text('appreciation_generale')->nullable();
            $table->string('decision', 150)->nullable();
            $table->string('statut', 20)->default(StatutBulletin::BROUILLON->value);
            $table->foreignId('valide_par')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('publie_le')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['classe_id', 'periode_id'], 'bulletins_classe_periode_idx');
            $table->index(['eleve_id', 'annee_scolaire_id'], 'bulletins_eleve_annee_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bulletins');
    }
};
