<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ap_payments', function (Blueprint $table) {
            $table->foreignId('cash_bank_transaction_id')
                ->nullable()
                ->unique()
                ->constrained('cash_bank_transactions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ap_payments', function (Blueprint $table) {
            $table->dropForeign(['cash_bank_transaction_id']);
            $table->dropUnique([
                'ap_payments_cash_bank_transaction_id_unique',
            ]);
            $table->dropColumn('cash_bank_transaction_id');
        });
    }
};
