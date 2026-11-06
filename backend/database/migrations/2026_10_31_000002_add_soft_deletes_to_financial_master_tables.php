<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('cost_centers', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('departments', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('cash_bank_accounts', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('vendors', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('customers', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('tax_codes', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('fiscal_years', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('accounting_periods', fn (Blueprint $table) => $table->softDeletes());
    }

    public function down(): void
    {
        Schema::table('accounting_periods', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('fiscal_years', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('customers', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('vendors', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('cash_bank_accounts', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('tax_codes', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('departments', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('cost_centers', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('accounts', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
