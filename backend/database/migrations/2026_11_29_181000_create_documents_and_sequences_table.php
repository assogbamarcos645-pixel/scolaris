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
        // Table de séquence atomique pour chaque type de document par établissement et année scolaire
        Schema::create('sequences_document', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->string('type');
            $table->unsignedSmallInteger('annee');
            $table->unsignedInteger('dernier_numero')->default(0);
            $table->timestamps();

            $table->unique(['etablissement_id', 'annee_scolaire_id', 'type']);
        });

        // Table des documents administratifs émis
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('eleve_id')
                ->constrained('eleves')
                ->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->string('type');
            $table->string('numero');
            $table->string('token_verification', 64)->unique();
            $table->string('statut')->default('valide');
            $table->foreignId('emis_par')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamp('emis_le');
            $table->timestamp('revoque_le')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['etablissement_id', 'numero']);
            $table->index(['eleve_id', 'annee_scolaire_id']);
        });

        // Index unique partiel : un seul document valide par (eleve, annee, type)
        // Compatible PostgreSQL et SQLite (utilisé pour les tests)
        DB::statement("CREATE UNIQUE INDEX documents_eleve_annee_type_valide_unique ON documents (eleve_id, annee_scolaire_id, type) WHERE statut = 'valide' AND deleted_at IS NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::dropIfExists('sequences_document');
    }
};
