<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('bank', 32);
            $table->string('gateway', 64);
            $table->string('account', 64);
            $table->string('holder', 120);
            $table->boolean('active')->default(false);
            $table->timestamps();
            $table->unique(['gateway', 'account']);
        });
        Schema::table('bank_transfers', function (Blueprint $table): void {
            $table->unique(['bank', 'receiving_account', 'bank_reference'], 'bank_transfers_account_reference_unique');
            $table->dropUnique(['bank', 'bank_reference']);
        });
    }

    public function down(): void
    {
        Schema::table('bank_transfers', function (Blueprint $table): void {
            $table->unique(['bank', 'bank_reference']);
            $table->dropUnique('bank_transfers_account_reference_unique');
        });
        Schema::dropIfExists('payment_accounts');
    }
};
