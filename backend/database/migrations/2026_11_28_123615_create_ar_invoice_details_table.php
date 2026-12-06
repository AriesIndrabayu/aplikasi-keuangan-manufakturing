<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ar_invoice_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ar_invoice_id')
                ->constrained('ar_invoices')
                ->cascadeOnDelete();

            $table->unsignedInteger('line_number');

            // Snapshot deskripsi pada saat invoice dibuat.
            $table->string('description', 255);

            $table->decimal('quantity', 18, 4)->default(1);
            $table->string('unit', 30)->nullable();
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('discount_amount', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);

            $table->timestamps();

            $table->unique(['ar_invoice_id', 'line_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ar_invoice_details');
    }
};
