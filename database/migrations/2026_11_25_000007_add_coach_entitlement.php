<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('feature_entitlements')->insert([
            'subscription_plan_id' => DB::table('subscription_plans')->where('code', 'premium')->value('id'),
            'feature' => 'coach_24h',
            'limit_value' => 5,
        ]);
    }

    public function down(): void
    {
        DB::table('feature_entitlements')->where('feature', 'coach_24h')->delete();
    }
};
