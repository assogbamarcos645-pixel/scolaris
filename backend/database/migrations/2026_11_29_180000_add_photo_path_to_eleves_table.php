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
        if (! Schema::hasColumn('eleves', 'photo_path')) {
            Schema::table('eleves', function (Blueprint $table) {
                $table->string('photo_path', 255)->nullable()->after('actif');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('eleves', 'photo_path')) {
            Schema::table('eleves', function (Blueprint $table) {
                $table->dropColumn('photo_path');
            });
        }
    }
};
