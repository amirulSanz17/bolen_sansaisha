<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }
}
