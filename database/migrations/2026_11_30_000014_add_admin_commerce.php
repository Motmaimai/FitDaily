<?php

declare(strict_types=1);
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table): void {
            $table->unsignedInteger('price_vnd')->nullable();
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->boolean('is_for_sale')->default(false);
        });
        Schema::table('subscriptions', fn (Blueprint $table) => $table->json('entitlements_snapshot')->nullable());
        Schema::create('admin_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->json('details');
            $table->timestamps();
        });
        Schema::create('payment_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->string('reference', 32)->unique();
            $table->unsignedInteger('amount');
            $table->json('snapshot');
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
        Schema::create('bank_transfers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('provider_id')->unique();
            $table->string('bank_reference', 120);
            $table->string('bank', 64);
            $table->string('receiving_account', 64);
            $table->string('reference', 32)->nullable()->index();
            $table->unsignedInteger('amount');
            $table->timestamp('transferred_at');
            $table->foreignId('payment_order_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('status', 32)->index();
            $table->timestamps();
            $table->unique(['bank', 'bank_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfers');
        Schema::dropIfExists('payment_orders');
        Schema::dropIfExists('admin_audits');
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('entitlements_snapshot'));
        Schema::table('subscription_plans', fn (Blueprint $table) => $table->dropColumn(['price_vnd', 'duration_days', 'is_for_sale']));
    }
};
