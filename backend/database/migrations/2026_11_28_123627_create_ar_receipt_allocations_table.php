<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ar_receipt_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ar_receipt_id')
                ->constrained('ar_receipts')
                ->restrictOnDelete();

            $table->foreignId('ar_invoice_id')
                ->constrained('ar_invoices')
                ->restrictOnDelete();

            $table->decimal('allocated_amount', 18, 2);

            $table->integer('created_by')->nullable();
            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->timestamps();

            // Satu receipt hanya memiliki satu baris alokasi
            // untuk invoice yang sama.
            $table->unique(['ar_receipt_id', 'ar_invoice_id']);

            $table->index('ar_invoice_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ar_receipt_allocations');
    }
};
