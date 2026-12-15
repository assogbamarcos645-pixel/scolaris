<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions_mobile_money', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
            $table->foreignId('annee_scolaire_id')->constrained('annees_scolaires')->cascadeOnDelete();
            $table->foreignId('eleve_id')->constrained('eleves')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('parents')->nullOnDelete();
            $table->foreignId('echeance_id')->nullable()->constrained('echeances')->nullOnDelete();
            $table->foreignId('paiement_id')->nullable()->constrained('paiements')->nullOnDelete();
            $table->string('reference', 64)->unique();
            $table->string('provider', 32)->default('sandbox'); // sandbox | fedapay | kkiapay
            $table->string('operateur', 32); // mtn_momo | moov_money | celtiis_cash
            $table->string('telephone', 30);
            $table->unsignedBigInteger('montant_fcfa');
            $table->string('statut', 24)->default('en_attente'); // en_attente | reussie | echouee | annulee
            $table->json('payload_webhook')->nullable();
            $table->timestamp('confirme_le')->nullable();
            $table->timestamps();

            $table->index(['etablissement_id', 'eleve_id', 'statut'], 'tmm_etab_eleve_statut_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions_mobile_money');
    }
};
