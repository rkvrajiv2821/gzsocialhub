<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;

/** One administrator: any signed-in user manages brands, but used brands are never deleted. */
class BrandPolicy
{
    public function delete(User $user, Brand $brand): bool
    {
        return ! $brand->posts()->exists() && ! $brand->socialAccounts()->exists();
    }
}
