<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pre_inscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->nullable()->constrained('annees_scolaires')->nullOnDelete();
            $table->foreignId('niveau_souhaite_id')->nullable()->constrained('niveaux')->nullOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('nom_eleve', 100);
            $table->string('prenoms_eleve', 120);
            $table->string('sexe', 1); // M | F
            $table->date('date_naissance');
            $table->string('lieu_naissance', 120);
            $table->string('adresse', 255)->nullable();
            $table->string('nom_parent', 100);
            $table->string('prenoms_parent', 120);
            $table->string('telephone_parent', 30);
            $table->string('email_parent', 150)->nullable();
            $table->string('piece_justificative_nom', 180)->nullable();
            $table->longText('piece_justificative_data')->nullable();
            $table->string('piece_justificative_mime', 80)->nullable();
            $table->string('statut', 20)->default('en_attente'); // en_attente | validee | refusee
            $table->string('motif_refus', 255)->nullable();
            $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
            $table->foreignId('traite_par_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('traite_le')->nullable();
            $table->timestamps();

            $table->index(['etablissement_id', 'statut'], 'pre_etab_statut_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pre_inscriptions');
    }
};
