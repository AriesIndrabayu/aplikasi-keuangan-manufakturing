<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table) {
            $table->id();

            $table->foreignId('fiscal_year_id')
                ->unique()
                ->constrained('fiscal_years')
                ->restrictOnDelete();

            $table->string('code', 30)->unique();
            $table->string('name', 150);

            $table->enum('status', [
                'draft',
                'active',
                'closed',
            ])->default('draft')->index();

            $table->text('notes')->nullable();

            // users.id menggunakan signed INT.
            $table->integer('created_by')->nullable();

            $table->timestamp('activated_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('created_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();

            $table->index(
                ['fiscal_year_id', 'status'],
                'idx_budgets_year_status'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
