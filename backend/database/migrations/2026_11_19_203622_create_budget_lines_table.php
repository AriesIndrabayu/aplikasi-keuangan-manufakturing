<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();

            $table->foreignId('budget_id')
                ->constrained('budgets')
                ->restrictOnDelete();

            $table->foreignId('accounting_period_id')
                ->constrained('accounting_periods')
                ->restrictOnDelete();

            $table->foreignId('account_id')
                ->constrained('accounts')
                ->restrictOnDelete();

            $table->foreignId('cost_center_id')
                ->nullable()
                ->constrained('cost_centers')
                ->restrictOnDelete();

            $table->foreignId('department_id')
                ->nullable()
                ->constrained('departments')
                ->restrictOnDelete();

            // Dibentuk backend berdasarkan dimensi.
            // Contoh: cc:*|dept:* atau cc:1|dept:2
            $table->string('dimension_key', 100);

            $table->decimal('amount', 18, 2);

            $table->timestamps();

            $table->unique(
                [
                    'budget_id',
                    'accounting_period_id',
                    'account_id',
                    'dimension_key',
                ],
                'uq_budget_lines_scope'
            );

            $table->index(
                ['account_id', 'accounting_period_id'],
                'idx_budget_lines_account_period'
            );

            $table->index(
                ['cost_center_id', 'department_id'],
                'idx_budget_lines_dimensions'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_lines');
    }
};
