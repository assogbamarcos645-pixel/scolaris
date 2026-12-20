<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Devoirs & Ressources pédagogiques PDF
        if (! Schema::hasTable('ressources_pedagogiques')) {
            Schema::create('ressources_pedagogiques', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('classe_id')->constrained('classes')->cascadeOnDelete();
                $table->foreignId('matiere_id')->nullable()->constrained('matieres')->nullOnDelete();
                $table->foreignId('auteur_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('categorie', 30)->default('cours'); // cours | exercice | corrige | annale
                $table->string('titre', 180);
                $table->text('description')->nullable();
                $table->string('fichier_path', 255);
                $table->string('fichier_nom_original', 255);
                $table->string('fichier_mime', 100)->default('application/pdf');
                $table->unsignedBigInteger('fichier_taille')->default(0);
                $table->date('date_limite')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['etablissement_id', 'classe_id'], 'idx_ressources_etab_classe');
            });
        }

        // 2. Dossier de santé de l'élève + Visites infirmerie
        if (! Schema::hasTable('dossiers_sante')) {
            Schema::create('dossiers_sante', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('eleve_id')->unique()->constrained('eleves')->cascadeOnDelete();
                $table->string('groupe_sanguin', 10)->nullable();
                $table->text('allergies')->nullable();
                $table->text('pathologies_chroniques')->nullable();
                $table->text('traitements_en_cours')->nullable();
                $table->text('vaccinations')->nullable();
                $table->string('contact_urgence_nom', 140)->nullable();
                $table->string('contact_urgence_telephone', 40)->nullable();
                $table->string('medecin_traitant', 140)->nullable();
                $table->text('observations')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('visites_infirmerie')) {
            Schema::create('visites_infirmerie', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->foreignId('enregistre_par')->nullable()->constrained('users')->nullOnDelete();
                $table->date('date_visite');
                $table->string('motif', 180);
                $table->text('soins_prodigues')->nullable();
                $table->string('orientation', 120)->nullable(); // retour_classe | repos | transfert_hopital | retour_domicile
                $table->boolean('parent_prevenu')->default(false);
                $table->timestamps();
            });
        }

        // 3. Bibliothèque, Cantine & Transport scolaire
        if (! Schema::hasTable('livres')) {
            Schema::create('livres', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->string('titre', 180);
                $table->string('auteur', 140)->nullable();
                $table->string('isbn', 40)->nullable();
                $table->string('categorie', 80)->nullable();
                $table->unsignedInteger('exemplaires_total')->default(1);
                $table->unsignedInteger('exemplaires_disponibles')->default(1);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('prets_livres')) {
            Schema::create('prets_livres', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('livre_id')->constrained('livres')->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->date('date_emprunt');
                $table->date('date_retour_prevue');
                $table->date('date_retour_effective')->nullable();
                $table->string('statut', 20)->default('en_cours'); // en_cours | rendu
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('abonnements_cantine')) {
            Schema::create('abonnements_cantine', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->string('formule', 40)->default('mensuelle'); // mensuelle | trimestrielle | annuelle
                $table->unsignedInteger('montant_fcfa')->default(0);
                $table->date('date_debut');
                $table->date('date_fin');
                $table->string('regime_alimentaire', 180)->nullable();
                $table->string('statut', 20)->default('actif'); // actif | expire | suspendu
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('lignes_transport')) {
            Schema::create('lignes_transport', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->string('nom', 120);
                $table->string('quartiers_desservis', 255);
                $table->string('chauffeur_nom', 120)->nullable();
                $table->string('chauffeur_telephone', 40)->nullable();
                $table->unsignedInteger('tarif_mensuel_fcfa')->default(0);
                $table->unsignedInteger('capacite')->default(40);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('abonnements_transport')) {
            Schema::create('abonnements_transport', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('ligne_transport_id')->constrained('lignes_transport')->cascadeOnDelete();
                $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
                $table->string('point_arret', 140)->nullable();
                $table->string('statut', 20)->default('actif');
                $table->timestamps();
            });
        }

        // 4. Gestion des abonnements SaaS & Facturation
        if (! Schema::hasTable('abonnements_saas')) {
            Schema::create('abonnements_saas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->unique()->constrained('etablissements')->cascadeOnDelete();
                $table->string('plan', 30)->default('essai'); // essai | standard | professionnel | etablissement
                $table->string('statut', 20)->default('essai'); // essai | actif | suspendu | expire
                $table->unsignedInteger('limite_eleves')->default(150);
                $table->unsignedInteger('montant_mensuel_fcfa')->default(0);
                $table->date('date_debut');
                $table->date('date_fin')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('factures_saas')) {
            Schema::create('factures_saas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('abonnement_saas_id')->constrained('abonnements_saas')->cascadeOnDelete();
                $table->string('numero', 60)->unique();
                $table->string('periode_libelle', 100);
                $table->unsignedInteger('montant_fcfa');
                $table->string('statut', 20)->default('en_attente'); // en_attente | payee | annulee
                $table->date('date_echeance');
                $table->timestamp('payee_le')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('factures_saas');
        Schema::dropIfExists('abonnements_saas');
        Schema::dropIfExists('abonnements_transport');
        Schema::dropIfExists('lignes_transport');
        Schema::dropIfExists('abonnements_cantine');
        Schema::dropIfExists('prets_livres');
        Schema::dropIfExists('livres');
        Schema::dropIfExists('visites_infirmerie');
        Schema::dropIfExists('dossiers_sante');
        Schema::dropIfExists('ressources_pedagogiques');
    }
};
