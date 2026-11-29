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
        Schema::create('sessions_examens_blancs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')
                ->constrained('annees_scolaires')
                ->cascadeOnDelete();
            $table->string('nom', 150);
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions_examens_blancs');
    }
};
