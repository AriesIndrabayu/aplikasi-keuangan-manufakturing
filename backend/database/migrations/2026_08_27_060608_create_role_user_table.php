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
        Schema::create('role_user', function (Blueprint $table) {
            // Final ERD:
            // INT(11), mengikuti users.id dan roles.id.
            $table->integer('user_id');
            $table->integer('role_id');

            // Composite primary key.
            $table->primary(['user_id', 'role_id']);

            // Foreign key: role_user.user_id -> users.id
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();

            // Foreign key: role_user.role_id -> roles.id
            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_user');
    }
};
