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
        Schema::create(config('permission-manager.tables.permissions'), function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->string('route')->unique();
            $table->string('resource')->nullable();
            $table->string('action')->nullable();
            $table->unsignedBigInteger('group_id')->nullable();
            $table->text('description')->nullable();
            $table->string('guard_name')->default('web');
            $table->boolean('is_system')->default(false);
            $table->boolean('is_dangerous')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->foreign('group_id')
                ->references('id')
                ->on(config('permission-manager.tables.permission_groups'))
                ->onDelete('set null');

            $table->index('guard_name');
            $table->index('resource');
            $table->index('action');
            $table->index('group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.permissions'));
    }
};