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
        // Table standard des notifications Laravel
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        // Table de traçabilité de chaque envoi de notification (in-app, mail, sms)
        Schema::create('notification_envois', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etablissement_id')
                ->constrained('etablissements')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('notifiable_id');
            $table->string('notifiable_type')->default('App\\Models\\User');
            $table->string('type'); // ex: 'relance_paiement'
            $table->string('canal'); // 'database', 'mail', 'sms'
            $table->string('statut'); // 'envoye', 'echec', 'ignore'
            $table->text('erreur')->nullable();
            $table->string('reference_type')->nullable(); // ex: 'echeance', 'eleve'
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['etablissement_id', 'created_at']);
            $table->index(['reference_type', 'reference_id', 'created_at']);
            $table->index(['notifiable_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_envois');
        Schema::dropIfExists('notifications');
    }
};
