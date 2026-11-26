<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->foreignId('cost_center_id')
                ->nullable()
                ->after('account_id')
                ->constrained('cost_centers')
                ->restrictOnDelete();

            $table->foreignId('department_id')
                ->nullable()
                ->after('cost_center_id')
                ->constrained('departments')
                ->restrictOnDelete();

            $table->index(
                ['cost_center_id', 'department_id'],
                'idx_journal_lines_dimensions'
            );

            $table->index(
                ['account_id', 'cost_center_id', 'department_id'],
                'idx_journal_lines_budget_lookup'
            );
        });
    }

    public function down(): void
    {
        Schema::table('journal_lines', function (Blueprint $table) {
            $table->dropIndex('idx_journal_lines_budget_lookup');
            $table->dropIndex('idx_journal_lines_dimensions');

            $table->dropConstrainedForeignId('department_id');
            $table->dropConstrainedForeignId('cost_center_id');
        });
    }
};
