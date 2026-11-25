<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_diary_items', function (Blueprint $table): void {
            $table->string('source_key', 80)->nullable();
            $table->unique(['food_diary_id', 'source_key']);
        });
    }

    public function down(): void
    {
        Schema::table('food_diary_items', function (Blueprint $table): void {
            $table->dropUnique(['food_diary_id', 'source_key']);
            $table->dropColumn('source_key');
        });
    }
};
