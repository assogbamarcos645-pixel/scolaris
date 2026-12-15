<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('depenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->string('categorie', 40); // salaires | electricite_eau | fournitures | maintenance | loyer | autre
            $table->string('libelle', 180);
            $table->unsignedBigInteger('montant_fcfa');
            $table->date('date_depense');
            $table->string('mode_reglement', 30)->default('especes');
            $table->string('beneficiaire', 150)->nullable();
            $table->string('reference', 80)->nullable();
            $table->foreignId('saisi_par_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['etablissement_id', 'annee_scolaire_id', 'categorie'], 'dep_etab_annee_cat_idx');
        });

        Schema::create('budgets_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->string('categorie', 40);
            $table->unsignedBigInteger('montant_prevu_fcfa')->default(0);
            $table->timestamps();

            $table->unique(['etablissement_id', 'annee_scolaire_id', 'categorie'], 'bc_etab_annee_cat_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets_categories');
        Schema::dropIfExists('depenses');
    }
};
