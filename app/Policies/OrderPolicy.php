<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }

    public function view(User $user, Order $order): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }

    public function create(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }

    public function updateStatus(User $user, Order $order): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }

    public function updateMix(User $user, Order $order): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }

    public function recordPayment(User $user, Order $order): bool
    {
        return $user->is_active && in_array($user->role, ['owner', 'staff'], true);
    }
}
