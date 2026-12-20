<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('messages_directs')) {
            Schema::create('messages_directs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('etablissement_id')->constrained('etablissements')->cascadeOnDelete();
                $table->foreignId('expediteur_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('destinataire_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('eleve_id')->nullable()->constrained('eleves')->nullOnDelete();
                $table->string('objet', 180);
                $table->text('contenu');
                $table->timestamp('lu_le')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['etablissement_id', 'destinataire_id', 'lu_le'], 'idx_msg_direct_dest_lu');
                $table->index(['etablissement_id', 'expediteur_id'], 'idx_msg_direct_exp');
            });
        }

        if (Schema::hasTable('faits_eleves')) {
            Schema::table('faits_eleves', function (Blueprint $table) {
                if (! Schema::hasColumn('faits_eleves', 'type_sanction')) {
                    $table->string('type_sanction', 40)->nullable()->after('gravite');
                }
                if (! Schema::hasColumn('faits_eleves', 'decision_prise')) {
                    $table->string('decision_prise', 255)->nullable()->after('type_sanction');
                }
                if (! Schema::hasColumn('faits_eleves', 'parent_notifie_le')) {
                    $table->timestamp('parent_notifie_le')->nullable()->after('visible_parent');
                }
            });
        }

        if (! Schema::hasTable('journaux_audit')) {
            Schema::create('journaux_audit', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('etablissement_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('user_nom', 140)->default('Système');
                $table->string('user_role', 50)->nullable();
                $table->string('action', 80)->index();
                $table->string('entite_type', 80)->index();
                $table->unsignedBigInteger('entite_id')->nullable();
                $table->string('resume', 255);
                $table->json('details')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();

                $table->index(['etablissement_id', 'created_at'], 'idx_audit_etab_date');
            });
        }

        if (! Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('etablissement_id')->nullable()->index();
                $table->text('endpoint');
                $table->string('endpoint_hash', 64);
                $table->string('public_key', 255)->nullable();
                $table->string('auth_token', 255)->nullable();
                $table->string('content_encoding', 32)->default('aes128gcm');
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'endpoint_hash'], 'uniq_push_user_endpoint');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('journaux_audit');

        if (Schema::hasTable('faits_eleves')) {
            Schema::table('faits_eleves', function (Blueprint $table) {
                foreach (['parent_notifie_le', 'decision_prise', 'type_sanction'] as $col) {
                    if (Schema::hasColumn('faits_eleves', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('messages_directs');
    }
};
