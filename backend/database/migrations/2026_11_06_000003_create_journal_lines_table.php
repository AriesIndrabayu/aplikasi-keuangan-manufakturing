<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->timestamps();
            $table->index('account_id', 'idx_journal_lines_account');
            $table->check('((`debit` > 0 AND `credit` = 0) OR (`credit` > 0 AND `debit` = 0))', 'chk_journal_lines_one_side');
        });
    }
    public function down(): void { Schema::dropIfExists('journal_lines'); }
};
