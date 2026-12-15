<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enseignant_contrats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->string('type_contrat', 24)->default('vacataire'); // permanent | vacataire
            $table->unsignedBigInteger('salaire_mensuel_fcfa')->default(0);
            $table->unsignedInteger('taux_horaire_fcfa')->default(0);
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();

            $table->unique(['etablissement_id', 'enseignant_id'], 'ec_etab_ens_unique');
        });

        Schema::create('pointages_heures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->constrained('enseignants')->cascadeOnDelete();
            $table->foreignId('classe_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('matiere_id')->nullable()->constrained('matieres')->nullOnDelete();
            $table->date('date_cours');
            $table->decimal('heures', 5, 2);
            $table->string('statut', 20)->default('en_attente'); // en_attente | valide
            $table->string('observation', 255)->nullable();
            $table->foreignId('valide_par_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['etablissement_id', 'enseignant_id', 'date_cours'], 'ph_etab_ens_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pointages_heures');
        Schema::dropIfExists('enseignant_contrats');
    }
};
