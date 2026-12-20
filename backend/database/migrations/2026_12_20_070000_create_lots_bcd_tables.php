<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pointages_qr')) {
            Schema::create('pointages_qr', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->string('type_personne', 20)->default('eleve'); // eleve | enseignant
                $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
                $table->foreignId('enseignant_id')->nullable()->constrained('enseignants')->nullOnDelete();
                $table->string('code_scanne', 100);
                $table->date('date_pointage');
                $table->time('heure_entree');
                $table->string('statut', 20)->default('present'); // present | retard
                $table->foreignId('scanne_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('evenements_calendrier')) {
            Schema::create('evenements_calendrier', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->string('titre', 180);
                $table->string('type', 30)->default('reunion'); // vacances | composition | examen | reunion | sortie | autre
                $table->date('date_debut');
                $table->date('date_fin')->nullable();
                $table->string('lieu', 140)->nullable();
                $table->text('description')->nullable();
                $table->unsignedInteger('frais_participation_fcfa')->default(0);
                $table->boolean('public_vitrine')->default(false);
                $table->foreignId('cree_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('rendez_vous')) {
            Schema::create('rendez_vous', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('parent_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('enseignant_user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
                $table->date('date_rdv');
                $table->string('heure_debut', 5);
                $table->string('heure_fin', 5)->nullable();
                $table->string('motif', 255);
                $table->string('statut', 20)->default('demande'); // demande | confirme | refuse | termine
                $table->string('reponse_enseignant', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('autorisations_sortie')) {
            Schema::create('autorisations_sortie', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->date('date_sortie');
                $table->string('heure_sortie', 5);
                $table->string('motif', 255);
                $table->string('personne_accompagnante', 140)->nullable();
                $table->string('statut', 20)->default('validee'); // en_attente | validee | refusee
                $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('parent_notifie_le')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('materiels_inventaire')) {
            Schema::create('materiels_inventaire', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->string('designation', 180);
                $table->string('categorie', 80)->default('Equipement');
                $table->unsignedInteger('quantite')->default(1);
                $table->string('etat', 30)->default('bon'); // neuf | bon | usage | hors_service
                $table->string('responsable', 140)->nullable();
                $table->string('localisation', 140)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('remises')) {
            Schema::table('remises', function (Blueprint $table) {
                if (! Schema::hasColumn('remises', 'justificatif_nom')) {
                    $table->string('justificatif_nom', 255)->nullable();
                }
                if (! Schema::hasColumn('remises', 'plafond_annuel_fcfa')) {
                    $table->unsignedBigInteger('plafond_annuel_fcfa')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('remises')) {
            Schema::table('remises', function (Blueprint $table) {
                foreach (['plafond_annuel_fcfa', 'justificatif_nom'] as $col) {
                    if (Schema::hasColumn('remises', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        Schema::dropIfExists('materiels_inventaire');
        Schema::dropIfExists('autorisations_sortie');
        Schema::dropIfExists('rendez_vous');
        Schema::dropIfExists('evenements_calendrier');
        Schema::dropIfExists('pointages_qr');
    }
};
