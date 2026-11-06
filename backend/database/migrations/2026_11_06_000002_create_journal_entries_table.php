<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('journal_number', 40)->unique();
            $table->date('journal_date');
            $table->foreignId('accounting_period_id')->constrained('accounting_periods')->restrictOnDelete();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'posted', 'reversed'])->default('draft');
            $table->unsignedBigInteger('reversal_of_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            // users.id is signed INT(11), not BIGINT UNSIGNED.
            $table->integer('posted_by')->nullable();
            $table->timestamps();

            $table->unique(['source_type', 'source_id'], 'uq_journal_entries_source');
            $table->index(['journal_date', 'status'], 'idx_journal_entries_date_status');
            $table->index(['accounting_period_id', 'status'], 'idx_journal_entries_period_status');
            $table->foreign('reversal_of_id')->references('id')->on('journal_entries')->restrictOnDelete();
            $table->foreign('posted_by')->references('id')->on('users')->restrictOnDelete();
        });
    }
    public function down(): void { Schema::dropIfExists('journal_entries'); }
};
