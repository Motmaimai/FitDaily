<?php

declare(strict_types=1);

namespace App\Domain\Administration;

use App\Models\AdminAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UserAdministration
{
    public function changeAccess(User $target, User $actor, string $operation, string $reason): void
    {
        DB::transaction(function () use ($target, $actor, $operation, $reason): void {
            DB::table('subscription_plans')->where('code', 'free')->lockForUpdate()->first();
            $admin = User::query()->findOrFail($actor->id);
            abort_unless($admin->is_admin && $admin->hasVerifiedEmail() && ! $admin->locked_at, 403);
            $user = User::query()->lockForUpdate()->findOrFail($target->id);
            if ($user->is($admin)) {
                throw ValidationException::withMessages(['reason' => 'Không thể tự thay đổi quyền hoặc trạng thái tài khoản quản trị của mình.']);
            }
            if ($operation === 'promote' && (! $user->hasVerifiedEmail() || $user->locked_at)) {
                throw ValidationException::withMessages(['reason' => 'Tài khoản nhận quyền phải hoạt động và đã xác minh email.']);
            }

            $changes = match ($operation) {
                'lock' => ['locked_at' => now(), 'remember_token' => null],
                'unlock' => ['locked_at' => null],
                'promote' => ['is_admin' => true],
                'demote' => ['is_admin' => false],
            };
            $user->forceFill($changes);
            if (! $user->isDirty()) {
                return;
            }
            $user->save();
            if ($operation === 'lock' && config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
            }
            AdminAudit::record('user.'.$operation, ['user_id' => $user->id, 'reason' => $reason], $admin->id);
        }, 3);
    }
}
