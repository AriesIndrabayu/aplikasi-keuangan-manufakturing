<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ap_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('vendor_id')
                ->constrained('vendors')
                ->restrictOnDelete();

            $table->string('payment_number', 50)->unique();
            $table->date('payment_date');

            $table->decimal('amount', 18, 2);

            $table->foreignId('cash_bank_account_id')
                ->nullable()
                ->constrained('cash_bank_accounts')
                ->restrictOnDelete();

            $table->string('payment_method', 30)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->text('notes')->nullable();

            $table->string('status', 20)->default('draft');
            // draft, posted, void

            $table->integer('created_by')->nullable();
            $table->integer('posted_by')->nullable();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->foreign('posted_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->timestamp('posted_at')->nullable();

            $table->timestamps();

            $table->index(['vendor_id', 'payment_date']);
            $table->index(['status', 'payment_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ap_payments');
    }
};
