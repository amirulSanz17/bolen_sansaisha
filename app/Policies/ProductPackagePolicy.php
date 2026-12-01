<?php

namespace App\Policies;

use App\Models\ProductPackage;
use App\Models\User;

class ProductPackagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOwner();
    }

    public function create(User $user): bool
    {
        return $user->isOwner();
    }

    public function update(User $user, ProductPackage $package): bool
    {
        return $user->isOwner();
    }
}
