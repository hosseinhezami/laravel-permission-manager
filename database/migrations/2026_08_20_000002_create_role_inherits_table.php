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
        Schema::create(config('permission-manager.tables.role_inherits'), function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('inherits_id');
            $table->integer('level')->default(0);
            $table->timestamps();

            $table->unique(['role_id', 'inherits_id']);

            $table->foreign('role_id')
                ->references('id')
                ->on(config('permission-manager.tables.roles'))
                ->onDelete('cascade');

            $table->foreign('inherits_id')
                ->references('id')
                ->on(config('permission-manager.tables.roles'))
                ->onDelete('cascade');

            $table->index(['role_id', 'level']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('permission-manager.tables.role_inherits'));
    }
};