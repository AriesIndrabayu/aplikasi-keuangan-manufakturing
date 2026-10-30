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
        Schema::create('role_menus', function (Blueprint $table) {
            // Final ERD:
            // INT(11), mengikuti roles.id dan menus.id.
            $table->integer('role_id');
            $table->integer('menu_id');

            // Composite primary key.
            $table->primary(['role_id', 'menu_id']);

            // Foreign key:
            // role_menus.role_id -> roles.id
            $table->foreign('role_id')
                ->references('id')
                ->on('roles')
                ->cascadeOnDelete();

            // Foreign key:
            // role_menus.menu_id -> menus.id
            $table->foreign('menu_id')
                ->references('id')
                ->on('menus')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_menus');
    }
};
