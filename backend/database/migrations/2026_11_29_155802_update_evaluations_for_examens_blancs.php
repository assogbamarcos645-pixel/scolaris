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
        Schema::table('evaluations', function (Blueprint $table) {
            $table->unsignedBigInteger('periode_id')->nullable()->change();
            $table->foreignId('session_examen_blanc_id')
                ->nullable()
                ->after('periode_id')
                ->constrained('sessions_examens_blancs')
                ->cascadeOnDelete();

            $table->index(['classe_id', 'matiere_id', 'session_examen_blanc_id'], 'evaluations_classe_matiere_session_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropIndex('evaluations_classe_matiere_session_idx');
            $table->dropForeign(['session_examen_blanc_id']);
            $table->dropColumn('session_examen_blanc_id');
            $table->unsignedBigInteger('periode_id')->nullable(false)->change();
        });
    }
};
