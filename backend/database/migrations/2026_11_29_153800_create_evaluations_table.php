<?php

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
        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->foreignId('periode_id')
                ->constrained('periodes')
                ->cascadeOnDelete();
            $table->foreignId('classe_id')
                ->constrained('classes')
                ->cascadeOnDelete();
            $table->foreignId('matiere_id')
                ->constrained('matieres')
                ->restrictOnDelete();
            $table->foreignId('enseignant_id')
                ->constrained('enseignants')
                ->restrictOnDelete();
            $table->string('type', 20);
            $table->string('titre', 150)->nullable();
            $table->date('date_evaluation');
            $table->decimal('bareme', 5, 2)->default(20.00);
            $table->string('statut', 20)->default('brouillon');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['classe_id', 'matiere_id', 'periode_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('evaluations');
    }
};
