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
        Schema::create('eleves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->string('matricule', 50)->nullable();
            $table->string('nom', 100);
            $table->string('prenoms', 150);
            $table->string('sexe', 1);
            $table->date('date_naissance');
            $table->string('lieu_naissance', 120);
            $table->string('adresse', 255)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['etablissement_id', 'matricule']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('eleves');
    }
};
