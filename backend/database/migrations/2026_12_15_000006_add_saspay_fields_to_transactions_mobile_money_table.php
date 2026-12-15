<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions_mobile_money', function (Blueprint $table) {
            $table->string('provider_transaction_id', 120)->nullable()->after('reference')->index();
            $table->string('checkout_url', 500)->nullable()->after('statut');
        });
    }

    public function down(): void
    {
        Schema::table('transactions_mobile_money', function (Blueprint $table) {
            $table->dropColumn(['provider_transaction_id', 'checkout_url']);
        });
    }
};
