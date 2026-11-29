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
            $table->unsignedSmallInteger('seuil_absences_notification')->default(3);
            $table->unsignedSmallInteger('delai_relances_jours')->default(7);
            $table->json('canaux_notification_actifs')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('etablissements', function (Blueprint $table) {
            $table->dropColumn([
                'seuil_absences_notification',
                'delai_relances_jours',
                'canaux_notification_actifs',
            ]);
        });
    }
};
