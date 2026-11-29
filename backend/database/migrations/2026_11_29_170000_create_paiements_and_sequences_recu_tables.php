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
        // Table de séquence pour la numérotation atomique des reçus de paiement
        Schema::create('sequences_recu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('annee');
            $table->unsignedInteger('dernier_numero')->default(0);
            $table->timestamps();

            $table->unique(['etablissement_id', 'annee_scolaire_id']);
        });

        // Table des paiements de frais scolaires
        Schema::create('paiements', function (Blueprint $table) {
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
            $table->foreignId('frais_id')
                ->constrained('frais')
                ->cascadeOnDelete();
            $table->foreignId('echeance_id')
                ->nullable()
                ->constrained('echeances')
                ->nullOnDelete();
            $table->bigInteger('montant');
            $table->string('mode');
            $table->string('reference')->nullable();
            $table->date('date_paiement');
            $table->string('numero_recu');
            $table->string('statut')->default('valide');
            $table->foreignId('annule_par_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->text('motif_annulation')->nullable();
            $table->timestamp('annule_le')->nullable();
            $table->foreignId('recu_par_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['etablissement_id', 'annee_scolaire_id', 'numero_recu']);
            $table->index(['eleve_id', 'annee_scolaire_id']);
            $table->index(['frais_id', 'statut']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('sequences_recu');
    }
};
