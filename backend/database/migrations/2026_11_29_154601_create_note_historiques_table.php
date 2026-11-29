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
        Schema::create('note_historiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')
                ->constrained('notes')
                ->cascadeOnDelete();
            $table->decimal('ancienne_valeur', 5, 2)->nullable();
            $table->decimal('nouvelle_valeur', 5, 2)->nullable();
            $table->boolean('ancien_absent')->default(false);
            $table->boolean('nouvel_absent')->default(false);
            $table->foreignId('modifie_par')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('motif', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('note_historiques');
    }
};
