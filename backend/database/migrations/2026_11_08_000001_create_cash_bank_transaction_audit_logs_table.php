<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_bank_transaction_audit_logs', function (Blueprint $table) {
            $table->id();

            // ID transaksi tetap disimpan sebagai referensi,
            // tanpa foreign key agar audit tetap ada setelah force delete.
            $table->unsignedBigInteger('cash_bank_transaction_id');

            $table->string('document_number', 40);
            $table->string('action', 50);

            // users.id menggunakan signed INT.
            // Tidak menggunakan foreign key agar audit tidak ikut terhapus.
            $table->integer('actor_id')->nullable();

            // Snapshot seluruh atribut transaksi sebelum dihapus permanen.
            $table->json('before_data');

            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(
                'cash_bank_transaction_id',
                'idx_cb_transaction_audit_transaction'
            );

            $table->index(
                'document_number',
                'idx_cb_transaction_audit_document'
            );

            $table->index(
                'actor_id',
                'idx_cb_transaction_audit_actor'
            );

            $table->index(
                'created_at',
                'idx_cb_transaction_audit_created'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_bank_transaction_audit_logs');
    }
};
