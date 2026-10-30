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
        Schema::create('permission_role', function (Blueprint $table) {
            // Final ERD:
            // INT(11), mengikuti permissions.id dan roles.id.
            $table->integer('permission_id');
            $table->integer('role_id');

            // Composite primary key.
            $table->primary(['permission_id', 'role_id']);

            // Foreign key:
            // permission_role.permission_id -> permissions.id
            $table->foreign('permission_id')
                ->references('id')
                ->on('permissions')
                ->cascadeOnDelete();

            // Foreign key:
            // permission_role.role_id -> roles.id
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
        Schema::dropIfExists('permission_role');
    }
};
