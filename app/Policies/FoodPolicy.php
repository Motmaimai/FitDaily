<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Food;
use App\Models\User;

final class FoodPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin && $user->hasVerifiedEmail();
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Food $food): bool
    {
        return $this->viewAny($user);
    }
}
