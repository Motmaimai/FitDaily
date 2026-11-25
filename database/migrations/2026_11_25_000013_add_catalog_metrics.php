<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_metrics', function (Blueprint $table): void {
            $table->string('kind', 20);
            $table->string('subject', 140);
            $table->unsignedBigInteger('total');
            $table->primary(['kind', 'subject']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_metrics');
    }
};
