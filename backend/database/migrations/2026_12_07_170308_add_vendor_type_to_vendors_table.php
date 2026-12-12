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
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('vendor_type', 20)
                ->nullable()
                ->after('code');
        });

        DB::table('vendors')
            ->whereIn('id', [1, 3, 4, 5, 6])
            ->update([
                'vendor_type' => 'local',
            ]);

        $unclassifiedVendors = DB::table('vendors')
            ->whereNull('vendor_type')
            ->count();

        if ($unclassifiedVendors > 0) {
            throw new RuntimeException(
                'Masih terdapat Vendor yang belum memiliki klasifikasi vendor_type.'
            );
        }

        Schema::table('vendors', function (Blueprint $table) {
            $table->string('vendor_type', 20)
                ->nullable(false)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn('vendor_type');
        });
    }
};
