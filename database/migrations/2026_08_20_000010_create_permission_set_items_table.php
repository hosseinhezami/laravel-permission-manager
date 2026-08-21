<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('permission-manager.tables.permission_set_items', 'permission_set_items');
        
        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('permission_set_id');
            $table->unsignedBigInteger('permission_id');
            $table->timestamps();

            $table->unique(['permission_set_id', 'permission_id']);

            $table->foreign('permission_set_id')
                ->references('id')
                ->on(config('permission-manager.tables.permission_sets', 'permission_sets'))
                ->onDelete('cascade');
            $table->foreign('permission_id')
                ->references('id')
                ->on(config('permission-manager.tables.permissions', 'permissions'))
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.permission_set_items', 'permission_set_items'));
    }
};