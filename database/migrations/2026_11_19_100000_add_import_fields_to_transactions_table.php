<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('source_provider', 64)->nullable()->after('account_id');
            $table->string('external_id', 191)->nullable()->after('source_provider');
            $table->string('source_type', 100)->nullable()->after('type');
            $table->char('currency', 3)->nullable()->after('amount');
            $table->string('classification', 32)->default('unclassified')->after('iban');
            $table->unique(['account_id', 'source_provider', 'external_id'], 'transactions_source_identity');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique('transactions_source_identity');
            $table->dropColumn(['source_provider', 'external_id', 'source_type', 'currency', 'classification']);
        });
    }
};
