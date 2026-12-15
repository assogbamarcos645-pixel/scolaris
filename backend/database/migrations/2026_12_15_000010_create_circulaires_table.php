<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circulaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->nullable()->constrained('annees_scolaires')->nullOnDelete();
            $table->foreignId('auteur_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cible', 24)->default('tous'); // tous | parents | enseignants | eleves | classe
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('titre', 180);
            $table->text('contenu');
            $table->string('priorite', 20)->default('normale'); // normale | importante | urgente
            $table->timestamp('publie_le')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['etablissement_id', 'cible'], 'circ_etab_cible_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circulaires');
    }
};
