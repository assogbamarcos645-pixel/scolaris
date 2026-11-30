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
        Schema::table('notification_envois', function (Blueprint $table) {
            $table->index(['reference_type', 'reference_id', 'statut'], 'idx_notif_envois_ref_statut');
            $table->index('created_at', 'idx_notif_envois_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notification_envois', function (Blueprint $table) {
            $table->dropIndex('idx_notif_envois_ref_statut');
            $table->dropIndex('idx_notif_envois_created_at');
        });
    }
};
