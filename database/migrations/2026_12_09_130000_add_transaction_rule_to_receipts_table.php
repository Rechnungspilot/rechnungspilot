<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('created_by_transaction_rule_id')
                ->nullable()
                ->after('receipt_id')
                ->constrained('transaction_rules', indexName: 'receipts_transaction_rule_foreign');
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropForeign('receipts_transaction_rule_foreign');
            $table->dropColumn('created_by_transaction_rule_id');
        });
    }
};
