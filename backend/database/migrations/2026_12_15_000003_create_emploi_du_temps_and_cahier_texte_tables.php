<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creneaux_emploi_du_temps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->unsignedTinyInteger('jour_semaine'); // 1=Lundi .. 6=Samedi
            $table->string('heure_debut', 5); // HH:MM
            $table->string('heure_fin', 5);   // HH:MM
            $table->string('salle', 60)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['etablissement_id', 'annee_scolaire_id', 'classe_id'], 'edt_etab_annee_classe_idx');
            $table->index(['etablissement_id', 'enseignant_id', 'jour_semaine'], 'edt_etab_ens_jour_idx');
        });

        Schema::create('cahiers_texte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
            $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
            $table->date('date_seance');
            $table->string('titre', 180);
            $table->text('contenu');
            $table->text('devoirs')->nullable();
            $table->date('date_limite_devoir')->nullable();
            $table->boolean('publie')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['etablissement_id', 'classe_id', 'date_seance'], 'ct_etab_classe_date_idx');
            $table->index(['etablissement_id', 'enseignant_id'], 'ct_etab_ens_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cahiers_texte');
        Schema::dropIfExists('creneaux_emploi_du_temps');
    }
};
