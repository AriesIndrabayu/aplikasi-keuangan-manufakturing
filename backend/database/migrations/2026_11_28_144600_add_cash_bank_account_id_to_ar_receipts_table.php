<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ar_receipts', function (Blueprint $table) {
            $table->foreignId('cash_bank_account_id')
                ->nullable()
                ->after('amount')
                ->constrained('cash_bank_accounts')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ar_receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_bank_account_id');
        });
    }
};
