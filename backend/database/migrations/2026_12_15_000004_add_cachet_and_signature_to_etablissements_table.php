<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('etablissements', function (Blueprint $table) {
            $table->longText('cachet_data')->nullable()->after('logo_mime');
            $table->string('cachet_mime', 60)->nullable()->after('cachet_data');
            $table->longText('signature_data')->nullable()->after('cachet_mime');
            $table->string('signature_mime', 60)->nullable()->after('signature_data');
            $table->string('signataire_nom', 150)->nullable()->after('signature_mime');
        });
    }

    public function down(): void
    {
        Schema::table('etablissements', function (Blueprint $table) {
            $table->dropColumn([
                'cachet_data',
                'cachet_mime',
                'signature_data',
                'signature_mime',
                'signataire_nom',
            ]);
        });
    }
};
