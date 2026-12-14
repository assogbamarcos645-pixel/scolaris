<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faits_eleves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('auteur_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('date_fait');
            $table->string('type', 30)->default('pedagogique'); // discipline, felicitation, pedagogique, sante, administratif
            $table->string('gravite', 20)->default('info'); // info, attention, urgent
            $table->string('titre', 180);
            $table->text('description');
            $table->boolean('visible_parent')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['etablissement_id', 'eleve_id', 'date_fait'], 'faits_eleves_etab_eleve_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faits_eleves');
    }
};
