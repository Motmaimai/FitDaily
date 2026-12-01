<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 16);
            $table->string('event', 32);
            $table->boolean('is_test')->default(false);
            $table->string('status', 16);
            $table->string('recipient')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('reason', 40)->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->index(['channel', 'created_at']);
            $table->index(['channel', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
