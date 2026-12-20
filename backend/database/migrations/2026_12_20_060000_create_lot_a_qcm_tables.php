<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // QCM et devoirs en ligne avec correction automatique
        if (! Schema::hasTable('qcms')) {
            Schema::create('qcms', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('matiere_id')->constrained('matieres')->cascadeOnDelete();
                $table->foreignId('periode_id')->nullable()->constrained('periodes')->nullOnDelete();
                $table->foreignId('evaluation_id')->nullable()->constrained('evaluations')->nullOnDelete();
                $table->foreignId('auteur_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('titre', 180);
                $table->text('consignes')->nullable();
                $table->unsignedInteger('duree_minutes')->default(30);
                $table->decimal('bareme', 5, 2)->default(20.00);
                $table->boolean('publie')->default(true);
                $table->date('date_limite')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (! Schema::hasTable('qcm_questions')) {
            Schema::create('qcm_questions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('qcm_id')->constrained('qcms')->cascadeOnDelete();
                $table->unsignedInteger('ordre')->default(1);
                $table->text('enonce');
                $table->json('options'); // ["Option A", "Option B", ...]
                $table->unsignedTinyInteger('bonne_reponse_index');
                $table->decimal('points', 5, 2)->default(1.00);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('qcm_tentatives')) {
            Schema::create('qcm_tentatives', function (Blueprint $table) {
                $table->id();
                $table->foreignId('qcm_id')->constrained('qcms')->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->json('reponses'); // { question_id: selected_index }
                $table->decimal('score_brut', 6, 2)->default(0);
                $table->decimal('score_max', 6, 2)->default(0);
                $table->decimal('note_sur_bareme', 5, 2)->default(0);
                $table->boolean('importe_dans_notes')->default(false);
                $table->timestamp('soumis_le')->useCurrent();
                $table->timestamps();

                $table->unique(['qcm_id', 'eleve_id'], 'uniq_qcm_eleve_tentative');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qcm_tentatives');
        Schema::dropIfExists('qcm_questions');
        Schema::dropIfExists('qcms');
    }
};
