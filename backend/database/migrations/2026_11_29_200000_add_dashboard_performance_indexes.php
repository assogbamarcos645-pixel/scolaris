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
        Schema::table('absences', function (Blueprint $table) {
            $table->index(['eleve_id', 'justifiee', 'type'], 'idx_absences_eleve_justif_type');
            $table->index(['classe_id', 'justifiee'], 'idx_absences_classe_justif');
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->index('date_paiement', 'idx_paiements_date_paiement');
            $table->index(['etablissement_id', 'date_paiement'], 'idx_paiements_etab_date');
        });

        Schema::table('inscriptions', function (Blueprint $table) {
            $table->index(['classe_id', 'statut'], 'idx_inscriptions_classe_statut');
            $table->index(['annee_scolaire_id', 'statut'], 'idx_inscriptions_annee_statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('absences', function (Blueprint $table) {
            $table->dropIndex('idx_absences_eleve_justif_type');
            $table->dropIndex('idx_absences_classe_justif');
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->dropIndex('idx_paiements_date_paiement');
            $table->dropIndex('idx_paiements_etab_date');
        });

        Schema::table('inscriptions', function (Blueprint $table) {
            $table->dropIndex('idx_inscriptions_classe_statut');
            $table->dropIndex('idx_inscriptions_annee_statut');
        });
    }
};
