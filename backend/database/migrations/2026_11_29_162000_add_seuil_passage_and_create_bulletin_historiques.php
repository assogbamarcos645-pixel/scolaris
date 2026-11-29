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
        Schema::table('etablissements', function (Blueprint $table) {
            $table->decimal('seuil_passage', 4, 2)->default(10.00);
        });

        Schema::create('bulletin_historiques', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bulletin_id')
                ->constrained('bulletins')
                ->cascadeOnDelete();
            $table->string('ancien_statut', 20);
            $table->string('nouveau_statut', 20);
            $table->string('motif', 255);
            $table->foreignId('modifie_par')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bulletin_historiques');

        Schema::table('etablissements', function (Blueprint $table) {
            $table->dropColumn('seuil_passage');
        });
    }
};
