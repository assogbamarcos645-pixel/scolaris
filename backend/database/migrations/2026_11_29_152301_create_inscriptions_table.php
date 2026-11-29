<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('eleve_id')
                ->constrained('eleves')
                ->cascadeOnDelete();
            $table->foreignId('classe_id')
                ->constrained('classes')
                ->restrictOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('statut', 20)->default('active');
            $table->date('date_inscription');
            $table->text('observations')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['etablissement_id', 'annee_scolaire_id']);
            $table->index(['classe_id', 'statut']);
        });

        // Index unique partiel : un élève n'a qu'une seule inscription active non supprimée par année scolaire
        DB::statement(
            "CREATE UNIQUE INDEX inscriptions_eleve_annee_active_uq ON inscriptions (eleve_id, annee_scolaire_id) WHERE statut = 'active' AND deleted_at IS NULL"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscriptions');
    }
};
