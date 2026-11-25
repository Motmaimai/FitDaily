<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('feature_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 40);
            $table->unsignedSmallInteger('limit_value');
            $table->unique(['subscription_plan_id', 'feature']);
        });
        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('usage_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('feature', 40);
            $table->timestamp('used_at');
            $table->index(['user_id', 'feature', 'used_at']);
        });

        foreach (['free' => ['Miễn phí', 5, 0], 'premium' => ['Premium', 30, 1]] as $code => [$name, $limit, $exports]) {
            $id = DB::table('subscription_plans')->insertGetId(['code' => $code, 'name' => $name]);
            DB::table('feature_entitlements')->insert([
                ['subscription_plan_id' => $id, 'feature' => 'ai_scan_24h', 'limit_value' => $limit],
                ['subscription_plan_id' => $id, 'feature' => 'nutrition_csv', 'limit_value' => $exports],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_records');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('feature_entitlements');
        Schema::dropIfExists('subscription_plans');
    }
};
