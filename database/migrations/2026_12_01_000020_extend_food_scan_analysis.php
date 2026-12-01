<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_scans', function (Blueprint $table): void {
            $table->unsignedTinyInteger('version')->default(1);
            $table->string('model', 80)->nullable();
            $table->string('plan_code', 24)->nullable();
            $table->string('failure_code', 32)->nullable();
            $table->string('feedback', 24)->nullable();
            $table->unsignedInteger('processing_ms')->nullable();
            $table->unsignedBigInteger('estimated_cost_microusd')->nullable();
            $table->timestamp('hidden_at')->nullable();
            $table->index(['user_id', 'version', 'created_at'], 'food_scans_history_index');
        });
    }

    public function down(): void
    {
        Schema::table('food_scans', function (Blueprint $table): void {
            $table->dropIndex('food_scans_history_index');
            $table->dropColumn(['version', 'model', 'plan_code', 'failure_code', 'feedback', 'processing_ms', 'estimated_cost_microusd', 'hidden_at']);
        });
    }
};
