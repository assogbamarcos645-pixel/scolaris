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
        Schema::create('matiere_niveau', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matiere_id')
                ->constrained('matieres')
                ->cascadeOnDelete();
            $table->foreignId('niveau_id')
                ->constrained('niveaux')
                ->cascadeOnDelete();
            $table->decimal('coefficient', 4, 2);
            $table->timestamps();

            $table->unique(['matiere_id', 'niveau_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('matiere_niveau');
    }
};
