<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('cash_bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('document_number', 40)->unique();
            $table->enum('transaction_type', ['cash_in', 'cash_out', 'bank_in', 'bank_out']);
            $table->date('transaction_date');
            $table->foreignId('cash_bank_account_id')->constrained('cash_bank_accounts')->restrictOnDelete();
            $table->foreignId('contra_account_id')->constrained('accounts')->restrictOnDelete();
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
            $table->index(['transaction_date', 'transaction_type', 'status'], 'idx_cash_bank_transactions_date_type_status');
            $table->index(['cash_bank_account_id', 'transaction_date'], 'idx_cash_bank_transactions_account_date');
            $table->index('accounting_period_id', 'idx_cash_bank_transactions_period');
            $table->foreign('posted_by')->references('id')->on('users')->restrictOnDelete();
            $table->check('`amount` > 0', 'chk_cash_bank_transactions_amount_positive');
        });
    }
    public function down(): void { Schema::dropIfExists('cash_bank_transactions'); }
};
