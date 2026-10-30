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
        Schema::create('users', function (Blueprint $table) {
            // Final ERD:
            // INT(11) AUTO_INCREMENT PRIMARY KEY
            // Bukan BIGINT UNSIGNED.
            $table->integer('id', true);

            $table->string('nip', 50)->nullable();
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);

            // Developer / security
            $table->boolean('is_developer')
                ->default(false);

            $table->dateTime('last_login_at')->nullable();
            $table->dateTime('last_failed_login_at')->nullable();

            $table->integer('failed_login_attempts')
                ->default(0);

            $table->boolean('is_blocked')
                ->default(false);

            $table->dateTime('blocked_until')->nullable();

            $table->string('remember_token', 255)->nullable();
            $table->dateTime('last_token_refresh_at')->nullable();

            // Application security / integrity
            $table->text('ecrt');

            // Final ERD timestamp specification
            $table->dateTime('created_at')
                ->useCurrent();

            $table->dateTime('updated_at')
                ->useCurrent();

            // Developer bootstrap
            $table->string('developer_seed', 64)->nullable();

            // Password reset
            $table->string('reset_password_token', 255)->nullable();
            $table->dateTime('reset_password_expires_at')->nullable();

            $table->string('reset_password_otp', 250)->nullable();
            $table->dateTime('reset_password_otp_expires_at')->nullable();

            $table->integer('reset_password_otp_attempts')
                ->default(0);

            $table->integer('reset_password_otp_resend_count')
                ->default(0);

            $table->dateTime('reset_password_otp_last_sent_at')
                ->nullable();

            $table->string('reset_password_device_fingerprint', 255)
                ->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
