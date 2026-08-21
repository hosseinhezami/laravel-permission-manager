<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = config('permission-manager.tables.user_roles', 'user_roles');
        $teamsTable = config('permission-manager.tables.teams', 'teams');
        
        Schema::create($tableName, function (Blueprint $table) use ($teamsTable) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('team_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'role_id', 'team_id'], 'user_roles_unique');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('role_id')
                ->references('id')
                ->on(config('permission-manager.tables.roles', 'roles'))
                ->onDelete('cascade');
            $table->foreign('team_id')->references('id')->on($teamsTable)->onDelete('cascade');

            $table->index(['user_id', 'team_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.user_roles', 'user_roles'));
    }
};