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
        Schema::create('menus', function (Blueprint $table) {
            // Final ERD:
            // INT(11) AUTO_INCREMENT PRIMARY KEY
            $table->integer('id', true);

            // Self-reference:
            // menus.parent_id -> menus.id
            $table->integer('parent_id')
                ->nullable();

            $table->string('code', 100)->unique();
            $table->string('name', 150);
            $table->string('route_name', 150)->nullable();
            $table->string('icon', 100)->nullable();

            $table->integer('sort_order')
                ->default(0);

            $table->boolean('is_active')
                ->default(true);

            $table->dateTime('created_at')
                ->useCurrent();

            $table->dateTime('updated_at')
                ->useCurrent();

            // Self-referencing foreign key
            $table->foreign('parent_id')
                ->references('id')
                ->on('menus')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
