<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nutrition_journeys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->unsignedTinyInteger('active_slot')->nullable();
            $table->string('rule_version', 32);
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->text('snapshot');
            $table->timestamps();
            $table->unique(['user_id', 'active_slot']);
            $table->index(['user_id', 'status']);
        });
        Schema::create('journey_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('nutrition_journey_id')->constrained()->cascadeOnDelete();
            $table->date('evaluated_on');
            $table->string('status', 16);
            $table->text('snapshot');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->unique(['nutrition_journey_id', 'evaluated_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journey_adjustments');
        Schema::dropIfExists('nutrition_journeys');
    }
};
