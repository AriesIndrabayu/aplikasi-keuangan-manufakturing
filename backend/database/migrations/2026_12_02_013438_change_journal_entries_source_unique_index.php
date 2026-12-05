<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropUnique('uq_journal_entries_source');

            $table->index(
                ['source_type', 'source_id'],
                'idx_journal_entries_source'
            );
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropIndex('idx_journal_entries_source');

            // Constraint unik lama tidak dipulihkan otomatis:
            // satu alokasi dapat memiliki beberapa jurnal update.
        });
    }
};
