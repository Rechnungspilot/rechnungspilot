<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transaction_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('company_id');
            $table->string('name');
            $table->string('counterparty_iban', 34);
            $table->string('direction', 16);
            $table->unsignedInteger('contact_id');
            $table->unsignedInteger('item_id');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_executed_at')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies');
            $table->foreign('contact_id')->references('id')->on('contacts');
            $table->foreign('item_id')->references('id')->on('items');
            $table->unique(['company_id', 'counterparty_iban', 'direction'], 'transaction_rules_identity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_rules');
    }
};
