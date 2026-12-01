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
        Schema::table('bank_transfers', fn (Blueprint $table) => $table->unsignedBigInteger('provider_id')->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('bank_transfers')->whereNull('provider_id')->exists()) {
            throw new RuntimeException('Cannot revert while bank statement transfers exist.');
        }

        Schema::table('bank_transfers', fn (Blueprint $table) => $table->unsignedBigInteger('provider_id')->nullable(false)->change());
    }
};
