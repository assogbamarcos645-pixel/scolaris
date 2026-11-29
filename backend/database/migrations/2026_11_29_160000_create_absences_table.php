<?php

use App\Enums\TypeAbsence;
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
        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->foreignId('eleve_id')
                ->constrained('eleves')
                ->cascadeOnDelete();
            $table->foreignId('classe_id')
                ->constrained('classes')
                ->cascadeOnDelete();
            $table->foreignId('periode_id')
                ->constrained('periodes')
                ->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 20)->default(TypeAbsence::ABSENCE->value);
            $table->unsignedSmallInteger('duree_minutes')->nullable();
            $table->foreignId('matiere_id')
                ->nullable()
                ->constrained('matieres')
                ->nullOnDelete();
            $table->boolean('justifiee')->default(false);
            $table->string('motif', 255)->nullable();
            $table->foreignId('saisi_par_user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['eleve_id', 'periode_id'], 'absences_eleve_periode_idx');
            $table->index(['classe_id', 'date'], 'absences_classe_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absences');
    }
};
