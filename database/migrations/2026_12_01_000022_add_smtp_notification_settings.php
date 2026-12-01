<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_settings', fn (Blueprint $table) => $table->json('connection')->nullable());
        DB::table('notification_settings')->insert(['key' => 'smtp']);
    }

    public function down(): void
    {
        DB::table('notification_settings')->where('key', 'smtp')->delete();
        Schema::table('notification_settings', fn (Blueprint $table) => $table->dropColumn('connection'));
    }
};
