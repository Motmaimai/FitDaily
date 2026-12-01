<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_provider_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('provider', 20);
            $table->string('model', 120);
            $table->text('api_key');
            $table->decimal('input_price', 12, 6)->nullable();
            $table->decimal('output_price', 12, 6)->nullable();
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
        Schema::table('food_scans', function (Blueprint $table) {
            $table->foreignId('ai_profile_id')->nullable()->constrained('ai_provider_profiles');
        });
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->boolean('enabled')->default(false);
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->text('token')->nullable();
            $table->string('chat_id')->nullable();
            $table->timestamps();
        });
        DB::table('notification_settings')->insert([
            ['key' => 'welcome'], ['key' => 'subscription_started'], ['key' => 'subscription_renewed'], ['key' => 'telegram'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
        Schema::table('food_scans', fn (Blueprint $table) => $table->dropConstrainedForeignId('ai_profile_id'));
        Schema::dropIfExists('ai_provider_profiles');
    }
};
