<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\AdminAudit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class BootstrapAdmin extends Command
{
    protected $signature = 'fitdaily:bootstrap-admin {email : Email of an existing verified account}';

    protected $description = 'Promote the first verified administrator';

    public function handle(): int
    {
        $email = (string) $this->argument('email');
        if (! $this->confirm('Cấp quyền quản trị đầu tiên cho tài khoản email đã nhập?')) {
            return self::FAILURE;
        }

        return DB::transaction(function () use ($email): int {
            // The permanent free plan row serializes concurrent bootstrap attempts.
            DB::table('subscription_plans')->where('code', 'free')->lockForUpdate()->first();
            if (User::query()->where('is_admin', true)->whereNotNull('email_verified_at')->exists()) {
                $this->error('Hệ thống đã có quản trị viên được xác minh.');

                return self::FAILURE;
            }
            $user = User::query()->where('email', $email)->whereNotNull('email_verified_at')->whereNull('locked_at')->lockForUpdate()->first();
            if (! $user) {
                $this->error('Không tìm thấy tài khoản đã xác minh email.');

                return self::FAILURE;
            }
            $user->forceFill(['is_admin' => true])->save();
            AdminAudit::record('admin.bootstrap', ['user_id' => $user->id]);
            $this->info('Đã cấp quyền quản trị.');

            return self::SUCCESS;
        }, 3);
    }
}
