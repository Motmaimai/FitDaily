<?php

declare(strict_types=1);

namespace App\Actions\Fortify;

use App\Http\Requests\EnergyRequest;
use App\Jobs\DeliverCustomerNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

final class CreateUser implements CreatesNewUsers
{
    public function create(array $input): User
    {
        $metrics = (new EnergyRequest)->rules();
        $metrics['age'] = ['required', 'integer', 'between:1,120'];
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::min(12), 'confirmed'],
            ...$metrics,
            'consent' => ['accepted'],
            'timezone' => ['nullable', 'timezone'],
        ])->validate();

        return DB::transaction(function () use ($data, $metrics): User {
            $user = User::query()->create(array_intersect_key($data, array_flip(['name', 'email', 'password'])));
            $profile = [...array_intersect_key($data, $metrics),
                'needs_guidance' => (bool) $data['needs_guidance'],
                'timezone' => $data['timezone'] ?? 'Asia/Ho_Chi_Minh', 'nutrition_goal' => 'maintain'];
            $user->healthProfile()->create([
                'metrics' => $profile, 'consent_version' => 'health-profile-v1', 'consented_at' => now(),
            ]);
            $user->healthProfileVersions()->create(['version' => 1, 'snapshot' => $profile]);
            DeliverCustomerNotification::dispatchEvent($user->id, 'welcome');

            return $user;
        }, attempts: 3);
    }
}
