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
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')
                ->constrained('evaluations')
                ->cascadeOnDelete();
            $table->foreignId('eleve_id')
                ->constrained('eleves')
                ->cascadeOnDelete();
            $table->decimal('valeur', 5, 2)->nullable();
            $table->boolean('absent')->default(false);
            $table->string('observation', 255)->nullable();
            $table->foreignId('saisi_par')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamps();

            $table->unique(['evaluation_id', 'eleve_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
