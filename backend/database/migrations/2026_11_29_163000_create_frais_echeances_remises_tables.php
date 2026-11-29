<?php

use App\Enums\TypeFrais;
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
        Schema::create('frais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->foreignId('niveau_id')
                ->nullable()
                ->constrained('niveaux')
                ->nullOnDelete();
            $table->string('libelle', 150);
            $table->string('type', 20)->default(TypeFrais::SCOLARITE->value);
            $table->bigInteger('montant');
            $table->boolean('obligatoire')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['annee_scolaire_id', 'niveau_id'], 'frais_annee_niveau_idx');
        });

        Schema::create('echeances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('frais_id')
                ->constrained('frais')
                ->cascadeOnDelete();
            $table->string('libelle', 100);
            $table->bigInteger('montant');
            $table->date('date_limite');
            $table->integer('ordre')->default(1);
            $table->timestamps();

            $table->index(['frais_id', 'ordre'], 'echeances_frais_ordre_idx');
        });

        Schema::create('remises', function (Blueprint $table) {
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
            $table->foreignId('frais_id')
                ->nullable()
                ->constrained('frais')
                ->nullOnDelete();
            $table->bigInteger('montant');
            $table->string('motif', 255);
            $table->foreignId('accordee_par_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['eleve_id', 'annee_scolaire_id'], 'remises_eleve_annee_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('remises');
        Schema::dropIfExists('echeances');
        Schema::dropIfExists('frais');
    }
};
