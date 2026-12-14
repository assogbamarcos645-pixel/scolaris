<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->string('serie', 10)->nullable()->after('niveau_id');
            $table->index(['niveau_id', 'serie'], 'classes_niveau_serie_idx');
        });

        Schema::table('matiere_niveau', function (Blueprint $table) {
            $table->string('serie', 10)->nullable()->after('niveau_id');
            $table->dropUnique(['matiere_id', 'niveau_id']);
            $table->unique(['matiere_id', 'niveau_id', 'serie'], 'matiere_niveau_serie_unique');
            $table->index(['niveau_id', 'serie'], 'matiere_niveau_niveau_serie_idx');
        });
    }

    public function down(): void
    {
        Schema::table('matiere_niveau', function (Blueprint $table) {
            $table->dropIndex('matiere_niveau_niveau_serie_idx');
            $table->dropUnique('matiere_niveau_serie_unique');
            $table->dropColumn('serie');
            $table->unique(['matiere_id', 'niveau_id']);
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropIndex('classes_niveau_serie_idx');
            $table->dropColumn('serie');
        });
    }
};
