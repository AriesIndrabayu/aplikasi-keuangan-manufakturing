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
        Schema::create('developer_credentials', function (Blueprint $table) {
            $table->id();

            $table->string('developer_key', 100)
                ->unique();

            $table->string('name', 150);

            $table->string('password');

            $table->string('developer_secret');

            $table->boolean('is_active')
                ->default(true);

            $table->timestamp('last_authenticated_at')
                ->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('developer_credentials');
    }
};
