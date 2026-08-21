<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('permission-manager.tables.role_permissions', 'role_permissions');
        
        Schema::create($tableName, function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $table->string('effect')->default('allow');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->primary(['role_id', 'permission_id']);

            $table->foreign('role_id')
                ->references('id')
                ->on(config('permission-manager.tables.roles', 'roles'))
                ->onDelete('cascade');

            $table->foreign('permission_id')
                ->references('id')
                ->on(config('permission-manager.tables.permissions', 'permissions'))
                ->onDelete('cascade');

            $table->index('effect');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.role_permissions', 'role_permissions'));
    }
};