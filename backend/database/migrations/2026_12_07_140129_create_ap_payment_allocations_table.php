
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ap_payment_allocations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('ap_payment_id')
                ->constrained('ap_payments')
                ->restrictOnDelete();

            $table->foreignId('ap_bill_id')
                ->constrained('ap_bills')
                ->restrictOnDelete();

            $table->decimal('allocated_amount', 18, 2);

            $table->integer('created_by')->nullable();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->timestamps();

            // Satu payment hanya memiliki satu baris alokasi
            // untuk bill yang sama.
            $table->unique(['ap_payment_id', 'ap_bill_id']);

            $table->index('ap_bill_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ap_payment_allocations');
    }
};
