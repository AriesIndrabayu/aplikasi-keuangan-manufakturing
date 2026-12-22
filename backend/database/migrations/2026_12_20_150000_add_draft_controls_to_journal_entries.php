<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->unsignedInteger('draft_version')->default(1);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        // Jangan menghidupkan kembali jurnal yang sudah dihapus.
        if (DB::table('journal_entries')->whereNotNull('deleted_at')->exists()) {
            throw new RuntimeException('Arsip draf masih ada. Tinjau arsip sebelum rollback.');
        }

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('draft_version');
        });
    }
};
