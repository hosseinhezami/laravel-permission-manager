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
        Schema::create(config('permission-manager.tables.user_permissions'), function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->string('effect')->default('allow');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'permission_id', 'team_id']);

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('permission_id')
                ->references('id')
                ->on(config('permission-manager.tables.permissions'))
                ->onDelete('cascade');

            $table->foreign('team_id')
                ->references('id')
                ->on(config('permission-manager.tables.teams'))
                ->onDelete('cascade');

            $table->index(['user_id', 'team_id']);
            $table->index('effect');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.user_permissions'));
    }
};