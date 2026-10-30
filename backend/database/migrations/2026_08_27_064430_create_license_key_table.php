<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('license_key', function (Blueprint $table) {
            // Final ERD:
            // INT(11) AUTO_INCREMENT PRIMARY KEY
            $table->integer('id', true);

            // License key harus unik.
            $table->string('key', 50)->unique();

            $table->date('expired_date');

            $table->string('type_signature', 255);

            $table->string('company_name', 255);

            $table->boolean('is_active')
                ->default(true);

            $table->boolean('is_trial')
                ->default(false);

            $table->string('bind_domain', 255)
                ->nullable();

            $table->string('bind_ip', 50)
                ->nullable();

            // Application security / integrity.
            $table->string('ecrt', 512);

            $table->dateTime('created_at')
                ->useCurrent();

            $table->dateTime('last_used_at')
                ->nullable();

            $table->dateTime('last_notified_at')
                ->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('license_key');
    }
};
