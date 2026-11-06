<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('cash_bank_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('document_number', 40)->unique();
            $table->date('transaction_date');
            $table->foreignId('source_account_id')->constrained('cash_bank_accounts')->restrictOnDelete();
            $table->foreignId('destination_account_id')->constrained('cash_bank_accounts')->restrictOnDelete();
            $table->foreignId('accounting_period_id')->constrained('accounting_periods')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 100)->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'posted', 'reversed'])->default('draft');
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->timestamp('posted_at')->nullable();
            // users.id is signed INT(11), not BIGINT UNSIGNED.
            $table->integer('posted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['transaction_date', 'status'], 'idx_cash_bank_transfers_date_status');
            $table->index(['source_account_id', 'transaction_date'], 'idx_cash_bank_transfers_source_date');
            $table->index(['destination_account_id', 'transaction_date'], 'idx_cash_bank_transfers_destination_date');
            $table->index('accounting_period_id', 'idx_cash_bank_transfers_period');
            $table->foreign('posted_by')->references('id')->on('users')->restrictOnDelete();
            $table->check('`amount` > 0', 'chk_cash_bank_transfers_amount_positive');
            $table->check('`source_account_id` <> `destination_account_id`', 'chk_cash_bank_transfers_different_accounts');
        });
    }
    public function down(): void { Schema::dropIfExists('cash_bank_transfers'); }
};
