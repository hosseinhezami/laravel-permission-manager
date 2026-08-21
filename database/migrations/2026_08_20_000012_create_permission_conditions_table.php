<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('permission-manager.tables.permission_conditions', 'permission_conditions');
        
        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('permission_id');
            $table->json('conditions');
            $table->string('name')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('permission_id')
                ->references('id')
                ->on(config('permission-manager.tables.permissions', 'permissions'))
                ->onDelete('cascade');

            $table->index(['permission_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.permission_conditions', 'permission_conditions'));
    }
};