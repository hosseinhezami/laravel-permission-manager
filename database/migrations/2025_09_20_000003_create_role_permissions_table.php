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
        Schema::create(config('permission-manager.tables.role_permissions'), function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $table->string('effect')->default('allow');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->primary(['role_id', 'permission_id']);

            $table->foreign('role_id')
                ->references('id')
                ->on(config('permission-manager.tables.roles'))
                ->onDelete('cascade');

            $table->foreign('permission_id')
                ->references('id')
                ->on(config('permission-manager.tables.permissions'))
                ->onDelete('cascade');

            $table->index('effect');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.role_permissions'));
    }
};