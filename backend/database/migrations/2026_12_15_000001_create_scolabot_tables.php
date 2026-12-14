<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scolabot_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('etablissement_id')->nullable()->constrained('etablissements')->nullOnDelete();
            $table->string('titre', 160)->default('Nouvelle discussion');
            $table->timestamp('dernier_message_le')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'dernier_message_le']);
        });

        Schema::create('scolabot_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('scolabot_conversations')->cascadeOnDelete();
            $table->string('auteur', 20); // user | assistant
            $table->text('contenu');
            $table->string('intention', 80)->nullable();
            $table->json('donnees')->nullable(); // cartes KPI, tableaux, sources, suggestions de suivi
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scolabot_messages');
        Schema::dropIfExists('scolabot_conversations');
    }
};
